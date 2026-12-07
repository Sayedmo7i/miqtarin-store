<?php

namespace Database\Seeders;

use App\Models\StoreRegion;
use Illuminate\Database\Seeder;

class StoreRegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            [
                'country_code' => 'EG',
                'name_ar' => 'مصر',
                'name_en' => 'Egypt',
                'flag_emoji' => '🇪🇬',
                'currency_code' => 'EGP',
                'currency_symbol_ar' => 'ج.م',
                'currency_symbol_en' => 'EGP',
                'exchange_rate' => 1.000000,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => false,
                'description_ar' => 'توصيل سريع داخل مصر بالجنيه المصري',
                'description_en' => 'Fast local delivery across Egypt in EGP',
                'sort_order' => 1,
            ],
            [
                'country_code' => 'SA',
                'name_ar' => 'السعودية',
                'name_en' => 'Saudi Arabia',
                'flag_emoji' => '🇸🇦',
                'currency_code' => 'SAR',
                'currency_symbol_ar' => 'ر.س',
                'currency_symbol_en' => 'SAR',
                'exchange_rate' => 0.080000,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => false,
                'description_ar' => 'توصيل لجميع مناطق المملكة بالريال السعودي',
                'description_en' => 'Nationwide delivery across Saudi Arabia in SAR',
                'sort_order' => 2,
            ],
            [
                'country_code' => 'DIGITAL',
                'name_ar' => 'متجر المنتجات الرقمية',
                'name_en' => 'Digital Products Store',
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
            StoreRegion::updateOrCreate(
                ['country_code' => $region['country_code']],
                $region
            );
        }
    }
}
