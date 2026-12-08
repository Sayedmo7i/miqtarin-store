<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaudiGeographySeeder extends Seeder
{
    /**
     * Major Saudi cities covering all 13 administrative provinces with bilingual names,
     * logistics zone key, delivery fee (SAR), free-delivery threshold (SAR), and 5-digit national postal codes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cities(): array
    {
        return [
            [
                'en' => 'Riyadh',
                'ar' => 'الرياض',
                'zone' => 'central',
                'delivery_charges' => 18,
                'min_free' => 250,
                'zipcodes' => ['11564', '12211', '13241', '11411'],
            ],
            [
                'en' => 'Buraidah',
                'ar' => 'بريدة',
                'zone' => 'central',
                'delivery_charges' => 24,
                'min_free' => 300,
                'zipcodes' => ['52381', '51411'],
            ],
            [
                'en' => 'Unaizah',
                'ar' => 'عنيزة',
                'zone' => 'central',
                'delivery_charges' => 24,
                'min_free' => 300,
                'zipcodes' => ['56435'],
            ],
            [
                'en' => 'Jeddah',
                'ar' => 'جدة',
                'zone' => 'western',
                'delivery_charges' => 18,
                'min_free' => 250,
                'zipcodes' => ['21442', '23432', '22233'],
            ],
            [
                'en' => 'Makkah',
                'ar' => 'مكة المكرمة',
                'zone' => 'western',
                'delivery_charges' => 20,
                'min_free' => 250,
                'zipcodes' => ['24231', '21955'],
            ],
            [
                'en' => 'Madinah',
                'ar' => 'المدينة المنورة',
                'zone' => 'western',
                'delivery_charges' => 22,
                'min_free' => 280,
                'zipcodes' => ['42311', '41411'],
            ],
            [
                'en' => 'Taif',
                'ar' => 'الطائف',
                'zone' => 'western',
                'delivery_charges' => 24,
                'min_free' => 300,
                'zipcodes' => ['26511', '21944'],
            ],
            [
                'en' => 'Yanbu',
                'ar' => 'ينبع',
                'zone' => 'western',
                'delivery_charges' => 26,
                'min_free' => 320,
                'zipcodes' => ['46421'],
            ],
            [
                'en' => 'Dammam',
                'ar' => 'الدمام',
                'zone' => 'eastern',
                'delivery_charges' => 18,
                'min_free' => 250,
                'zipcodes' => ['32241', '31411'],
            ],
            [
                'en' => 'Khobar',
                'ar' => 'الخبر',
                'zone' => 'eastern',
                'delivery_charges' => 18,
                'min_free' => 250,
                'zipcodes' => ['34424', '31952'],
            ],
            [
                'en' => 'Dhahran',
                'ar' => 'الظهران',
                'zone' => 'eastern',
                'delivery_charges' => 18,
                'min_free' => 250,
                'zipcodes' => ['34464'],
            ],
            [
                'en' => 'Al-Ahsa',
                'ar' => 'الأحساء',
                'zone' => 'eastern',
                'delivery_charges' => 22,
                'min_free' => 300,
                'zipcodes' => ['36361', '31982'],
            ],
            [
                'en' => 'Jubail',
                'ar' => 'الجبيل',
                'zone' => 'eastern',
                'delivery_charges' => 22,
                'min_free' => 300,
                'zipcodes' => ['35514'],
            ],
            [
                'en' => 'Tabuk',
                'ar' => 'تبوك',
                'zone' => 'northern',
                'delivery_charges' => 28,
                'min_free' => 350,
                'zipcodes' => ['47311', '71411'],
            ],
            [
                'en' => 'Hail',
                'ar' => 'حائل',
                'zone' => 'northern',
                'delivery_charges' => 26,
                'min_free' => 320,
                'zipcodes' => ['55421'],
            ],
            [
                'en' => 'Sakaka',
                'ar' => 'سكاكا (الجوف)',
                'zone' => 'northern',
                'delivery_charges' => 30,
                'min_free' => 350,
                'zipcodes' => ['72341'],
            ],
            [
                'en' => 'Arar',
                'ar' => 'عرعر (الحدود الشمالية)',
                'zone' => 'northern',
                'delivery_charges' => 30,
                'min_free' => 350,
                'zipcodes' => ['73311'],
            ],
            [
                'en' => 'Abha',
                'ar' => 'أبها (عسير)',
                'zone' => 'southern',
                'delivery_charges' => 26,
                'min_free' => 320,
                'zipcodes' => ['62521'],
            ],
            [
                'en' => 'Khamis Mushait',
                'ar' => 'خميس مشيط',
                'zone' => 'southern',
                'delivery_charges' => 26,
                'min_free' => 320,
                'zipcodes' => ['62461'],
            ],
            [
                'en' => 'Najran',
                'ar' => 'نجران',
                'zone' => 'southern',
                'delivery_charges' => 30,
                'min_free' => 350,
                'zipcodes' => ['66241'],
            ],
            [
                'en' => 'Jazan',
                'ar' => 'جازان',
                'zone' => 'southern',
                'delivery_charges' => 28,
                'min_free' => 350,
                'zipcodes' => ['82722'],
            ],
            [
                'en' => 'Al-Baha',
                'ar' => 'الباحة',
                'zone' => 'southern',
                'delivery_charges' => 28,
                'min_free' => 350,
                'zipcodes' => ['65525'],
            ],
        ];
    }

    /**
     * Saudi logistics zones definition.
     *
     * @return array<string, array{en: string, ar: string}>
     */
    public static function zones(): array
    {
        return [
            'central' => [
                'en' => 'Saudi Arabia - Central Region',
                'ar' => 'السعودية - المنطقة الوسطى',
            ],
            'western' => [
                'en' => 'Saudi Arabia - Western Region',
                'ar' => 'السعودية - المنطقة الغربية',
            ],
            'eastern' => [
                'en' => 'Saudi Arabia - Eastern Province',
                'ar' => 'السعودية - المنطقة الشرقية',
            ],
            'northern' => [
                'en' => 'Saudi Arabia - Northern Region',
                'ar' => 'السعودية - المنطقة الشمالية',
            ],
            'southern' => [
                'en' => 'Saudi Arabia - Southern Region',
                'ar' => 'السعودية - المنطقة الجنوبية',
            ],
        ];
    }

    /**
     * Primary Saudi fulfillment hubs (synthetic placeholder contact details).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function warehouses(): array
    {
        return [
            [
                'pickup_location' => 'SA-RUH-WH1',
                'name' => 'MUQTARIN Riyadh Main Hub - مستودع الرياض الرئيسي',
                'email' => 'riyadh-hub@muqtarin.example',
                'phone' => '+966500000101',
                'address' => 'Al-Sulay Logistics Park, Eastern Ring Road',
                'address2' => 'Fulfillment Center 1, Gate A',
                'city' => 'Riyadh',
                'state' => 'Riyadh Province',
                'country' => 'Saudi Arabia',
                'pincode' => '11564',
                'latitude' => '24.6333',
                'longitude' => '46.8167',
                'status' => 1,
            ],
            [
                'pickup_location' => 'SA-JED-WH1',
                'name' => 'MUQTARIN Jeddah Red Sea Hub - مستودع جدة الرئيسي',
                'email' => 'jeddah-hub@muqtarin.example',
                'phone' => '+966500000102',
                'address' => 'Al-Khumrah Logistics District, South Jeddah',
                'address2' => 'Warehouse Unit W-04',
                'city' => 'Jeddah',
                'state' => 'Makkah Province',
                'country' => 'Saudi Arabia',
                'pincode' => '21442',
                'latitude' => '21.3728',
                'longitude' => '39.2169',
                'status' => 1,
            ],
            [
                'pickup_location' => 'SA-DMM-WH1',
                'name' => 'MUQTARIN Dammam Eastern Hub - مستودع الدمام الرئيسي',
                'email' => 'dammam-hub@muqtarin.example',
                'phone' => '+966500000103',
                'address' => '2nd Industrial City Logistics Zone, Dammam',
                'address2' => 'Distribution Bay E-02',
                'city' => 'Dammam',
                'state' => 'Eastern Province',
                'country' => 'Saudi Arabia',
                'pincode' => '32241',
                'latitude' => '26.2540',
                'longitude' => '49.9854',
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

        foreach (self::cities() as $city) {
            $cityId = $this->upsertCity(
                $city['en'],
                $city['ar'],
                $city['delivery_charges'],
                $city['min_free'],
                $now
            );

            $zoneKey = $city['zone'];
            $zoneCityIds[$zoneKey][] = $cityId;

            if (Schema::hasTable('zipcodes')) {
                foreach ($city['zipcodes'] as $code) {
                    $zipId = $this->upsertZipcode(
                        $code,
                        $cityId,
                        $city['delivery_charges'],
                        $city['min_free'],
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
