<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ProductRegionSetting;
use App\Models\StoreRegion;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;

class RegionService
{
    public const SESSION_KEY = 'store_region_code';
    public const SESSION_EXPLICIT_KEY = 'store_region_explicit';
    public const SESSION_DIGITAL_ONLY_KEY = 'store_region_is_digital_only';

    private ?StoreRegion $currentRegion = null;

    /**
     * @var callable|null Optional IP -> ISO country code resolver for testing or GeoIP integration
     */
    private $geoIpResolver = null;

    public function setGeoIpResolver(?callable $resolver): void
    {
        $this->geoIpResolver = $resolver;
    }

    /**
     * Detect the appropriate active StoreRegion for an incoming request.
     * Priority:
     * 1. Explicit API/request header (X-Store-Region)
     * 2. Explicit store query parameter (?store=<slug>)
     * 3. Persistent cookie (mq_store_region)
     * 4. Active session (store_region_code)
     * 5. Authenticated user's preferred_region_code in DB
     * 6. IP geolocation / CDN country header fallback
     * 7. Configured default region or first active region
     */
    public function detectRegion(Request $request): StoreRegion
    {
        $activeRegions = $this->getActiveRegions();

        // 1. Explicit header (mobile apps / API clients)
        $headerCode = strtoupper(trim((string) $request->header('X-Store-Region', '')));
        if ($headerCode !== '' && ($matched = $this->findRegionInCollection($activeRegions, $headerCode))) {
            return $this->cacheRegion($matched);
        }

        // 2. Explicit store slug query parameter (?store=muqtarin-saudi)
        if ($matched = $this->resolveRegionFromStoreQuery($request, $activeRegions)) {
            return $this->cacheRegion($matched);
        }

        // 3. Persistent cookie
        $cookieName = (string) config('features.region_cookie_name', 'mq_store_region');
        $cookieCode = strtoupper(trim((string) $request->cookie($cookieName, '')));
        if ($cookieCode !== '' && ($matched = $this->findRegionInCollection($activeRegions, $cookieCode))) {
            return $this->cacheRegion($matched);
        }

        // 3. Session
        if ($request->hasSession()) {
            $sessionCode = strtoupper(trim((string) $request->session()->get(self::SESSION_KEY, '')));
            if ($sessionCode !== '' && ($matched = $this->findRegionInCollection($activeRegions, $sessionCode))) {
                return $this->cacheRegion($matched);
            }
        }

        // 4. Authenticated user DB preference
        $user = $this->resolveUser($request);
        if ($user && !empty($user->preferred_region_code)) {
            $userCode = strtoupper(trim((string) $user->preferred_region_code));
            if ($matched = $this->findRegionInCollection($activeRegions, $userCode)) {
                return $this->cacheRegion($matched);
            }
        }

        // 5. IP geolocation fallback (trusted CDN headers or custom resolver)
        $geoCode = $this->detectCountryCodeFromIp($request);
        if ($geoCode !== null && ($matched = $this->findRegionInCollection($activeRegions, $geoCode))) {
            return $this->cacheRegion($matched);
        }

        // 6. Configured default or first active region
        $defaultCode = strtoupper((string) config('features.default_region_code', 'EG'));
        if ($matched = $this->findRegionInCollection($activeRegions, $defaultCode)) {
            return $this->cacheRegion($matched);
        }

        if ($activeRegions->isNotEmpty()) {
            return $this->cacheRegion($activeRegions->first());
        }

        return $this->cacheRegion($this->makeFallbackRegion());
    }

    /**
     * Persist a region selection to session, cookie, and DB (when logged in).
     */
    public function setRegion(string $code, ?Request $request = null, bool $syncLanguage = false): ?StoreRegion
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        $region = $this->findActiveByCode($normalized);
        if (!$region) {
            return null;
        }

        $this->cacheRegion($region);

        // Session persistence
        try {
            $session = ($request && $request->hasSession()) ? $request->session() : session();
            $session->put(self::SESSION_KEY, $region->country_code);
            $session->put(self::SESSION_EXPLICIT_KEY, true);
            $session->put(self::SESSION_DIGITAL_ONLY_KEY, (bool) $region->is_digital_only);
            $session->put('currency', $region->currency_code);

            if ($syncLanguage && !empty($region->default_language)) {
                $lang = $region->default_language;
                $isRtl = in_array($lang, ['ar', 'he', 'fa', 'ur'], true) ? 1 : 0;
                $session->put('locale', $lang);
                $session->put('is_rtl', $isRtl);
                app()->setLocale($lang);
            }

            $this->syncStoreSession($region, $session);
        } catch (\Throwable $e) {
            // Stateless API requests without session are safe to ignore
        }

        // Cookie persistence (readable by frontend JS to keep localStorage & modal state synced)
        $cookieName = (string) config('features.region_cookie_name', 'mq_store_region');
        $minutes = max(1, (int) config('features.region_cookie_days', 90)) * 24 * 60;
        Cookie::queue(cookie(
            $cookieName,
            $region->country_code,
            $minutes,
            '/',
            null,
            (bool) config('session.secure', false),
            false,
            false,
            'lax'
        ));

