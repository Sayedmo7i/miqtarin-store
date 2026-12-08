<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DefaultStoreBootstrapSeeder extends Seeder
{
    /**
     * Ensure a freshly imported database has everything required for the
     * storefront & admin panel to render cleanly on first deploy:
     *  - Default active MUQTARIN Store row in `stores`
     *  - Arabic (`ar`, RTL) + English (`en`) entries in `languages`
     *  - EGP, SAR, and USD entries in `currencies`
     *  - Clean MUQTARIN branding replacing upstream `eShop Pro` / `eZeemart` placeholders
     */
    public function run(): void
    {
        $this->seedDefaultStore();
        $this->seedLanguages();
        $this->seedCurrencies();
        $this->replaceUpstreamPlaceholderSettings();
    }

    private function seedDefaultStore(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        if (DB::table('stores')->where('status', 1)->exists()) {
            if (! DB::table('stores')->where('is_default_store', 1)->where('status', 1)->exists()) {
                $firstId = DB::table('stores')->where('status', 1)->orderBy('id')->value('id');
                if ($firstId !== null) {
                    DB::table('stores')->where('id', $firstId)->update(['is_default_store' => 1]);
                }
            }

            return;
        }

        $now = now();
        $storeSettings = [
            'store_style' => 'style_1',
            'product_style' => 'style_1',
            'category_style' => 'category_style_1',
            'category_card_style' => 'category_card_style_1',
            'brand_style' => 'brands_style_1',
            'offer_slider_style' => 'style_1',
            'web_home_page_theme' => 'web_home_page_theme_muqtarin_editorial',
            'products_display_style_for_web' => 'products_display_style_for_web_6',
            'categories_display_style_for_web' => 'categories_display_style_for_web_4',
            'brands_display_style_for_web' => 'brands_display_style_for_web_4',
            'wishlist_display_style_for_web' => 'wishlist_display_style_for_web_3',
            'web_product_details_style' => 'web_product_details_style_3',
            'category_section_title' => [
                'en' => 'Shop by Category',
                'ar' => 'تصفح حسب القسم',
            ],
        ];

        $candidatePayload = [
            'name' => json_encode([
                'en' => 'MUQTARIN Store',
                'ar' => 'مقترن ستور',
            ], JSON_UNESCAPED_UNICODE),
            'slug' => 'muqtarin-store',
            'description' => json_encode([
                'en' => 'MUQTARIN Store — Multi-vendor marketplace across Egypt & Saudi Arabia.',
                'ar' => 'مقترن ستور — منصة تسوق إلكترونية متعددة التجار في مصر والسعودية.',
            ], JSON_UNESCAPED_UNICODE),
            'image' => 'assets/brand/logo.svg',
            'banner_image' => 'assets/brand/hero-editorial.svg',
            'banner_image_for_most_selling_product' => 'assets/brand/hero-editorial.svg',
            'stack_image' => 'assets/brand/icon.svg',
            'login_image' => 'assets/brand/hero-editorial.svg',
            'half_store_logo' => 'assets/brand/logo.svg',
            'disk' => 'public',
            'is_single_seller_order_system' => 0,
            'is_default_store' => 1,
            'note_for_necessary_documents' => '',
            'primary_color' => '#0F4C3A',
            'secondary_color' => '#10B981',
            'hover_color' => '#0A3528',
            'active_color' => '#0F4C3A',
            'background_color' => '#FAF8F5',
            'store_settings' => json_encode($storeSettings, JSON_UNESCAPED_UNICODE),
            'status' => 1,
            'rating' => 0,
            'no_of_ratings' => 0,
            'delivery_charge_type' => 'delivery_charge_on_order',
            'delivery_charge_amount' => 0,
            'minimum_free_delivery_amount' => 0,
            'product_deliverability_type' => 'city_wise_deliverability',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $columns = array_flip(Schema::getColumnListing('stores'));
        $payload = array_intersect_key($candidatePayload, $columns);

        DB::table('stores')->insert($payload);
    }

    private function seedLanguages(): void
    {
        if (! Schema::hasTable('languages')) {
            return;
        }

        $now = now();
        $columns = array_flip(Schema::getColumnListing('languages'));
        $languages = [
            [
                'language' => 'Arabic',
                'code' => 'ar',
                'is_rtl' => 1,
                'native_language' => 'العربية',
            ],
            [
                'language' => 'English',
                'code' => 'en',
                'is_rtl' => 0,
                'native_language' => 'English',
            ],
        ];

        foreach ($languages as $lang) {
            $existing = DB::table('languages')->where('code', $lang['code'])->first();
            $payload = array_intersect_key(array_merge($lang, ['updated_at' => $now]), $columns);

            if ($existing) {
                $updates = [];
                if (isset($columns['native_language']) && empty($existing->native_language)) {
                    $updates['native_language'] = $lang['native_language'];
                }
                if (isset($columns['is_rtl']) && $lang['code'] === 'ar' && (int) ($existing->is_rtl ?? 0) !== 1) {
                    $updates['is_rtl'] = 1;
                }
                if ($updates !== []) {
                    if (isset($columns['updated_at'])) {
                        $updates['updated_at'] = $now;
                    }
                    DB::table('languages')->where('id', $existing->id)->update($updates);
                }
            } else {
                if (isset($columns['created_at'])) {
                    $payload['created_at'] = $now;
                }
                DB::table('languages')->insert($payload);
            }
        }
    }

    private function seedCurrencies(): void
    {
        if (! Schema::hasTable('currencies')) {
            return;
        }

        $now = now();
        $columns = array_flip(Schema::getColumnListing('currencies'));
        $hasEgpAlready = DB::table('currencies')->where('code', 'EGP')->exists();
        $onlyLegacyUsd = ! $hasEgpAlready
            && DB::table('currencies')->count() === 1
            && DB::table('currencies')->where('code', 'USD')->exists();

        $currencies = [
            [
                'name' => 'Egyptian Pound',
                'code' => 'EGP',
                'symbol' => 'ج.م',
                'exchange_rate' => 1,
                'is_default' => $onlyLegacyUsd ? 1 : 0,
                'status' => 1,
            ],
            [
                'name' => 'Saudi Riyal',
                'code' => 'SAR',
                'symbol' => 'ر.س',
                'exchange_rate' => 0.08,
                'is_default' => 0,
                'status' => 1,
            ],
            [
                'name' => 'US Dollar',
                'code' => 'USD',
                'symbol' => '$',
                'exchange_rate' => 0.02,
                'is_default' => 0,
                'status' => 1,
            ],
        ];

        if ($onlyLegacyUsd && isset($columns['is_default'])) {
            DB::table('currencies')->where('code', 'USD')->update([
                'is_default' => 0,
                'exchange_rate' => 0.02,
            ]);
        }

        foreach ($currencies as $currency) {
            if (DB::table('currencies')->where('code', $currency['code'])->exists()) {
                continue;
            }

            $payload = array_intersect_key(array_merge($currency, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $columns);

            DB::table('currencies')->insert($payload);
        }
    }

    private function replaceUpstreamPlaceholderSettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $this->patchJsonSetting('system_settings', function (array $data): array {
            if (in_array(strtolower((string) ($data['app_name'] ?? '')), ['', 'eshop pro', 'ezeemart'], true)) {
                $data['app_name'] = 'MUQTARIN Store';
            }
            if (($data['support_email'] ?? '') === 'support@ezeemart.com' || empty($data['support_email'])) {
                $data['support_email'] = 'support@muqtaren.com';
            }
            if (($data['support_number'] ?? '') === '919876543210') {
                $data['support_number'] = '+201000000000';
            }
            if (($data['system_timezone'] ?? '') === 'Asia/Kolkata' || empty($data['system_timezone'])) {
                $data['system_timezone'] = 'Africa/Cairo';
            }
            if (($data['tax_name'] ?? '') === 'GST') {
                $data['tax_name'] = 'VAT';
            }
            if (str_contains((string) ($data['logo'] ?? ''), 'web-logo-173') || empty($data['logo'])) {
                $data['logo'] = 'assets/brand/logo.svg';
            }
            if (str_contains((string) ($data['favicon'] ?? ''), 'web-logo-173') || empty($data['favicon'])) {
                $data['favicon'] = 'assets/brand/icon.svg';
            }
            if (str_starts_with((string) ($data['message_for_seller_app'] ?? ''), 'test')) {
                $data['message_for_seller_app'] = null;
            }
            if (str_starts_with((string) ($data['message_for_delivery_boy_app'] ?? ''), 'test')) {
                $data['message_for_delivery_boy_app'] = null;
            }

            return $data;
        });

        $this->patchJsonSetting('web_settings', function (array $data): array {
            $siteTitle = strtolower((string) ($data['site_title'] ?? ''));
            if ($siteTitle === '' || str_starts_with($siteTitle, 'ezeemart') || $siteTitle === 'eshop pro') {
                $data['site_title'] = 'MUQTARIN Store';
            }
            if (($data['support_email'] ?? '') === 'support@ezeemart.com' || empty($data['support_email'])) {
                $data['support_email'] = 'support@muqtaren.com';
            }
            if (str_contains((string) ($data['support_number'] ?? ''), '98765 43210')) {
                $data['support_number'] = '+20 100 000 0000';
            }
            if (str_contains((string) ($data['address'] ?? ''), 'Bhuj') || str_contains((string) ($data['address'] ?? ''), 'Gujarat')) {
                $data['address'] = 'Cairo, Egypt & Riyadh, Saudi Arabia';
            }
            if (str_contains((string) ($data['logo'] ?? ''), 'web-logo-173') || empty($data['logo'])) {
                $data['logo'] = 'assets/brand/logo.svg';
            }
            if (str_contains((string) ($data['favicon'] ?? ''), 'web-logo-173') || empty($data['favicon'])) {
                $data['favicon'] = 'assets/brand/icon.svg';
            }
            if (strtolower((string) ($data['meta_keywords'] ?? '')) === 'ezeemart') {
                $data['meta_keywords'] = 'MUQTARIN Store, مقترن ستور, تسوق, مصر, السعودية';
            }
            if (strtolower((string) ($data['meta_description'] ?? '')) === 'ezeemart') {
                $data['meta_description'] = 'مقترن ستور — منصة تسوق إلكترونية متعددة التجار في مصر والسعودية.';
            }
            if (str_contains((string) ($data['copyright_details'] ?? ''), '2024-2025')) {
                $data['copyright_details'] = 'Copyright © ' . date('Y') . ' MUQTARIN Store. All Rights Reserved.';
            }
            if (str_contains((string) ($data['app_short_description'] ?? ''), 'OVER $99')) {
                $data['app_short_description'] = 'Multi-Vendor Shopping Across Egypt & Saudi Arabia';
            }

            return $data;
        });
    }

    private function patchJsonSetting(string $variable, callable $mutator): void
    {
        $row = DB::table('settings')->where('variable', $variable)->first();
        if (! $row || ! is_string($row->value)) {
            return;
        }

        $decoded = json_decode($row->value, true);
        if (! is_array($decoded)) {
            return;
        }

        $updated = $mutator($decoded);
        if ($updated !== $decoded) {
            DB::table('settings')
                ->where('id', $row->id)
                ->update([
                    'value' => json_encode($updated, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }
    }
}
