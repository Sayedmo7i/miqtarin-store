<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\BostaShipment;
use App\Models\FlextockOrder;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\Product;
use App\Models\Product_variants;
use App\Models\Role;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use App\Services\Fulfillment\FlextockService;
use App\Services\MailService;
use App\Services\Shipping\BostaShippingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FlextockFulfillmentTest extends TestCase
{
    protected FlextockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Route::has('admin.fulfillment.flextock.index')) {
            Route::middleware(['web'])->group(base_path('routes/admin_routes.php'));
            app('router')->getRoutes()->refreshNameLookups();
            app('router')->getRoutes()->refreshActionLookups();
        }

        $this->buildSqliteSchema();

        Config::set('services.bosta', [
            'enabled' => true,
            'api_key' => 'bosta_test_key_for_flextock',
            'account_id' => 'bosta_acc_01',
            'environment' => 'staging',
            'base_url' => 'https://stg-app.bosta.co/api/v2',
            'staging_url' => 'https://stg-app.bosta.co/api/v2',
            'production_url' => 'https://app.bosta.co/api/v2',
            'webhook_secret' => 'bosta_secret',
            'country_id' => '60e4482c7cb7d4bc4849c4d5',
            'default_pickup_city' => 'Cairo',
            'cities_cache_ttl' => 86400,
            'timeout' => 5,
            'retry_times' => 2,
            'retry_sleep_ms' => 10,
        ]);

        Config::set('services.flextock', [
            'enabled' => true,
            'api_key' => 'flextock_test_api_key',
            'username' => 'merchant_test',
            'password' => 'secret_pass',
            'environment' => 'sandbox',
            'base_url' => 'https://sandbox.flextock.com/api/v1',
            'sandbox_url' => 'https://sandbox.flextock.com/api/v1',
            'production_url' => 'https://api.flextock.com/api/v1',
            'webhook_secret' => 'flextock_webhook_secret_key',
            'default_warehouse' => 'Cairo-FC-01',
            'low_stock_threshold' => 5,
            'auto_create_bosta_waybill' => true,
            'timeout' => 5,
            'retry_times' => 2,
            'retry_sleep_ms' => 10,
        ]);

        Cache::flush();
        $this->service = app(FlextockService::class);
    }

    protected function buildSqliteSchema(): void
    {
        Schema::dropIfExists('flextock_orders');
        Schema::dropIfExists('bosta_shipments');
        Schema::dropIfExists('order_trackings');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('user_fcm');
        Schema::dropIfExists('seller_data');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('settings');

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('variable')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->tinyInteger('is_default_store')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable();
            $table->unsignedBigInteger('role_id')->default(2);
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->string('country_code')->nullable()->default('+20');
            $table->string('password')->nullable();
            $table->tinyInteger('active')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('seller_data', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('user_fcm', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('fcm_id');
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable();
            $table->string('mobile')->nullable();
            $table->string('address')->nullable();
            $table->string('landmark')->nullable();
            $table->string('city')->nullable();
            $table->string('area')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('type')->default('simple_product');
            $table->integer('stock_type')->default(1);
            $table->string('sku')->nullable();
            $table->integer('stock')->default(0);
            $table->tinyInteger('cod_allowed')->default(1);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->decimal('price', 12, 2)->default(100);
            $table->decimal('special_price', 12, 2)->default(0);
            $table->string('sku')->nullable();
            $table->integer('stock')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('address_id')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('payment_method')->default('COD');
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('final_total', 12, 2)->default(0);
            $table->decimal('total_payable', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('seller_id')->nullable();
            $table->unsignedBigInteger('product_variant_id')->nullable();
            $table->string('product_name')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->string('active_status')->default('received');
            $table->text('status')->nullable();
            $table->timestamps();
        });

        Schema::create('order_trackings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->string('courier_agency')->nullable();
            $table->string('tracking_id')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        (require base_path('database/migrations/2026_12_07_000001_create_bosta_shipments_table.php'))->up();
        (require base_path('database/migrations/2026_12_07_000002_create_flextock_orders_table.php'))->up();
        (require base_path('database/migrations/2026_12_07_000003_add_flextock_columns_to_products_table.php'))->up();
    }

    protected function seedFulfillmentFixture(bool $fulfilledByFlextock = true): array
    {
        $admin = User::create([
            'username' => 'Main Admin',
            'role_id' => 1,
            'email' => 'admin@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $sellerUser = User::create([
            'username' => 'Cairo Merchant',
            'role_id' => 4,
            'email' => 'seller@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $seller = Seller::create([
            'user_id' => $sellerUser->id,
            'status' => 1,
        ]);

        $customer = User::create([
            'username' => 'Nour ElDin',
            'role_id' => 2,
            'email' => 'customer@example.com',
            'mobile' => '01000000002',
            'password' => bcrypt('secret123'),
        ]);

        $address = new Address();
        $address->user_id = $customer->id;
        $address->name = 'Nour ElDin';
        $address->mobile = '01000000002';
        $address->address = '24 Nasr City Street';
        $address->city = 'Cairo';
        $address->area = 'Nasr City';
        $address->save();

        $product = Product::create([
            'seller_id' => $seller->id,
            'name' => json_encode(['en' => 'Smart Kettle', 'ar' => 'غلاية ذكية']),
            'slug' => 'smart-kettle',
            'stock_type' => 1,
            'sku' => 'SKU-KETTLE-01',
            'stock' => 25,
            'fulfilled_by_flextock' => $fulfilledByFlextock,
            'status' => 1,
        ]);

        $variant = Product_variants::create([
            'product_id' => $product->id,
            'price' => 850,
            'sku' => 'SKU-KETTLE-01',
            'stock' => 25,
            'status' => 1,
        ]);

        $order = new Order();
        $order->user_id = $customer->id;
        $order->address_id = $address->id;
        $order->mobile = '01000000002';
        $order->email = 'customer@example.com';
        $order->payment_method = 'COD';
        $order->total = 850;
        $order->final_total = 900;
        $order->total_payable = 900;
        $order->save();

        $item = new OrderItems();
        $item->order_id = $order->id;
        $item->user_id = $customer->id;
        $item->seller_id = $seller->id;
        $item->product_variant_id = $variant->id;
        $item->product_name = 'Smart Kettle';
        $item->quantity = 1;
        $item->price = 850;
        $item->save();

        return compact('admin', 'sellerUser', 'seller', 'customer', 'product', 'variant', 'order', 'item');
    }

    public function test_sync_inventory_updates_warehouse_stock_and_timestamp(): void
    {
        $fixture = $this->seedFulfillmentFixture();
        /** @var Product $product */
        $product = $fixture['product'];

        Http::fake([
            'https://sandbox.flextock.com/api/v1/inventory/sync' => Http::response([
                'success' => true,
                'data' => ['sku' => 'SKU-KETTLE-01', 'quantity' => 25],
            ], 200),
        ]);

        $this->service->syncInventory($product);
        $product->refresh();

        $this->assertSame(25, $product->flextock_warehouse_stock);
        $this->assertNotNull($product->flextock_last_synced_at);

        Http::assertSent(fn ($request) => $request->hasHeader('X-API-KEY', 'flextock_test_api_key')
            && $request['warehouse'] === 'Cairo-FC-01'
            && $request['items'][0]['sku'] === 'SKU-KETTLE-01');
    }

    public function test_create_fulfillment_order_is_idempotent_and_checks_auto_fulfill_rules(): void
    {
        $fixture = $this->seedFulfillmentFixture(true);
        /** @var Order $order */
        $order = $fixture['order'];

        $this->assertTrue($this->service->shouldAutoFulfillOrder($order));

        Http::fake([
            'https://sandbox.flextock.com/api/v1/orders' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 'FLX-ORD-1001',
                    'status' => 'processing',
                    'warehouse' => 'Cairo-FC-01',
                ],
            ], 201),
        ]);

        $first = $this->service->createFulfillmentOrder($order);
        $second = $this->service->createFulfillmentOrder($order);

        $this->assertSame($first->id, $second->id);
        $this->assertSame('FLX-ORD-1001', $first->flextock_order_id);
        $this->assertSame(FlextockOrder::STATUS_PROCESSING, $first->status);
        Http::assertSentCount(1);
    }

    public function test_shipped_webhook_auto_creates_bosta_waybill_and_packed_sets_timestamps(): void
    {
        $fixture = $this->seedFulfillmentFixture(true);
        /** @var Order $order */
        $order = $fixture['order'];

        FlextockOrder::create([
            'order_id' => $order->id,
            'flextock_order_id' => 'FLX-AUTO-200',
            'status' => FlextockOrder::STATUS_PROCESSING,
            'warehouse_location' => 'Cairo-FC-01',
            'events' => [],
        ]);

        Http::fake([
            'https://stg-app.bosta.co/api/v2/deliveries*' => Http::response([
                'success' => true,
                'data' => [
                    '_id' => 'bosta_from_flextock_1',
                    'trackingNumber' => 'TRK-FLX-AUTO-1',
                    'state' => ['value' => 'Pending'],
                ],
            ], 200),
        ]);

        $packedPayload = [
            'event_id' => 'flx_evt_packed_1',
            'flextock_order_id' => 'FLX-AUTO-200',
            'status' => 'packed',
            'warehouse_location' => 'Cairo-FC-01',
        ];
        $packedResult = $this->service->handleWebhook($packedPayload);
        $this->assertTrue($packedResult['processed']);
        $this->assertSame(FlextockOrder::STATUS_PACKED, $packedResult['status']);
        $this->assertNotNull(FlextockOrder::where('flextock_order_id', 'FLX-AUTO-200')->value('packed_at'));

        $shippedPayload = [
            'event_id' => 'flx_evt_shipped_1',
            'flextock_order_id' => 'FLX-AUTO-200',
            'event' => 'order.shipped',
            'status' => 'shipped',
        ];
        $rawShipped = json_encode($shippedPayload);
        $sig = hash_hmac('sha256', $rawShipped, 'flextock_webhook_secret_key');

        // Reject invalid signature
        $this->postJson('/fulfillment/flextock/webhook', $shippedPayload)->assertStatus(401);

        // Valid signature triggers Flextock -> Bosta auto waybill creation
        $this->call(
            'POST',
            '/fulfillment/flextock/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_FLEXTOCK_SIGNATURE' => $sig,
            ],
            $rawShipped
        )->assertStatus(200)
            ->assertJsonPath('data.status', FlextockOrder::STATUS_SHIPPED)
            ->assertJsonPath('data.bosta_tracking_number', 'TRK-FLX-AUTO-1');

        $flextockRecord = FlextockOrder::where('flextock_order_id', 'FLX-AUTO-200')->first();
        $this->assertNotNull($flextockRecord->shipped_at);
        $this->assertSame('TRK-FLX-AUTO-1', $flextockRecord->tracking_number);
        $this->assertDatabaseHas('bosta_shipments', [
            'order_id' => $order->id,
            'tracking_number' => 'TRK-FLX-AUTO-1',
        ]);
    }

    public function test_depleted_stock_webhook_alerts_seller_and_admin(): void
    {
        $fixture = $this->seedFulfillmentFixture(true);
        /** @var Product $product */
        $product = $fixture['product'];
        $sellerUser = $fixture['sellerUser'];
        $admin = $fixture['admin'];

        \DB::table('user_fcm')->insert([
            ['user_id' => $sellerUser->id, 'fcm_id' => 'seller_fcm_1'],
            ['user_id' => $admin->id, 'fcm_id' => 'admin_fcm_1'],
        ]);

        $mailMock = $this->mock(MailService::class);
        $mailMock->shouldReceive('isEmailConfigured')->andReturn(true);
        $mailMock->shouldReceive('sendCustomMail')->twice()->andReturn(['error' => false, 'message' => 'Email Sent']);

        $fcmMock = $this->mock(FirebaseNotificationService::class);
        $fcmMock->shouldReceive('sendNotification')
            ->once()
            ->withArgs(function ($arg1, $chunks, $data) use ($product) {
                return ($data['type'] ?? '') === 'inventory_alert'
                    && ($data['product_id'] ?? '') === (string) $product->id
                    && count($chunks[0] ?? []) === 2;
            });

        $service = new FlextockService(
            app(\App\Services\SettingService::class),
            app(BostaShippingService::class),
            $mailMock,
            $fcmMock,
        );

        $result = $service->handleWebhook([
            'event' => 'inventory.depleted',
            'sku' => 'SKU-KETTLE-01',
            'available_quantity' => 0,
        ]);

        $this->assertTrue($result['processed']);
        $this->assertTrue($result['alert_sent']);
        $this->assertSame(0, $product->fresh()->flextock_warehouse_stock);
    }

    public function test_admin_can_pull_inventory_sync_all_and_save_flextock_settings(): void
    {
        $adminRole = new Role();
        $adminRole->id = 1;
        $adminRole->name = 'super_admin';
        $adminRole->save();

        Store::create([
            'name' => 'MUQTARIN Main Store',
            'slug' => 'muqtarin-main',
            'is_default_store' => 1,
            'status' => 1,
        ]);

        $fixture = $this->seedFulfillmentFixture(true);
        $admin = $fixture['admin'];
        $product = $fixture['product'];

        Http::fake([
            'https://sandbox.flextock.com/api/v1/inventory' => Http::response([
                'data' => [
                    'items' => [
                        [
                            'sku' => 'SKU-KETTLE-01',
                            'product_id' => $product->id,
                            'warehouse' => 'Cairo-FC-01',
                            'available_quantity' => 18,
                        ],
                    ],
                ],
            ], 200),
            'https://sandbox.flextock.com/api/v1/inventory/sync' => Http::response([
                'data' => ['quantity' => 25],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson('/admin/fulfillment/flextock/pull-inventory')
            ->assertStatus(200)
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.0.quantity', 18);

        $this->assertSame(18, $product->fresh()->flextock_warehouse_stock);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson('/admin/fulfillment/flextock/sync-all')
            ->assertStatus(200)
            ->assertJsonPath('synced', 1);

        $this->assertSame(25, $product->fresh()->flextock_warehouse_stock);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson('/admin/settings/shipping_settings/flextock', [
                'enabled' => true,
                'api_key' => 'flextock_test_api_key',
                'username' => 'merchant_test',
                'environment' => 'sandbox',
                'webhook_secret' => 'flextock_webhook_secret_key',
                'default_warehouse' => 'Cairo-FC-02',
                'low_stock_threshold' => 7,
                'auto_create_bosta_waybill' => true,
                'enabled_sellers' => '1, 2',
            ])
            ->assertStatus(200)
            ->assertJsonPath('error', false);

        $saved = Setting::where('variable', 'flextock_settings')->first();
        $this->assertNotNull($saved);
        $decoded = json_decode($saved->value, true);
        $this->assertSame('Cairo-FC-02', $decoded['default_warehouse']);
        $this->assertSame([1, 2], $decoded['enabled_sellers']);
    }
}
