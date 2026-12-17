<?php

namespace Database\Seeders;

use App\Models\StoreRegion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreRegionSeeder extends Seeder
{
    public const REGION_STORE_SLUGS = [
        'EG' => 'muqtarin-egypt',
        'SA' => 'muqtarin-saudi',
        'DIGITAL' => 'muqtarin-digital',
    ];

    public function run(): void
    {
        $hasStoreIdCol = Schema::hasTable('store_regions') && Schema::hasColumn('store_regions', 'store_id');
        $storeIdsBySlug = [];
        if ($hasStoreIdCol && Schema::hasTable('stores')) {
            $storeIdsBySlug = DB::table('stores')
                ->whereIn('slug', array_values(self::REGION_STORE_SLUGS))
                ->pluck('id', 'slug')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        $regions = [
            [
                'country_code' => 'EG',
                'name_ar' => 'متجر مقترن مصر',
                'name_en' => 'MUQTARIN Egypt',
                'flag_emoji' => '🇪🇬',
                'currency_code' => 'EGP',
                'currency_symbol_ar' => 'ج.م',
                'currency_symbol_en' => 'EGP',
                'exchange_rate' => 1.000000,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => false,
                'description_ar' => 'توصيل سريع داخل مصر بالجنيه المصري (27 محافظة و6 مناطق شحن)',
                'description_en' => 'Fast local delivery across Egypt in EGP (27 governorates & 6 shipping zones)',
                'sort_order' => 1,
            ],
            [
                'country_code' => 'SA',
                'name_ar' => 'متجر مقترن السعودية',
                'name_en' => 'MUQTARIN Saudi Arabia',
                'flag_emoji' => '🇸🇦',
                'currency_code' => 'SAR',
                'currency_symbol_ar' => 'ر.س',
                'currency_symbol_en' => 'SAR',
                'exchange_rate' => 0.080000,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => false,
                'description_ar' => 'توصيل لجميع مناطق المملكة بالريال السعودي (22 مدينة و5 مناطق شحن)',
                'description_en' => 'Nationwide delivery across Saudi Arabia in SAR (22 cities & 5 shipping zones)',
                'sort_order' => 2,
            ],
            [
                'country_code' => 'DIGITAL',
                'name_ar' => 'متجر مقترن الرقمي',
                'name_en' => 'MUQTARIN Digital',
                'flag_emoji' => '💻',
                'currency_code' => 'USD',
                'currency_symbol_ar' => '$',
                'currency_symbol_en' => '$',
                'exchange_rate' => 0.020000,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => true,
                'description_ar' => 'منتجات رقمية فورية بدون حاجة لعنوان شحن',
                'description_en' => 'Instant global digital delivery with no shipping needed',
                'sort_order' => 3,
            ],
        ];

        foreach ($regions as $region) {
            if ($hasStoreIdCol) {
                $slug = self::REGION_STORE_SLUGS[$region['country_code']] ?? null;
                if ($slug && isset($storeIdsBySlug[$slug])) {
                    $region['store_id'] = $storeIdsBySlug[$slug];
                }
            }

            StoreRegion::updateOrCreate(
                ['country_code' => $region['country_code']],
                $region
            );
        }
    }
}
