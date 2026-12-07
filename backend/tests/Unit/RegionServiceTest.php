<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductRegionSetting;
use App\Models\StoreRegion;
use App\Models\User;
use App\Services\RegionService;
use Database\Seeders\StoreRegionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegionServiceTest extends TestCase
{
    private RegionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootstrapRegionSchema();
        (new StoreRegionSeeder())->run();

        $this->service = new RegionService();
    }

    private function bootstrapRegionSchema(): void
    {
        Schema::dropIfExists('product_region_settings');
        Schema::dropIfExists('store_regions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('type')->default('simple_product');
            $table->boolean('is_returnable')->default(false);
            $table->boolean('is_cancelable')->default(false);
            $table->boolean('cod_allowed')->default(false);
            $table->timestamps();
        });

        $regionsMigration = require database_path('migrations/2026_12_07_000001_create_store_regions_table.php');
        $regionsMigration->up();

        $productsMigration = require database_path('migrations/2026_12_07_000002_add_shipping_and_policy_fields_to_products_table.php');
        $productsMigration->up();
    }

    private function makeRequestWithSession(
        array $cookies = [],
        array $headers = [],
        array $sessionData = [],
        ?User $user = null
    ): Request {
        $request = Request::create('/', 'GET', [], $cookies);

        foreach ($headers as $key => $value) {
            $request->headers->set($key, $value);
        }

        $session = new Store('test_session', new ArraySessionHandler(120));
        $session->start();
        foreach ($sessionData as $key => $value) {
            $session->put($key, $value);
        }
        $request->setLaravelSession($session);

        if ($user !== null) {
            $request->setUserResolver(fn () => $user);
        }

        return $request;
    }

    public function test_seeder_creates_egypt_saudi_and_digital_regions(): void
    {
        $regions = $this->service->getActiveRegions();

        $this->assertCount(3, $regions);
        $this->assertSame(['EG', 'SA', 'DIGITAL'], $regions->pluck('country_code')->all());

        $digital = $regions->firstWhere('country_code', 'DIGITAL');
        $this->assertNotNull($digital);
        $this->assertTrue((bool) $digital->is_digital_only);
        $this->assertSame('USD', $digital->currency_code);
    }

    public function test_detection_priority_header_beats_cookie_session_user_and_geoip(): void
    {
        $user = new User();
        $user->username = 'tester';
        $user->preferred_region_code = 'EG';
        $user->save();

        $request = $this->makeRequestWithSession(
            cookies: ['mq_store_region' => 'SA'],
            headers: [
                'X-Store-Region' => 'DIGITAL',
                'CF-IPCountry' => 'EG',
            ],
            sessionData: [RegionService::SESSION_KEY => 'SA'],
            user: $user
        );

        $detected = $this->service->detectRegion($request);

        $this->assertSame('DIGITAL', $detected->country_code);
        $this->assertTrue($this->service->isCurrentRegionDigitalOnly());
    }

    public function test_detection_uses_cookie_then_session_then_user_db_then_geoip_then_default(): void
    {
        // Cookie wins over session
        $reqCookie = $this->makeRequestWithSession(
            cookies: ['mq_store_region' => 'SA'],
            sessionData: [RegionService::SESSION_KEY => 'DIGITAL']
        );
        $this->assertSame('SA', $this->service->detectRegion($reqCookie)->country_code);

        // Session wins over user DB
        $user = new User();
        $user->username = 'buyer';
        $user->preferred_region_code = 'EG';
        $user->save();

        $reqSession = $this->makeRequestWithSession(
            sessionData: [RegionService::SESSION_KEY => 'SA'],
            user: $user
        );
        $this->assertSame('SA', $this->service->detectRegion($reqSession)->country_code);

        // User DB wins over IP geo header
        $user->preferred_region_code = 'DIGITAL';
        $user->save();
        $reqUser = $this->makeRequestWithSession(
            headers: ['CF-IPCountry' => 'SA'],
            user: $user
        );
        $this->assertSame('DIGITAL', $this->service->detectRegion($reqUser)->country_code);

        // GeoIP CDN header wins over default
        $reqGeoHeader = $this->makeRequestWithSession(
            headers: ['CF-IPCountry' => 'SA']
        );
        $this->assertSame('SA', $this->service->detectRegion($reqGeoHeader)->country_code);

        // Custom GeoIP resolver fallback
        $this->service->setGeoIpResolver(fn (string $ip): string => 'SA');
        $reqGeoResolver = $this->makeRequestWithSession();
        $this->assertSame('SA', $this->service->detectRegion($reqGeoResolver)->country_code);
        $this->service->setGeoIpResolver(null);

        // Default fallback (EG) when nothing matches
        $reqDefault = $this->makeRequestWithSession(
            headers: ['CF-IPCountry' => 'ZZ']
        );
        $this->assertSame('EG', $this->service->detectRegion($reqDefault)->country_code);
    }

    public function test_set_region_persists_to_session_cookie_and_user_record(): void
    {
        $user = new User();
        $user->username = 'switcher';
        $user->save();

        $request = $this->makeRequestWithSession(user: $user);
        $region = $this->service->setRegion('SA', $request, true);

        $this->assertNotNull($region);
        $this->assertSame('SA', $region->country_code);
        $this->assertSame('SA', $request->session()->get(RegionService::SESSION_KEY));
        $this->assertTrue($request->session()->get(RegionService::SESSION_EXPLICIT_KEY));
        $this->assertSame('SAR', $request->session()->get('currency'));
        $this->assertSame('SA', $user->fresh()->preferred_region_code);
        $this->assertTrue($this->service->hasExplicitSelection($request));
    }

    public function test_set_region_rejects_inactive_or_unknown_region(): void
    {
        StoreRegion::where('country_code', 'SA')->update(['is_active' => false]);

        $this->assertNull($this->service->setRegion('SA'));
        $this->assertNull($this->service->setRegion('INVALID_CODE'));
    }

    public function test_format_price_for_region_converts_and_respects_overrides(): void
    {
        $sa = StoreRegion::where('country_code', 'SA')->firstOrFail();

        // Standard conversion using seeded SA exchange_rate (0.08)
        $convertedAr = $this->service->formatPriceForRegion(1000.0, $sa, null, 'ar');
        $this->assertSame(80.0, $convertedAr['amount']);
        $this->assertSame('SAR', $convertedAr['currency_code']);
        $this->assertSame('80.00 ر.س', $convertedAr['formatted']);

        $convertedEn = $this->service->formatPriceForRegion(1000.0, $sa, null, 'en');
        $this->assertSame('SAR 80.00', $convertedEn['formatted']);

        // Per-region product price override takes precedence over exchange_rate
        $product = Product::create(['name' => 'Premium Headphone']);
        ProductRegionSetting::create([
            'product_id' => $product->id,
            'store_region_id' => $sa->id,
            'is_visible' => true,
            'price_override' => 149.00,
            'special_price_override' => 129.50,
        ]);

        $overridden = $this->service->formatPriceForRegion(1000.0, $sa, $product->id, 'en');
        $this->assertSame(129.5, $overridden['amount']);
        $this->assertSame('SAR 129.50', $overridden['formatted']);
    }

    public function test_product_visibility_scope_and_service_check(): void
    {
        $eg = StoreRegion::where('country_code', 'EG')->firstOrFail();
        $sa = StoreRegion::where('country_code', 'SA')->firstOrFail();

        $visibleEverywhere = Product::create(['name' => 'Global Product']);
        $hiddenInSaudi = Product::create(['name' => 'Egypt Only Product']);

        ProductRegionSetting::create([
            'product_id' => $hiddenInSaudi->id,
            'store_region_id' => $sa->id,
            'is_visible' => false,
        ]);

        $this->assertTrue($this->service->isProductVisibleInRegion($visibleEverywhere->id, $sa));
        $this->assertFalse($this->service->isProductVisibleInRegion($hiddenInSaudi->id, $sa));
        $this->assertTrue($this->service->isProductVisibleInRegion($hiddenInSaudi->id, $eg));

        $saProducts = Product::query()->visibleInRegion($sa)->pluck('id')->all();
        $this->assertContains($visibleEverywhere->id, $saProducts);
        $this->assertNotContains($hiddenInSaudi->id, $saProducts);
    }

    public function test_product_shipping_and_policy_columns_exist_after_migration(): void
    {
        foreach ([
            'shipping_class',
            'return_window_days',
            'return_conditions',
            'cancellation_policy',
            'allow_deposit',
            'deposit_percentage',
        ] as $column) {
            $this->assertTrue(
                Schema::hasColumn('products', $column),
                "Expected products table to have column '{$column}'"
            );
        }
    }
}
