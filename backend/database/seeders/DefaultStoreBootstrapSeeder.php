<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DefaultStoreBootstrapSeeder extends Seeder
{
    /**
     * Canonical regional stores seeded on first deploy:
     *  1. MUQTARIN Egypt (`muqtarin-egypt`, default store, linked to region `EG` / EGP)
     *  2. MUQTARIN Saudi Arabia (`muqtarin-saudi`, linked to region `SA` / SAR)
     *  3. MUQTARIN Digital (`muqtarin-digital`, linked to region `DIGITAL` / USD)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function storeDefinitions(): array
    {
        return [
            [
                'slug' => 'muqtarin-egypt',
                'is_default_store' => 1,
                'name' => [
                    'en' => 'MUQTARIN Egypt',
                    'ar' => 'متجر مقترن مصر',
                ],
                'description' => [
                    'en' => 'MUQTARIN Egypt — Multi-vendor marketplace across all 27 Egyptian governorates.',
                    'ar' => 'متجر مقترن مصر — منصة تسوق إلكترونية متعددة التجار تغطي جميع محافظات مصر الـ 27.',
                ],
                'primary_color' => '#0F4C3A',
                'secondary_color' => '#10B981',
                'hover_color' => '#0A3528',
                'active_color' => '#0F4C3A',
                'background_color' => '#FAF8F5',
                'delivery_charge_type' => 'delivery_charge_on_order',
                'product_deliverability_type' => 'city_wise_deliverability',
                'web_home_page_theme' => 'web_home_page_theme_muqtarin_editorial',
                'category_section_title' => [
                    'en' => 'Shop by Category — Egypt',
                    'ar' => 'تصفح أقسام متجر مصر',
                ],
            ],
            [
                'slug' => 'muqtarin-saudi',
                'is_default_store' => 0,
                'name' => [
                    'en' => 'MUQTARIN Saudi Arabia',
                    'ar' => 'متجر مقترن السعودية',
                ],
                'description' => [
                    'en' => 'MUQTARIN Saudi Arabia — Multi-vendor marketplace across all 13 Saudi provinces.',
                    'ar' => 'متجر مقترن السعودية — منصة تسوق إلكترونية متعددة التجار تغطي جميع مناطق المملكة الـ 13.',
                ],
                'primary_color' => '#0B5D3B',
                'secondary_color' => '#C89B3C',
                'hover_color' => '#073F28',
                'active_color' => '#0B5D3B',
                'background_color' => '#FAF8F5',
                'delivery_charge_type' => 'delivery_charge_on_order',
                'product_deliverability_type' => 'city_wise_deliverability',
                'web_home_page_theme' => 'web_home_page_theme_muqtarin_editorial',
                'category_section_title' => [
                    'en' => 'Shop by Category — Saudi Arabia',
                    'ar' => 'تصفح أقسام متجر السعودية',
                ],
            ],
            [
                'slug' => 'muqtarin-digital',
                'is_default_store' => 0,
                'name' => [
                    'en' => 'MUQTARIN Digital',
                    'ar' => 'متجر مقترن الرقمي',
                ],
                'description' => [
                    'en' => 'MUQTARIN Digital — Instant digital goods, software licenses, e-cards, and e-books.',
                    'ar' => 'متجر مقترن الرقمي — منتجات رقمية وبطاقات شحن وبرامج وكتب إلكترونية بتسليم فوري بدون شحن.',
                ],
                'primary_color' => '#0F3D4C',
                'secondary_color' => '#22C55E',
                'hover_color' => '#0A2933',
                'active_color' => '#0F3D4C',
                'background_color' => '#F7FAF9',
                'delivery_charge_type' => '',
                'product_deliverability_type' => 'all',
                'web_home_page_theme' => 'web_home_page_theme_muqtarin_bento',
                'category_section_title' => [
                    'en' => 'Digital Categories',
                    'ar' => 'أقسام المتجر الرقمي',
                ],
            ],
        ];
    }

    /**
     * Ensure a freshly imported database has everything required for the
     * storefront & admin panel to render cleanly on first deploy:
     *  - 3 independent regional stores (`muqtarin-egypt`, `muqtarin-saudi`, `muqtarin-digital`)
     *  - Arabic (`ar`, RTL) + English (`en`) entries in `languages`
     *  - EGP, SAR, and USD entries in `currencies`
     *  - Clean MUQTARIN branding replacing all legacy upstream placeholder settings & policies
     */
    public function run(): void
    {
        $this->seedRegionalStores();
        $this->seedLanguages();
        $this->seedCurrencies();
        $this->replaceUpstreamPlaceholderSettings();
    }

    private function seedRegionalStores(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        $now = now();
        $columns = array_flip(Schema::getColumnListing('stores'));
        $hasSlugCol = isset($columns['slug']);

        // Smoothly upgrade an earlier single-store bootstrap row (`muqtarin-store`) into `muqtarin-egypt`
        if ($hasSlugCol) {
            $legacySingleStore = DB::table('stores')->where('slug', 'muqtarin-store')->first();
            $egyptStoreExists = DB::table('stores')->where('slug', 'muqtarin-egypt')->exists();
            if ($legacySingleStore && ! $egyptStoreExists) {
                $egyptDef = self::storeDefinitions()[0];
                $upgradePayload = $this->buildStorePayload($egyptDef, $columns, $now, includeCreatedAt: false);
                DB::table('stores')->where('id', $legacySingleStore->id)->update($upgradePayload);
            }
        }

        foreach (self::storeDefinitions() as $def) {
            if ($hasSlugCol && DB::table('stores')->where('slug', $def['slug'])->exists()) {
                continue;
            }

            if (! $hasSlugCol && DB::table('stores')->count() >= count(self::storeDefinitions())) {
                break;
            }

            $payload = $this->buildStorePayload($def, $columns, $now, includeCreatedAt: true);
            DB::table('stores')->insert($payload);
        }

        // Guarantee at least one active default store exists
        if (isset($columns['is_default_store']) && isset($columns['status'])) {
            if (! DB::table('stores')->where('is_default_store', 1)->where('status', 1)->exists()) {
                $firstId = DB::table('stores')->where('status', 1)->orderBy('id')->value('id');
                if ($firstId !== null) {
                    DB::table('stores')->where('id', $firstId)->update(['is_default_store' => 1]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  array<string, int>  $columns
     * @return array<string, mixed>
     */
    private function buildStorePayload(array $def, array $columns, mixed $now, bool $includeCreatedAt): array
    {
        $storeSettings = [
            'store_style' => 'style_1',
            'product_style' => 'style_1',
            'category_style' => 'category_style_1',
            'category_card_style' => 'category_card_style_1',
            'brand_style' => 'brands_style_1',
            'offer_slider_style' => 'style_1',
            'web_home_page_theme' => $def['web_home_page_theme'],
            'products_display_style_for_web' => 'products_display_style_for_web_6',
            'categories_display_style_for_web' => 'categories_display_style_for_web_4',
            'brands_display_style_for_web' => 'brands_display_style_for_web_4',
            'wishlist_display_style_for_web' => 'wishlist_display_style_for_web_3',
            'web_product_details_style' => 'web_product_details_style_3',
            'category_section_title' => $def['category_section_title'],
        ];

        $candidatePayload = [
            'name' => json_encode($def['name'], JSON_UNESCAPED_UNICODE),
            'slug' => $def['slug'],
            'description' => json_encode($def['description'], JSON_UNESCAPED_UNICODE),
            'image' => 'assets/brand/logo.svg',
            'banner_image' => 'assets/brand/hero-editorial.svg',
            'banner_image_for_most_selling_product' => 'assets/brand/hero-editorial.svg',
            'stack_image' => 'assets/brand/icon.svg',
            'login_image' => 'assets/brand/hero-editorial.svg',
            'half_store_logo' => 'assets/brand/logo.svg',
            'disk' => 'public',
            'is_single_seller_order_system' => 0,
            'is_default_store' => $def['is_default_store'],
            'note_for_necessary_documents' => '',
            'primary_color' => $def['primary_color'],
            'secondary_color' => $def['secondary_color'],
            'hover_color' => $def['hover_color'],
            'active_color' => $def['active_color'],
            'background_color' => $def['background_color'],
            'store_settings' => json_encode($storeSettings, JSON_UNESCAPED_UNICODE),
            'status' => 1,
            'rating' => 0,
            'no_of_ratings' => 0,
            'delivery_charge_type' => $def['delivery_charge_type'],
            'delivery_charge_amount' => 0,
            'minimum_free_delivery_amount' => 0,
            'product_deliverability_type' => $def['product_deliverability_type'],
            'updated_at' => $now,
        ];

        if ($includeCreatedAt) {
            $candidatePayload['created_at'] = $now;
        }

        return array_intersect_key($candidatePayload, $columns);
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
            $appName = strtolower((string) ($data['app_name'] ?? ''));
            if ($appName === '' || str_contains($appName, 'eshop') || str_contains($appName, 'ezeemart')) {
                $data['app_name'] = 'MUQTARIN Store';
            }
            if (str_contains(strtolower((string) ($data['support_email'] ?? '')), 'ezeemart')
                || str_contains(strtolower((string) ($data['support_email'] ?? '')), 'eshop')
                || empty($data['support_email'])) {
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
            if (strtolower((string) ($data['deep_link_scheme'] ?? '')) === 'eshop') {
                $data['deep_link_scheme'] = 'muqtarin';
            }

            return $data;
        });

        $this->patchJsonSetting('web_settings', function (array $data): array {
            $siteTitle = strtolower((string) ($data['site_title'] ?? ''));
            if ($siteTitle === '' || str_contains($siteTitle, 'ezeemart') || str_contains($siteTitle, 'eshop')) {
                $data['site_title'] = 'MUQTARIN Store';
            }
            if (str_contains(strtolower((string) ($data['support_email'] ?? '')), 'ezeemart')
                || str_contains(strtolower((string) ($data['support_email'] ?? '')), 'eshop')
                || empty($data['support_email'])) {
                $data['support_email'] = 'support@muqtaren.com';
            }
            if (str_contains((string) ($data['support_number'] ?? ''), '98765 43210')) {
                $data['support_number'] = '+20 100 000 0000';
            }
            if (str_contains((string) ($data['address'] ?? ''), 'Bhuj') || str_contains((string) ($data['address'] ?? ''), 'Gujarat')) {
                $data['address'] = 'Cairo, Egypt & Riyadh, Saudi Arabia';
            }
            if (str_contains((string) ($data['map_iframe'] ?? ''), 'Bhuj') || str_contains((string) ($data['map_iframe'] ?? ''), 'Gujarat')) {
                $data['map_iframe'] = '';
            }
            if (str_contains((string) ($data['logo'] ?? ''), 'web-logo-173') || empty($data['logo'])) {
                $data['logo'] = 'assets/brand/logo.svg';
            }
            if (str_contains((string) ($data['favicon'] ?? ''), 'web-logo-173') || empty($data['favicon'])) {
                $data['favicon'] = 'assets/brand/icon.svg';
            }
            if (str_contains(strtolower((string) ($data['meta_keywords'] ?? '')), 'ezeemart')
                || str_contains(strtolower((string) ($data['meta_keywords'] ?? '')), 'eshop')) {
                $data['meta_keywords'] = 'MUQTARIN Store, مقترن ستور, تسوق, مصر, السعودية';
            }
            if (str_contains(strtolower((string) ($data['meta_description'] ?? '')), 'ezeemart')
                || str_contains(strtolower((string) ($data['meta_description'] ?? '')), 'eshop')) {
                $data['meta_description'] = 'مقترن ستور — منصة تسوق إلكترونية متعددة المتاجر في مصر والسعودية والمنتجات الرقمية.';
            }
            if (str_contains((string) ($data['copyright_details'] ?? ''), '2024-2025')) {
                $data['copyright_details'] = 'Copyright © ' . date('Y') . ' MUQTARIN Store. All Rights Reserved.';
            }
            if (str_contains((string) ($data['app_short_description'] ?? ''), 'OVER $99')) {
                $data['app_short_description'] = 'Multi-Store Shopping Across Egypt, Saudi Arabia & Digital Products';
            }

            return $data;
        });

        $this->patchJsonSetting('firebase_settings', function (array $data): array {
            foreach (['storageBucket', 'authDomain', 'databaseURL', 'projectId'] as $field) {
                $val = strtolower((string) ($data[$field] ?? ''));
                if (str_contains($val, 'ezeemart') || str_contains($val, 'eshop')) {
                    $data[$field] = '';
                }
            }

            return $data;
        });

        $policyDefaults = [
            'terms_and_conditions' => '<p>مرحبًا بك في <strong>مقترن ستور (MUQTARIN Store)</strong>. باستخدامك لمنصة <strong>store.muqtaren.com</strong>، فإنك توافق على الالتزام بشروط الاستخدام والسياسات المعمول بها في متجر مصر ومتجر السعودية والمتجر الرقمي.</p>',
            'privacy_policy' => '<p>يلتزم <strong>مقترن ستور (MUQTARIN Store)</strong> بحماية خصوصية بيانات العملاء والتجار وتشفير جميع المعاملات وفق أعلى معايير الأمان.</p>',
            'shipping_policy' => '<p>يوفر <strong>مقترن ستور</strong> خدمات شحن وتوصيل سريعة عبر شبكة مستودعاتنا ومناطق الشحن المعتمدة في مصر والسعودية، وتسليمًا فوريًا للمنتجات الرقمية بدون الحاجة لشحن.</p>',
            'return_policy' => '<p>يحق للعميل طلب الاسترجاع أو الاستبدال للمنتجات المادية المؤهلة وفق سياسة <strong>مقترن ستور (MUQTARIN Store)</strong> خلال المدة المحددة بعد الاستلام.</p>',
            'about_us' => '<p><strong>مقترن ستور (MUQTARIN Store)</strong> منصة تجارة إلكترونية متعددة المتاجر والتجار تخدم مصر والسعودية والمنتجات الرقمية.</p>',
            'seller_terms_and_conditions' => '<p>شروط وأحكام انضمام التجار والبيع عبر منصة <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
            'seller_privacy_policy' => '<p>سياسة خصوصية بيانات التجار والشركاء على منصة <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
            'delivery_boy_terms_and_conditions' => '<p>شروط وأحكام مناديب التوصيل المعتمدين لدى <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
            'delivery_boy_privacy_policy' => '<p>سياسة خصوصية مناديب التوصيل على منصة <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
            'admin_terms_and_conditions' => '<p>سياسات الإدارة والتشغيل الخاصة بمنصة <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
            'admin_privacy_policy' => '<p>سياسة خصوصية لوحة إدارة <strong>مقترن ستور (MUQTARIN Store)</strong>.</p>',
        ];

        foreach ($policyDefaults as $variable => $cleanHtml) {
            $this->patchJsonSetting($variable, function (array $data) use ($variable, $cleanHtml): array {
                $raw = (string) ($data[$variable] ?? '');
                if (preg_match('/eshop|ezeemart|wrteam|bhuj|gujarat|cityecommerce/i', $raw)) {
                    $data[$variable] = $cleanHtml;
                }

                return $data;
            });
        }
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
