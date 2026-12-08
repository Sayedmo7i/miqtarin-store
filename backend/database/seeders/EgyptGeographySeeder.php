<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EgyptGeographySeeder extends Seeder
{
    /**
     * All 27 Egyptian governorates with bilingual names, logistics zone key,
     * delivery fee (EGP), free-delivery threshold (EGP), and primary postal codes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function governorates(): array
    {
        return [
            [
                'en' => 'Cairo',
                'ar' => 'القاهرة',
                'zone' => 'greater_cairo',
                'delivery_charges' => 45,
                'min_free' => 1000,
                'zipcodes' => ['11511', '11371', '11765', '11835', '11431'],
            ],
            [
                'en' => 'Giza',
                'ar' => 'الجيزة',
                'zone' => 'greater_cairo',
                'delivery_charges' => 45,
                'min_free' => 1000,
                'zipcodes' => ['12511', '12566', '12588', '12611'],
            ],
            [
                'en' => 'Qalyubia',
                'ar' => 'القليوبية',
                'zone' => 'greater_cairo',
                'delivery_charges' => 55,
                'min_free' => 1200,
                'zipcodes' => ['13511', '13751'],
            ],
            [
                'en' => 'Alexandria',
                'ar' => 'الإسكندرية',
                'zone' => 'alexandria_north_coast',
                'delivery_charges' => 55,
                'min_free' => 1200,
                'zipcodes' => ['21500', '21519', '21615', '21934'],
            ],
            [
                'en' => 'Beheira',
                'ar' => 'البحيرة',
                'zone' => 'alexandria_north_coast',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['22511', '22744'],
            ],
            [
                'en' => 'Matrouh',
                'ar' => 'مطروح',
                'zone' => 'alexandria_north_coast',
                'delivery_charges' => 85,
                'min_free' => 2000,
                'zipcodes' => ['51511', '51714'],
            ],
            [
                'en' => 'Dakahlia',
                'ar' => 'الدقهلية',
                'zone' => 'nile_delta',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['35511', '35516'],
            ],
            [
                'en' => 'Sharqia',
                'ar' => 'الشرقية',
                'zone' => 'nile_delta',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['44511', '44629'],
            ],
            [
                'en' => 'Gharbia',
                'ar' => 'الغربية',
                'zone' => 'nile_delta',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['31511', '31951'],
            ],
            [
                'en' => 'Monufia',
                'ar' => 'المنوفية',
                'zone' => 'nile_delta',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['32511', '32897'],
            ],
            [
                'en' => 'Kafr El Sheikh',
                'ar' => 'كفر الشيخ',
                'zone' => 'nile_delta',
                'delivery_charges' => 70,
                'min_free' => 1500,
                'zipcodes' => ['33511'],
            ],
            [
                'en' => 'Damietta',
                'ar' => 'دمياط',
                'zone' => 'nile_delta',
                'delivery_charges' => 70,
                'min_free' => 1500,
                'zipcodes' => ['34511', '34517'],
            ],
            [
                'en' => 'Port Said',
                'ar' => 'بورسعيد',
                'zone' => 'suez_canal',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['42511'],
            ],
            [
                'en' => 'Ismailia',
                'ar' => 'الإسماعيلية',
                'zone' => 'suez_canal',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['41511'],
            ],
            [
                'en' => 'Suez',
                'ar' => 'السويس',
                'zone' => 'suez_canal',
                'delivery_charges' => 65,
                'min_free' => 1500,
                'zipcodes' => ['43511'],
            ],
            [
                'en' => 'Fayoum',
                'ar' => 'الفيوم',
                'zone' => 'upper_egypt',
                'delivery_charges' => 75,
                'min_free' => 1800,
                'zipcodes' => ['63511'],
            ],
            [
                'en' => 'Beni Suef',
                'ar' => 'بني سويف',
                'zone' => 'upper_egypt',
                'delivery_charges' => 75,
                'min_free' => 1800,
                'zipcodes' => ['62511'],
            ],
            [
                'en' => 'Minya',
                'ar' => 'المنيا',
                'zone' => 'upper_egypt',
                'delivery_charges' => 80,
                'min_free' => 1800,
                'zipcodes' => ['61511'],
            ],
            [
                'en' => 'Assiut',
                'ar' => 'أسيوط',
                'zone' => 'upper_egypt',
                'delivery_charges' => 80,
                'min_free' => 1800,
                'zipcodes' => ['71511'],
            ],
            [
                'en' => 'Sohag',
                'ar' => 'سوهاج',
                'zone' => 'upper_egypt',
                'delivery_charges' => 85,
                'min_free' => 2000,
                'zipcodes' => ['82511'],
            ],
            [
                'en' => 'Qena',
                'ar' => 'قنا',
                'zone' => 'upper_egypt',
                'delivery_charges' => 85,
                'min_free' => 2000,
                'zipcodes' => ['83511'],
            ],
            [
                'en' => 'Luxor',
                'ar' => 'الأقصر',
                'zone' => 'upper_egypt',
                'delivery_charges' => 90,
                'min_free' => 2000,
                'zipcodes' => ['85951'],
            ],
            [
                'en' => 'Aswan',
                'ar' => 'أسوان',
                'zone' => 'upper_egypt',
                'delivery_charges' => 95,
                'min_free' => 2000,
                'zipcodes' => ['81511'],
            ],
            [
                'en' => 'New Valley',
                'ar' => 'الوادي الجديد',
                'zone' => 'upper_egypt',
                'delivery_charges' => 110,
                'min_free' => 2500,
                'zipcodes' => ['72511'],
            ],
            [
                'en' => 'Red Sea',
                'ar' => 'البحر الأحمر',
                'zone' => 'red_sea_sinai',
                'delivery_charges' => 95,
                'min_free' => 2000,
                'zipcodes' => ['84511', '84515'],
            ],
            [
                'en' => 'North Sinai',
                'ar' => 'شمال سيناء',
                'zone' => 'red_sea_sinai',
                'delivery_charges' => 110,
                'min_free' => 2500,
                'zipcodes' => ['45511'],
            ],
            [
                'en' => 'South Sinai',
                'ar' => 'جنوب سيناء',
                'zone' => 'red_sea_sinai',
                'delivery_charges' => 100,
                'min_free' => 2200,
                'zipcodes' => ['46619', '46617'],
            ],
        ];
    }

    /**
     * Egypt logistics zones definition.
     *
     * @return array<string, array{en: string, ar: string}>
     */
    public static function zones(): array
    {
        return [
            'greater_cairo' => [
                'en' => 'Egypt - Greater Cairo',
                'ar' => 'مصر - القاهرة الكبرى',
            ],
            'alexandria_north_coast' => [
                'en' => 'Egypt - Alexandria & North Coast',
                'ar' => 'مصر - الإسكندرية والساحل الشمالي',
            ],
            'nile_delta' => [
                'en' => 'Egypt - Nile Delta',
                'ar' => 'مصر - محافظات الدلتا',
            ],
            'suez_canal' => [
                'en' => 'Egypt - Suez Canal',
                'ar' => 'مصر - مدن القناة',
            ],
            'upper_egypt' => [
                'en' => 'Egypt - Upper Egypt',
                'ar' => 'مصر - صعيد مصر',
            ],
            'red_sea_sinai' => [
                'en' => 'Egypt - Red Sea & Sinai',
                'ar' => 'مصر - البحر الأحمر وسيناء',
            ],
        ];
    }

    /**
     * Primary Egyptian fulfillment hubs (synthetic placeholder contact details).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function warehouses(): array
    {
        return [
            [
                'pickup_location' => 'EG-CAI-WH1',
                'name' => 'MUQTARIN Cairo Main Hub - مستودع القاهرة الرئيسي',
                'email' => 'cairo-hub@muqtarin.example',
                'phone' => '+201000000101',
                'address' => 'Plot 14, Industrial Logistics Park, New Cairo',
                'address2' => 'Gate 2, Fulfillment Center A',
                'city' => 'Cairo',
                'state' => 'Cairo',
                'country' => 'Egypt',
                'pincode' => '11835',
                'latitude' => '30.0074',
                'longitude' => '31.4913',
                'status' => 1,
            ],
            [
                'pickup_location' => 'EG-GIZ-WH1',
                'name' => 'MUQTARIN Giza 6th October Hub - مستودع الجيزة الرئيسي',
                'email' => 'giza-hub@muqtarin.example',
                'phone' => '+201000000102',
                'address' => '4th Industrial Zone, 6th of October City',
                'address2' => 'Warehouse Unit B-08',
                'city' => 'Giza',
                'state' => 'Giza',
                'country' => 'Egypt',
                'pincode' => '12566',
                'latitude' => '29.9602',
                'longitude' => '30.9285',
                'status' => 1,
            ],
            [
                'pickup_location' => 'EG-ALX-WH1',
                'name' => 'MUQTARIN Alexandria Hub - مستودع الإسكندرية الرئيسي',
                'email' => 'alex-hub@muqtarin.example',
                'phone' => '+201000000103',
                'address' => 'Smouha Logistics Corridor, Near Ring Road',
                'address2' => 'Distribution Bay 3',
                'city' => 'Alexandria',
                'state' => 'Alexandria',
                'country' => 'Egypt',
                'pincode' => '21500',
                'latitude' => '31.2001',
                'longitude' => '29.9187',
                'status' => 1,
            ],
        ];
    }

    public function run(): void
    {
        if (! Schema::hasTable('cities')) {
            return;
        }

        $now = now();
        $zoneCityIds = [];
        $zoneZipcodeIds = [];

        foreach (self::governorates() as $gov) {
            $cityId = $this->upsertCity(
                $gov['en'],
                $gov['ar'],
                $gov['delivery_charges'],
                $gov['min_free'],
                $now
            );

            $zoneKey = $gov['zone'];
            $zoneCityIds[$zoneKey][] = $cityId;

            if (Schema::hasTable('zipcodes')) {
                foreach ($gov['zipcodes'] as $code) {
                    $zipId = $this->upsertZipcode(
                        $code,
                        $cityId,
                        $gov['delivery_charges'],
                        $gov['min_free'],
                        $now
                    );
                    $zoneZipcodeIds[$zoneKey][] = $zipId;
                }
            }
        }

        if (Schema::hasTable('zones')) {
            foreach (self::zones() as $zoneKey => $labels) {
                $cityIds = array_values(array_unique($zoneCityIds[$zoneKey] ?? []));
                $zipcodeIds = array_values(array_unique($zoneZipcodeIds[$zoneKey] ?? []));

                $this->upsertZone(
                    $labels['en'],
                    $labels['ar'],
                    implode(',', $cityIds),
                    implode(',', $zipcodeIds),
                    $now
                );
            }
        }

        if (Schema::hasTable('pickup_locations')) {
            $defaultSellerId = $this->resolveDefaultSellerId();
            foreach (self::warehouses() as $warehouse) {
                $existing = DB::table('pickup_locations')
                    ->where('pickup_location', $warehouse['pickup_location'])
                    ->first();

                $payload = array_merge($warehouse, [
                    'seller_id' => $defaultSellerId,
                    'updated_at' => $now,
                ]);

                if ($existing) {
                    DB::table('pickup_locations')
                        ->where('id', $existing->id)
                        ->update($payload);
                } else {
                    $payload['created_at'] = $now;
                    DB::table('pickup_locations')->insert($payload);
                }
            }
        }
    }

    private function upsertCity(string $en, string $ar, float $deliveryCharges, float $minFree, $now): int
    {
        $encoded = json_encode(['en' => $en, 'ar' => $ar], JSON_UNESCAPED_UNICODE);
        $existingId = $this->findRowIdByEnglishName('cities', $en);

        if ($existingId !== null) {
            DB::table('cities')->where('id', $existingId)->update([
                'name' => $encoded,
                'delivery_charges' => $deliveryCharges,
                'minimum_free_delivery_order_amount' => $minFree,
                'updated_at' => $now,
            ]);

            return $existingId;
        }

        return (int) DB::table('cities')->insertGetId([
            'name' => $encoded,
            'delivery_charges' => $deliveryCharges,
            'minimum_free_delivery_order_amount' => $minFree,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function upsertZipcode(string $zipcode, int $cityId, float $deliveryCharges, float $minFree, $now): int
    {
        $existing = DB::table('zipcodes')
            ->where('zipcode', $zipcode)
            ->where('city_id', $cityId)
            ->first();

        if ($existing) {
            DB::table('zipcodes')->where('id', $existing->id)->update([
                'delivery_charges' => $deliveryCharges,
                'minimum_free_delivery_order_amount' => $minFree,
                'updated_at' => $now,
            ]);

            return (int) $existing->id;
        }

        return (int) DB::table('zipcodes')->insertGetId([
            'zipcode' => $zipcode,
            'city_id' => $cityId,
            'delivery_charges' => $deliveryCharges,
            'minimum_free_delivery_order_amount' => $minFree,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function upsertZone(string $en, string $ar, string $cityIds, string $zipcodeIds, $now): void
    {
        $encoded = json_encode(['en' => $en, 'ar' => $ar], JSON_UNESCAPED_UNICODE);
        $existingId = $this->findRowIdByEnglishName('zones', $en);

        if ($existingId !== null) {
            DB::table('zones')->where('id', $existingId)->update([
                'name' => $encoded,
                'serviceable_city_ids' => $cityIds,
                'serviceable_zipcode_ids' => $zipcodeIds,
                'status' => 1,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('zones')->insert([
            'name' => $encoded,
            'serviceable_city_ids' => $cityIds,
            'serviceable_zipcode_ids' => $zipcodeIds,
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function findRowIdByEnglishName(string $table, string $englishName): ?int
    {
        $target = mb_strtolower(trim($englishName));
        $rows = DB::table($table)->select('id', 'name')->get();

        foreach ($rows as $row) {
            $raw = (string) $row->name;
            $decoded = json_decode($raw, true);
            $candidate = is_array($decoded) ? (string) ($decoded['en'] ?? '') : $raw;
            if (mb_strtolower(trim($candidate)) === $target) {
                return (int) $row->id;
            }
        }

        return null;
    }

    private function resolveDefaultSellerId(): int
    {
        if (Schema::hasTable('seller_data')) {
            $seller = DB::table('seller_data')->select('user_id')->orderBy('id')->first();
            if ($seller && ! empty($seller->user_id)) {
                return (int) $seller->user_id;
            }
        }

        if (Schema::hasTable('users')) {
            $user = DB::table('users')->select('id')->orderBy('id')->first();
            if ($user) {
                return (int) $user->id;
            }
        }

        return 1;
    }
}
