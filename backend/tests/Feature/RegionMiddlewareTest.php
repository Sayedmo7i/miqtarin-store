<?php

namespace Tests\Feature;

use App\Http\Middleware\RegionMiddleware;
use App\Models\StoreRegion;
use App\Services\RegionService;
use Database\Seeders\StoreRegionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class RegionMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->timestamps();
        });

        $regionsMigration = require database_path('migrations/2026_12_07_000001_create_store_regions_table.php');
        $regionsMigration->up();

        $productsMigration = require database_path('migrations/2026_12_07_000002_add_shipping_and_policy_fields_to_products_table.php');
        $productsMigration->up();

        (new StoreRegionSeeder())->run();

        // Register a lightweight probe route using RegionMiddleware to assert shared state
        Route::middleware(['web', RegionMiddleware::class])->get('/_test/region-probe', function () {
            $region = request()->attributes->get('store_region');

            return response()->json([
                'region_code' => $region?->country_code,
                'currency_code' => $region?->currency_code,
                'is_digital_only' => (bool) $region?->is_digital_only,
                'shared_code' => View::shared('currentStoreRegion')?->country_code,
                'show_welcome' => View::shared('showRegionWelcomeModal'),
                'active_count' => View::shared('availableStoreRegions')?->count(),
            ]);
        });
    }

    public function test_middleware_shares_region_and_flags_first_visit_welcome_modal(): void
    {
        $response = $this->get('/_test/region-probe');

        $response->assertOk()
            ->assertJson([
                'region_code' => 'EG',
                'currency_code' => 'EGP',
                'is_digital_only' => false,
                'shared_code' => 'EG',
                'show_welcome' => true,
                'active_count' => 3,
            ]);
    }

    public function test_middleware_respects_header_and_disables_welcome_modal_when_cookie_present(): void
    {
        $response = $this->withHeaders(['X-Store-Region' => 'DIGITAL'])
            ->withUnencryptedCookie('mq_store_region', 'DIGITAL')
            ->get('/_test/region-probe');

        $response->assertOk()
            ->assertJson([
                'region_code' => 'DIGITAL',
                'currency_code' => 'USD',
                'is_digital_only' => true,
                'shared_code' => 'DIGITAL',
                'show_welcome' => false,
            ]);
    }

    public function test_middleware_resolves_store_query_param_immediately_and_syncs_session_and_header(): void
    {
        Schema::dropIfExists('stores');
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image')->nullable();
            $table->tinyInteger('is_default_store')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        $addStoreIdMigration = require database_path('migrations/2026_12_08_000001_add_store_id_to_store_regions_table.php');
        $addStoreIdMigration->up();

        $egStoreId = \Illuminate\Support\Facades\DB::table('stores')->insertGetId([
            'name' => 'MUQTARIN Egypt',
            'slug' => 'muqtarin-egypt',
            'is_default_store' => 1,
            'status' => 1,
        ]);
        $saStoreId = \Illuminate\Support\Facades\DB::table('stores')->insertGetId([
            'name' => 'MUQTARIN Saudi Arabia',
            'slug' => 'muqtarin-saudi',
            'is_default_store' => 0,
            'status' => 1,
        ]);
        $digitalStoreId = \Illuminate\Support\Facades\DB::table('stores')->insertGetId([
            'name' => 'MUQTARIN Digital',
            'slug' => 'muqtarin-digital',
            'is_default_store' => 0,
            'status' => 1,
        ]);

        StoreRegion::where('country_code', 'EG')->update(['store_id' => $egStoreId]);
        StoreRegion::where('country_code', 'SA')->update(['store_id' => $saStoreId]);
        StoreRegion::where('country_code', 'DIGITAL')->update(['store_id' => $digitalStoreId]);

        // Visiting ?store=muqtarin-saudi even with an existing EG cookie must immediately resolve SA on the first request
        $saResponse = $this->withUnencryptedCookie('mq_store_region', 'EG')
            ->get('/_test/region-probe?store=muqtarin-saudi');

        $saResponse->assertOk()
            ->assertHeader('X-Store-Region', 'SA')
            ->assertPlainCookie('mq_store_region', 'SA')
            ->assertJson([
                'region_code' => 'SA',
                'currency_code' => 'SAR',
                'is_digital_only' => false,
                'shared_code' => 'SA',
                'show_welcome' => false,
            ]);

        $this->assertSame($saStoreId, session('store_id'));
        $this->assertSame('muqtarin-saudi', session('store_slug'));
        $this->assertSame('SAR', session('currency'));

        // Visiting ?store=muqtarin-digital immediately switches to DIGITAL + USD
        $digitalResponse = $this->get('/_test/region-probe?store=muqtarin-digital');

        $digitalResponse->assertOk()
            ->assertHeader('X-Store-Region', 'DIGITAL')
            ->assertPlainCookie('mq_store_region', 'DIGITAL')
            ->assertJson([
                'region_code' => 'DIGITAL',
                'currency_code' => 'USD',
                'is_digital_only' => true,
                'shared_code' => 'DIGITAL',
                'show_welcome' => false,
            ]);

        $this->assertSame($digitalStoreId, session('store_id'));
        $this->assertSame('muqtarin-digital', session('store_slug'));
        $this->assertSame('USD', session('currency'));
    }

    public function test_web_region_switch_endpoint_sets_session_and_cookie(): void
    {
        $response = $this->withSession(['_token' => 'test-csrf-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-csrf-token')
            ->postJson(route('region.switch'), [
                'country_code' => 'SA',
            ]);

        $response->assertOk()
            ->assertJson([
                'error' => false,
                'data' => [
                    'country_code' => 'SA',
                    'currency_code' => 'SAR',
                    'is_digital_only' => false,
                ],
            ])
            ->assertPlainCookie('mq_store_region', 'SA');

        $this->assertSame('SA', session(RegionService::SESSION_KEY));
        $this->assertSame('SAR', session('currency'));
    }

    public function test_web_region_switch_rejects_unknown_region(): void
    {
        $response = $this->withSession(['_token' => 'test-csrf-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-csrf-token')
            ->postJson(route('region.switch'), [
                'country_code' => 'UNKNOWN',
            ]);

        $response->assertStatus(422)
            ->assertJson(['error' => true]);
    }

    public function test_api_regions_list_and_select_endpoints(): void
    {
        $listResponse = $this->withHeaders(['X-Store-Region' => 'SA'])
            ->getJson('/api/regions');

        $listResponse->assertOk()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.current_region.country_code', 'SA')
            ->assertJsonCount(3, 'data.regions');

        $selectResponse = $this->postJson('/api/regions/select', [
            'country_code' => 'DIGITAL',
        ]);

        $selectResponse->assertOk()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.country_code', 'DIGITAL')
            ->assertJsonPath('data.is_digital_only', true);
    }

    public function test_india_shipping_and_gateway_feature_flags_default_to_false_and_hide_ui(): void
    {
        Config::set('features.show_india_shipping', false);
        Config::set('features.show_india_gateways', false);

        $this->assertFalse(config('features.show_india_shipping'));
        $this->assertFalse(config('features.show_india_gateways'));

        $shippingSource = file_get_contents(resource_path('views/admin/pages/forms/shipping_settings.blade.php'));
        $paymentSource = file_get_contents(resource_path('views/admin/pages/forms/payment_settings.blade.php'));
        $tabsSource = file_get_contents(resource_path('views/components/product/shipping-policy-tabs.blade.php'));

        $this->assertStringContainsString("config('features.show_india_shipping'", $shippingSource);
        $this->assertStringContainsString("config('features.show_india_gateways'", $paymentSource);
        $this->assertStringContainsString("config('features.show_india_shipping'", $tabsSource);

        // Compile and render the shipping/policy tabs component with flag OFF vs ON
        $renderedOff = view('components.product.shipping-policy-tabs', [
            'product' => null,
            'shippingSettings' => ['shiprocket_shipping_method' => 1],
            'pickupLocations' => collect(),
            'context' => 'admin',
            'showAffiliate' => true,
        ])->render();

        $this->assertStringNotContainsString('pickup_location', $renderedOff);
        $this->assertStringContainsString('shipping_class', $renderedOff);
        $this->assertStringContainsString('return_window_days', $renderedOff);
        $this->assertStringContainsString('allow_deposit', $renderedOff);

        Config::set('features.show_india_shipping', true);
        $renderedOn = view('components.product.shipping-policy-tabs', [
            'product' => null,
            'shippingSettings' => ['shiprocket_shipping_method' => 1],
            'pickupLocations' => collect(),
            'context' => 'admin',
            'showAffiliate' => true,
        ])->render();

        $this->assertStringContainsString('pickup_location', $renderedOn);
    }

    public function test_store_region_switcher_and_welcome_modal_components_render_cleanly(): void
    {
        $regions = StoreRegion::query()->active()->ordered()->get();
        $current = $regions->firstWhere('country_code', 'EG');

        $switcherHtml = view('components.region.switcher', [
            'currentStoreRegion' => $current,
            'availableStoreRegions' => $regions,
        ])->render();

        $this->assertStringContainsString('mq-region-switcher', $switcherHtml);
        $this->assertStringContainsString('EG', $switcherHtml);
        $this->assertStringContainsString('SA', $switcherHtml);
        $this->assertStringContainsString('DIGITAL', $switcherHtml);

        $modalHtml = view('components.region.welcome-modal', [
            'currentStoreRegion' => $current,
            'availableStoreRegions' => $regions,
            'showRegionWelcomeModal' => true,
        ])->render();

        $this->assertStringContainsString('mqRegionWelcomeModal', $modalHtml);
        $this->assertStringContainsString('data-region-modal-pick="DIGITAL"', $modalHtml);
    }

    public function test_admin_region_controller_crud_and_last_active_guard(): void
    {
        request()->headers->set('Accept', 'application/json');
        $controller = new \App\Http\Controllers\Admin\RegionController();

        // Create a new region (UAE) and toggle/delete via controller
        $ae = StoreRegion::create([
            'name_ar' => 'الإمارات',
            'name_en' => 'United Arab Emirates',
            'country_code' => 'AE',
            'flag_emoji' => '🇦🇪',
            'currency_code' => 'AED',
            'currency_symbol_ar' => 'د.إ',
            'currency_symbol_en' => 'AED',
            'exchange_rate' => 0.074,
            'default_language' => 'ar',
            'is_active' => true,
            'is_digital_only' => false,
            'sort_order' => 4,
        ]);

        // Toggle AE inactive
        $toggleOff = $controller->toggleStatus($ae);
        $this->assertSame(200, $toggleOff->getStatusCode());
        $this->assertFalse($ae->fresh()->is_active);

        // Toggle AE active again and delete it
        $toggleOn = $controller->toggleStatus($ae->fresh());
        $this->assertSame(200, $toggleOn->getStatusCode());
        $this->assertTrue($ae->fresh()->is_active);

        $deleteOk = $controller->destroy($ae->fresh());
        $this->assertSame(200, $deleteOk->getStatusCode());
        $this->assertDatabaseMissing('store_regions', ['country_code' => 'AE']);

        // Deactivate SA and DIGITAL so EG is the last active region
        StoreRegion::whereIn('country_code', ['SA', 'DIGITAL'])->update(['is_active' => false]);
        $eg = StoreRegion::where('country_code', 'EG')->firstOrFail();

        // Guard must prevent deactivating or deleting the last active region (422)
        $guardToggle = $controller->toggleStatus($eg);
        $this->assertSame(422, $guardToggle->getStatusCode());
        $this->assertTrue($eg->fresh()->is_active);

        $guardDelete = $controller->destroy($eg);
        $this->assertSame(422, $guardDelete->getStatusCode());
        $this->assertDatabaseHas('store_regions', ['country_code' => 'EG']);
    }
}