        // DB persistence for logged-in users (supports both web session and Sanctum bearer tokens)
        $user = $this->resolveUser($request);
        if ($user) {
            try {
                if (Schema::hasColumn($user->getTable(), 'preferred_region_code')) {
                    $user->preferred_region_code = $region->country_code;
                    $user->save();
                }
            } catch (\Throwable $e) {
                // Non-fatal if column isn't migrated yet
            }
        }

        return $region;
    }

    /**
     * Synchronize Laravel's active multi-store session keys (`store_id`, `store_slug`,
     * `store_name`, `store_image`) with the store linked to the given region.
     */
    public function syncStoreSession(StoreRegion $region, mixed $session = null): void
    {
        $linkedStoreId = (int) ($region->store_id ?? 0);
        if ($linkedStoreId <= 0) {
            return;
        }

        try {
            $storeSession = $session ?? session();
            if ((int) $storeSession->get('store_id') === $linkedStoreId && ! empty($storeSession->get('store_slug'))) {
                return;
            }

            if (! Schema::hasTable('stores')) {
                return;
            }

            $store = \App\Models\Store::where('id', $linkedStoreId)
                ->where('status', 1)
                ->first();

            if (! $store) {
                return;
            }

            $storeSession->forget(['store_details']);
            $storeSession->put('store_id', $store->id);
            $storeSession->put('store_name', $store->name);
            $storeSession->put('store_image', $store->image);
            $storeSession->put('store_slug', $store->slug);
        } catch (\Throwable $e) {
            // Non-fatal in isolated tests or stateless contexts
        }
    }

    /**
     * Return the active StoreRegion for the current request.
     */
    public function getCurrentRegion(): StoreRegion
    {
        if ($this->currentRegion !== null) {
            return $this->currentRegion;
        }

        if (app()->bound('request')) {
            $request = request();
            $fromAttributes = $request->attributes->get('store_region');
            if ($fromAttributes instanceof StoreRegion) {
                return $this->cacheRegion($fromAttributes);
            }

            return $this->detectRegion($request);
        }

        return $this->cacheRegion($this->makeFallbackRegion());
    }

    /**
     * Resolve an active StoreRegion from an explicit `?store=<slug>` query parameter.
     */
    public function resolveRegionFromStoreQuery(Request $request, ?Collection $activeRegions = null): ?StoreRegion
    {
        $rawSlug = $request->query('store');
        if (! is_string($rawSlug)) {
            return null;
        }

        $storeSlug = trim($rawSlug);
        if ($storeSlug === '') {
            return null;
        }

        try {
            if (! Schema::hasTable('stores')
                || ! Schema::hasTable('store_regions')
                || ! Schema::hasColumn('store_regions', 'store_id')) {
                return null;
            }

            $storeId = \App\Models\Store::query()
                ->where('slug', $storeSlug)
                ->where('status', 1)
                ->value('id');

            if (! $storeId) {
                return null;
            }

            $regions = $activeRegions ?? $this->getActiveRegions();

            return $regions->first(
                fn (StoreRegion $region): bool => (int) ($region->store_id ?? 0) === (int) $storeId
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Whether the visitor has already explicitly selected a region.
     */
    public function hasExplicitSelection(Request $request): bool
    {
        $cookieName = (string) config('features.region_cookie_name', 'mq_store_region');
        if (trim((string) $request->cookie($cookieName, '')) !== '') {
            return true;
        }

        if ($request->hasSession() && $request->session()->get(self::SESSION_EXPLICIT_KEY) === true) {
            return true;
        }

        if ($this->resolveRegionFromStoreQuery($request) !== null) {
            return true;
        }

        $user = $this->resolveUser($request);
        if ($user && !empty($user->preferred_region_code)) {
            return true;
        }

        return false;
    }

    /**
     * Resolve the authenticated user from default guard or Sanctum bearer token.
     */
    private function resolveUser(?Request $request = null)
    {
        if ($request) {
            $user = $request->user();
            if ($user) {
                return $user;
            }

            try {
                $sanctumUser = $request->user('sanctum');
                if ($sanctumUser) {
                    return $sanctumUser;
                }
            } catch (\Throwable $e) {
                // Guard unavailable
            }
        }

        return Auth::check() ? Auth::user() : null;
    }

    /**
     * Return all active regions ordered by sort_order.
     */
    public function getActiveRegions(): Collection
    {
        try {
            if (!Schema::hasTable('store_regions')) {
                return collect([$this->makeFallbackRegion()]);
            }

            $regions = StoreRegion::query()->active()->ordered()->get();

            return $regions->isNotEmpty() ? $regions : collect([$this->makeFallbackRegion()]);
        } catch (\Throwable $e) {
            return collect([$this->makeFallbackRegion()]);
        }
    }

    /**
     * Format and optionally override a price for a given region & product.
     */
    public function formatPriceForRegion(
        float $basePrice,
        ?StoreRegion $region = null,
        ?int $productId = null,
        ?string $locale = null
    ): array {
        $region = $region ?? $this->getCurrentRegion();
        $amount = null;

        // 1. Check per-region product price override if productId is supplied
        if ($productId !== null && $region->exists) {
            try {
                if (Schema::hasTable('product_region_settings')) {
                    $override = ProductRegionSetting::query()
                        ->where('product_id', $productId)
                        ->where('store_region_id', $region->id)
                        ->first();

                    if ($override) {
                        if ($override->special_price_override !== null && $override->special_price_override > 0) {
                            $amount = (float) $override->special_price_override;
                        } elseif ($override->price_override !== null && $override->price_override > 0) {
                            $amount = (float) $override->price_override;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fallback to conversion below
            }
        }

        // 2. Otherwise convert using currencies table rate or region exchange_rate
        if ($amount === null) {
            $rate = $this->resolveExchangeRate($region);
            $amount = round($basePrice * $rate, 2);
        }

        $symbol = $region->getLocalizedCurrencySymbol($locale);
        $isArabic = str_starts_with(strtolower($locale ?? app()->getLocale()), 'ar');
        $formattedNumber = number_format($amount, 2);
        $formatted = $isArabic
            ? $formattedNumber . ' ' . $symbol
            : $symbol . ' ' . $formattedNumber;

        return [
            'amount' => $amount,
            'currency_code' => $region->currency_code,
            'symbol' => $symbol,
            'formatted' => $formatted,
        ];
    }

    /**
     * Check whether a product is visible in the specified (or current) region.
     * Defaults to visible when no explicit override row exists.
     */
    public function isProductVisibleInRegion(int $productId, ?StoreRegion $region = null): bool
    {
        $region = $region ?? $this->getCurrentRegion();
        if (!$region->exists) {
            return true;
        }

        try {
            if (!Schema::hasTable('product_region_settings')) {
                return true;
            }

            $setting = ProductRegionSetting::query()
                ->where('product_id', $productId)
                ->where('store_region_id', $region->id)
                ->first();

            return $setting ? (bool) $setting->is_visible : true;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function isCurrentRegionDigitalOnly(): bool
    {
        return (bool) $this->getCurrentRegion()->is_digital_only;
    }

    public function clearCache(): void
    {
        $this->currentRegion = null;
    }

    private function findActiveByCode(string $code): ?StoreRegion
    {
        try {
            if (!Schema::hasTable('store_regions')) {
                return null;
            }

            return StoreRegion::query()
                ->active()
                ->whereRaw('UPPER(country_code) = ?', [$code])
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function findRegionInCollection(Collection $regions, string $code): ?StoreRegion
    {
        return $regions->first(
            fn (StoreRegion $region): bool => strtoupper((string) $region->country_code) === $code
        );
    }

    private function detectCountryCodeFromIp(Request $request): ?string
    {
        $headers = (array) config('features.geoip_header_names', ['CF-IPCountry', 'X-Country-Code']);
        foreach ($headers as $header) {
            $value = strtoupper(trim((string) $request->header($header, '')));
            if ($value !== '' && $value !== 'XX' && $value !== 'T1' && preg_match('/^[A-Z]{2,10}$/', $value)) {
                return $value;
            }
        }

        if ($this->geoIpResolver !== null) {
            $ip = (string) $request->ip();
            if ($ip !== '') {
                $resolved = ($this->geoIpResolver)($ip);
                if (is_string($resolved) && trim($resolved) !== '') {
                    return strtoupper(trim($resolved));
                }
            }
        }

        return null;
    }

    private function resolveExchangeRate(StoreRegion $region): float
    {
        try {
            if (Schema::hasTable('currencies')) {
                $currency = Currency::query()
                    ->whereRaw('UPPER(code) = ?', [strtoupper((string) $region->currency_code)])
                    ->first();

                if ($currency && (float) $currency->exchange_rate > 0) {
                    return (float) $currency->exchange_rate;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to region's configured exchange_rate
        }

        return $region->exchange_rate > 0 ? (float) $region->exchange_rate : 1.0;
    }

    private function cacheRegion(StoreRegion $region): StoreRegion
    {
        $this->currentRegion = $region;
        return $region;
    }

    private function makeFallbackRegion(): StoreRegion
    {
        $region = new StoreRegion([
            'name_ar' => 'مصر',
            'name_en' => 'Egypt',
            'country_code' => 'EG',
            'flag_emoji' => '🇪🇬',
            'currency_code' => 'EGP',
            'currency_symbol_ar' => 'ج.م',
            'currency_symbol_en' => 'EGP',
            'exchange_rate' => 1.0,
            'default_language' => 'ar',
            'is_active' => true,
            'is_digital_only' => false,
            'sort_order' => 1,
        ]);

        return $region;
    }
}
