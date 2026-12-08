<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SettingController;
use App\Services\MediaService;
use App\Services\StoreService;
use App\Support\PhoneNumberNormalizer;
use Database\Seeders\ArabicCategoryTreeSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DefaultStoreBootstrapSeeder;
use Database\Seeders\EgyptGeographySeeder;
use Database\Seeders\SaudiGeographySeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

class FoundationDataAndFirstDeployTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('product_region_settings');
        Schema::dropIfExists('store_regions');
        Schema::dropIfExists('pickup_locations');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('zipcodes');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('currencies');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->string('country_code')->nullable();
            $table->string('password')->nullable();
            $table->integer('role_id')->default(2);
            $table->tinyInteger('active')->default(1);
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('banner_image')->nullable();
            $table->string('half_store_logo')->nullable();
            $table->string('primary_color')->nullable();
            $table->string('secondary_color')->nullable();
            $table->text('store_settings')->nullable();
            $table->tinyInteger('is_default_store')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table): void {
            $table->id();
            $table->string('language');
            $table->string('code');
            $table->tinyInteger('is_rtl')->default(0);
            $table->string('native_language')->nullable();
            $table->timestamps();
        });

        Schema::create('currencies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->string('symbol');
            $table->double('exchange_rate')->default(1);
            $table->tinyInteger('is_default')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('variable');
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->text('name');
            $table->double('minimum_free_delivery_order_amount')->default(0);
            $table->double('delivery_charges')->default(0);
            $table->timestamps();
        });

        Schema::create('zipcodes', function (Blueprint $table): void {
            $table->id();
            $table->string('zipcode', 512);
            $table->integer('city_id');
            $table->double('minimum_free_delivery_order_amount')->default(0);
            $table->double('delivery_charges')->default(0);
            $table->timestamps();
        });

        Schema::create('zones', function (Blueprint $table): void {
            $table->id();
            $table->text('name');
            $table->text('serviceable_city_ids')->nullable();
            $table->text('serviceable_zipcode_ids')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('pickup_locations', function (Blueprint $table): void {
            $table->id();
            $table->integer('seller_id')->default(1);
            $table->string('pickup_location');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('address2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('pincode')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->integer('store_id')->default(1);
            $table->text('name');
            $table->integer('parent_id')->default(0);
            $table->string('slug');
            $table->string('image')->nullable();
            $table->string('banner')->nullable();
            $table->string('style')->nullable();
            $table->integer('row_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->double('affiliate_commission')->default(0);
            $table->tinyInteger('is_in_affiliate')->default(0);
            $table->integer('clicks')->default(0);
            $table->timestamps();
        });

        $regionsMigration = require database_path('migrations/2026_12_07_000001_create_store_regions_table.php');
        $regionsMigration->up();
        $regionStoreMigration = require database_path('migrations/2026_12_08_000001_add_store_id_to_store_regions_table.php');
        $regionStoreMigration->up();

        DB::table('stores')->insert([
            'id' => 1,
            'name' => json_encode(['en' => 'MUQTARIN Store', 'ar' => 'مقترن ستور'], JSON_UNESCAPED_UNICODE),
            'slug' => 'muqtarin-store',
            'is_default_store' => 1,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_egypt_geography_seeder_populates_27_governorates_6_zones_and_3_warehouses_idempotently(): void
    {
        $seeder = new EgyptGeographySeeder();
        $seeder->run();
        $seeder->run();

        $this->assertCount(27, EgyptGeographySeeder::governorates());
        $this->assertSame(27, DB::table('cities')->count());
        $this->assertGreaterThanOrEqual(35, DB::table('zipcodes')->count());
        $this->assertSame(6, DB::table('zones')->count());
        $this->assertSame(3, DB::table('pickup_locations')->count());

        $cairo = DB::table('cities')->where('name', 'like', '%القاهرة%')->first();
        $this->assertNotNull($cairo);
        $decoded = json_decode((string) $cairo->name, true);
        $this->assertSame('Cairo', $decoded['en']);
        $this->assertSame('القاهرة', $decoded['ar']);

        $warehouseCodes = DB::table('pickup_locations')->pluck('pickup_location')->all();
        $this->assertEqualsCanonicalizing(['EG-CAI-WH1', 'EG-GIZ-WH1', 'EG-ALX-WH1'], $warehouseCodes);
    }

    public function test_saudi_geography_seeder_populates_cities_5_zones_and_3_warehouses_idempotently(): void
    {
        $seeder = new SaudiGeographySeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(count(SaudiGeographySeeder::cities()), DB::table('cities')->count());
        $this->assertSame(5, DB::table('zones')->count());
        $this->assertSame(3, DB::table('pickup_locations')->count());

        $riyadh = DB::table('cities')->where('name', 'like', '%الرياض%')->first();
        $this->assertNotNull($riyadh);
        $decoded = json_decode((string) $riyadh->name, true);
        $this->assertSame('Riyadh', $decoded['en']);
        $this->assertSame('الرياض', $decoded['ar']);

        $warehouseCodes = DB::table('pickup_locations')->pluck('pickup_location')->all();
        $this->assertEqualsCanonicalizing(['SA-RUH-WH1', 'SA-JED-WH1', 'SA-DMM-WH1'], $warehouseCodes);
    }

    public function test_arabic_category_tree_seeder_seeds_94_bilingual_categories_and_all_images_resolve(): void
    {
        $seeder = new ArabicCategoryTreeSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(94, DB::table('categories')->count());
        $this->assertSame(15, DB::table('categories')->where('parent_id', 0)->count());
        $this->assertSame(79, DB::table('categories')->where('parent_id', '>', 0)->count());

        $mediaService = app(MediaService::class);

        foreach (ArabicCategoryTreeSeeder::flattened() as $item) {
            $row = DB::table('categories')->where('slug', $item['slug'])->first();
            $this->assertNotNull($row, "Missing category row for slug {$item['slug']}");

            $decoded = json_decode((string) $row->name, true);
            $this->assertSame($item['en'], $decoded['en']);
            $this->assertSame($item['ar'], $decoded['ar']);

            $this->assertTrue(
                File::exists(public_path($item['image'])),
                "Missing category image file: {$item['image']}"
            );

            $resolvedUrl = $mediaService->getMediaImageUrl($item['image']);
            $this->assertStringContainsString($item['image'], $resolvedUrl);

            $dynamicUrl = $mediaService->dynamic_image($item['image'], 256);
            $this->assertStringEndsWith('.svg', $dynamicUrl);
        }
    }

    public function test_database_seeder_runs_complete_foundation_stack_cleanly(): void
    {
        (new DatabaseSeeder())->run();

        $this->assertSame(3, DB::table('stores')->count());
        $this->assertSame(3, DB::table('store_regions')->count());
        $this->assertSame(27 + count(SaudiGeographySeeder::cities()), DB::table('cities')->count());
        $this->assertSame(11, DB::table('zones')->count());
        $this->assertSame(6, DB::table('pickup_locations')->count());

        $egyptStore = DB::table('stores')->where('slug', 'muqtarin-egypt')->first();
        $saudiStore = DB::table('stores')->where('slug', 'muqtarin-saudi')->first();
        $digitalStore = DB::table('stores')->where('slug', 'muqtarin-digital')->first();

        $this->assertNotNull($egyptStore);
        $this->assertNotNull($saudiStore);
        $this->assertNotNull($digitalStore);

        $this->assertSame((int) $egyptStore->id, (int) DB::table('store_regions')->where('country_code', 'EG')->value('store_id'));
        $this->assertSame((int) $saudiStore->id, (int) DB::table('store_regions')->where('country_code', 'SA')->value('store_id'));
        $this->assertSame((int) $digitalStore->id, (int) DB::table('store_regions')->where('country_code', 'DIGITAL')->value('store_id'));

        $this->assertSame(94, DB::table('categories')->where('store_id', $egyptStore->id)->count());
        $this->assertSame(94, DB::table('categories')->where('store_id', $saudiStore->id)->count());
        $this->assertGreaterThanOrEqual(10, DB::table('categories')->where('store_id', $digitalStore->id)->count());
    }

    public function test_first_deploy_defaults_disable_demo_mode_and_bypass_external_license(): void
    {
        $this->assertSame('0', config('constants.DEMO'));
        $this->assertSame(1, config('constants.ALLOW_MODIFICATION'));
        $this->assertTrue((bool) config('constants.LICENSE_BYPASS'));

        $controller = new SettingController();
        $webReg = $controller->WebsystemRegister(new Request())->getData(true);
        $sysReg = $controller->systemRegister(new Request())->getData(true);

        $this->assertFalse($webReg['error']);
        $this->assertFalse($sysReg['error']);
    }

    public function test_phone_number_normalizer_auto_detects_international_prefixes_and_arabic_digits(): void
    {
        $egyptPlus = PhoneNumberNormalizer::parse('+20 101-234-5678', '966');
        $this->assertSame('20', $egyptPlus['dial_code']);
        $this->assertSame('eg', $egyptPlus['iso2']);
        $this->assertTrue($egyptPlus['detected_international']);
        $this->assertContains('01012345678', $egyptPlus['candidates']);
        $this->assertContains('1012345678', $egyptPlus['candidates']);
        $this->assertContains('+201012345678', $egyptPlus['candidates']);

        $saudiZeroZero = PhoneNumberNormalizer::parse('٠٠٩٦٦٥٠١٢٣٤٥٦٧', '20');
        $this->assertSame('966', $saudiZeroZero['dial_code']);
        $this->assertSame('sa', $saudiZeroZero['iso2']);
        $this->assertTrue($saudiZeroZero['detected_international']);
        $this->assertSame('501234567', $saudiZeroZero['national']);
        $this->assertContains('0501234567', $saudiZeroZero['candidates']);
        $this->assertContains('+966501234567', $saudiZeroZero['candidates']);

        $this->assertSame('966', PhoneNumberNormalizer::defaultDialCodeForRegion('SA'));
        $this->assertSame('20', PhoneNumberNormalizer::defaultDialCodeForRegion('EG'));
    }

    public function test_build_release_command_creates_clean_zip_excluding_env_vendor_and_tests(): void
    {
        $tempZip = sys_get_temp_dir() . '/muqtarin-test-release-' . uniqid('', true) . '.zip';

        try {
            $exitCode = Artisan::call('muqtarin:build-release', [
                '--output' => $tempZip,
            ]);

            $this->assertSame(0, $exitCode);
            $this->assertFileExists($tempZip);

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tempZip) === true);

            $manifestRaw = $zip->getFromName('muqtarin-release-manifest.json');
            $this->assertNotFalse($manifestRaw);
            $manifest = json_decode((string) $manifestRaw, true);
            $this->assertSame('MUQTARIN Store', $manifest['product']);
            $this->assertSame('full', $manifest['mode']);
            $this->assertGreaterThan(50, $manifest['file_count']);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $this->assertNotSame('.env', basename($name));
                $this->assertFalse(str_starts_with($name, 'vendor/'), "vendor/ leaked into release zip: {$name}");
                $this->assertFalse(str_starts_with($name, 'tests/'), "tests/ leaked into release zip: {$name}");
                $this->assertFalse(str_starts_with($name, 'storage/logs/'), "storage/logs/ leaked into release zip: {$name}");
            }

            $zip->close();
        } finally {
            if (is_file($tempZip)) {
                @unlink($tempZip);
            }
        }
    }

    public function test_default_store_bootstrap_seeder_prepares_store_languages_currencies_and_branding(): void
    {
        DB::table('stores')->truncate();
        session()->forget(['store_id', 'store_slug', 'store_details']);

        DB::table('languages')->insert([
            'language' => 'English',
            'code' => 'en',
            'is_rtl' => 0,
            'native_language' => '',
        ]);
        DB::table('currencies')->insert([
            'name' => 'USD',
            'code' => 'USD',
            'symbol' => '$',
            'exchange_rate' => 1,
            'is_default' => 1,
            'status' => 1,
        ]);
        DB::table('settings')->insert([
            [
                'variable' => 'system_settings',
                'value' => json_encode([
                    'app_name' => 'eShop Pro',
                    'support_email' => 'support@ezeemart.com',
                    'system_timezone' => 'Asia/Kolkata',
                    'tax_name' => 'GST',
                    'logo' => '/media/web-logo-1736311270_9133.svg',
                    'deep_link_scheme' => 'eshop',
                ]),
            ],
            [
                'variable' => 'web_settings',
                'value' => json_encode([
                    'site_title' => 'eZeemartsssssssssssss',
                    'address' => 'Time Square Empire, Bhuj, Kutch, Gujarat - 370001',
                ]),
            ],
            [
                'variable' => 'terms_and_conditions',
                'value' => json_encode([
                    'terms_and_conditions' => '<p>ezeemart.eshopweb.store reserved with eshop</p>',
                ]),
            ],
            [
                'variable' => 'firebase_settings',
                'value' => json_encode([
                    'storageBucket' => 'ezeemart-3e0b9.firebasestorage.app',
                ]),
            ],
        ]);

        // Before seeding, StoreService::getStoreSettings() must still return an empty array (never null)
        $this->assertSame([], app(StoreService::class)->getStoreSettings());

        $seeder = new DefaultStoreBootstrapSeeder();
        $seeder->run();
        $seeder->run(); // idempotent

        $this->assertSame(3, DB::table('stores')->count());
        $slugs = DB::table('stores')->orderBy('id')->pluck('slug')->all();
        $this->assertSame(['muqtarin-egypt', 'muqtarin-saudi', 'muqtarin-digital'], $slugs);

        $egyptStore = DB::table('stores')->where('slug', 'muqtarin-egypt')->first();
        $saudiStore = DB::table('stores')->where('slug', 'muqtarin-saudi')->first();
        $this->assertSame(1, (int) $egyptStore->is_default_store);
        $this->assertSame(1, (int) $egyptStore->status);

        // Link regions and verify RegionService switches session store_id + slug alongside currency
        (new \Database\Seeders\StoreRegionSeeder())->run();
        $regionService = app(\App\Services\RegionService::class);
        $saRegion = $regionService->setRegion('SA');
        $this->assertNotNull($saRegion);
        $this->assertSame((int) $saudiStore->id, (int) session('store_id'));
        $this->assertSame('muqtarin-saudi', session('store_slug'));
        $this->assertSame('SAR', session('currency'));

        $settings = app(StoreService::class)->getStoreSettings();
        $this->assertIsArray($settings);
        $this->assertSame('web_home_page_theme_muqtarin_editorial', $settings['web_home_page_theme']);
        $this->assertSame('category_card_style_1', $settings['category_card_style']);

        $this->assertSame(2, DB::table('languages')->count());
        $arabic = DB::table('languages')->where('code', 'ar')->first();
        $this->assertNotNull($arabic);
        $this->assertSame(1, (int) $arabic->is_rtl);

        $this->assertSame(3, DB::table('currencies')->count());
        $egp = DB::table('currencies')->where('code', 'EGP')->first();
        $this->assertNotNull($egp);
        $this->assertSame(1, (int) $egp->is_default);

        $sys = json_decode((string) DB::table('settings')->where('variable', 'system_settings')->value('value'), true);
        $this->assertSame('MUQTARIN Store', $sys['app_name']);
        $this->assertSame('support@muqtaren.com', $sys['support_email']);
        $this->assertSame('Africa/Cairo', $sys['system_timezone']);
        $this->assertSame('VAT', $sys['tax_name']);
        $this->assertSame('assets/brand/logo.svg', $sys['logo']);
        $this->assertSame('muqtarin', $sys['deep_link_scheme']);

        $web = json_decode((string) DB::table('settings')->where('variable', 'web_settings')->value('value'), true);
        $this->assertSame('MUQTARIN Store', $web['site_title']);
        $this->assertStringNotContainsString('Gujarat', $web['address']);

        $terms = json_decode((string) DB::table('settings')->where('variable', 'terms_and_conditions')->value('value'), true);
        $this->assertStringNotContainsString('eshop', strtolower((string) $terms['terms_and_conditions']));
        $this->assertStringContainsString('MUQTARIN', (string) $terms['terms_and_conditions']);

        $fb = json_decode((string) DB::table('settings')->where('variable', 'firebase_settings')->value('value'), true);
        $this->assertSame('', $fb['storageBucket']);

        // Renamed config/muqtarin.php works and config/eshop_pro.php is gone
        $this->assertIsArray(config('muqtarin.type'));
        $this->assertFileDoesNotExist(config_path('eshop_pro.php'));
    }
}
