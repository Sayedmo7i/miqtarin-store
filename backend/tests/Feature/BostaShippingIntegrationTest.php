<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\BostaShipment;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\OrderTracking;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use App\Services\MailService;
use App\Services\Shipping\BostaShippingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BostaShippingIntegrationTest extends TestCase
{
    protected BostaShippingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Route::has('admin.shipping.bosta.index')) {
            Route::middleware(['web'])->group(base_path('routes/admin_routes.php'));
            app('router')->getRoutes()->refreshNameLookups();
            app('router')->getRoutes()->refreshActionLookups();
        }

        $this->buildSqliteSchema();

        Config::set('services.bosta', [
            'enabled' => true,
            'api_key' => 'bosta_test_api_key_12345',
            'account_id' => 'bosta_acc_01',
            'environment' => 'staging',
            'base_url' => 'https://stg-app.bosta.co/api/v2',
            'staging_url' => 'https://stg-app.bosta.co/api/v2',
            'production_url' => 'https://app.bosta.co/api/v2',
            'webhook_secret' => 'bosta_webhook_secret_key',
            'country_id' => '60e4482c7cb7d4bc4849c4d5',
            'default_pickup_city' => 'Cairo',
            'cities_cache_ttl' => 86400,
            'timeout' => 5,
            'retry_times' => 3,
            'retry_sleep_ms' => 10,
        ]);

        Cache::flush();
        $this->service = app(BostaShippingService::class);
    }

    protected function buildSqliteSchema(): void
    {
        Schema::dropIfExists('bosta_shipments');
        Schema::dropIfExists('flextock_orders');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('order_trackings');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('user_fcm');
        Schema::dropIfExists('personal_access_tokens');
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
            $table->decimal('balance', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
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
            $table->string('country')->nullable();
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
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('final_total', 12, 2)->default(0);
            $table->decimal('total_payable', 12, 2)->default(0);
            $table->tinyInteger('is_cod_collected')->default(0);
            $table->text('notes')->nullable();
            $table->string('active_status')->nullable();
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

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_type')->nullable();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->string('type')->nullable();
            $table->string('txn_id')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->nullable();
            $table->text('message')->nullable();
            $table->string('transaction_date')->nullable();
            $table->timestamps();
        });

        (require base_path('database/migrations/2026_12_07_000001_create_bosta_shipments_table.php'))->up();
    }

    protected function createSampleOrder(array $orderOverrides = []): array
    {
        $role = new Role();
        $role->id = 2;
        $role->name = 'customer';
        $role->save();

        $user = User::create([
            'username' => 'Ahmed Hassan',
            'role_id' => 2,
            'email' => 'customer@example.com',
            'mobile' => '01000000001',
            'password' => bcrypt('secret123'),
        ]);

        $address = new Address();
        $address->user_id = $user->id;
        $address->name = 'Ahmed Hassan';
        $address->mobile = '01000000001';
        $address->address = '15 Tahrir Square, Downtown';
        $address->city = 'Cairo';
        $address->area = 'Downtown';
        $address->landmark = 'Near Metro';
        $address->save();

        $order = new Order();
        $order->user_id = $user->id;
        $order->address_id = $address->id;
        $order->mobile = '01000000001';
        $order->email = 'customer@example.com';
        $order->payment_method = $orderOverrides['payment_method'] ?? 'COD';
        $order->total = $orderOverrides['total'] ?? 450.00;
        $order->delivery_charge = 50.00;
        $order->final_total = $orderOverrides['final_total'] ?? 500.00;
        $order->total_payable = $orderOverrides['total_payable'] ?? 500.00;
        $order->is_cod_collected = 0;
        $order->notes = 'Call before delivery';
        $order->save();

        $item = new OrderItems();
        $item->order_id = $order->id;
        $item->user_id = $user->id;
        $item->seller_id = 1;
        $item->product_variant_id = 10;
        $item->product_name = 'Egyptian Cotton Shirt';
        $item->quantity = 2;
        $item->price = 225.00;
        $item->active_status = 'received';
        $item->status = json_encode([['received', date('d-m-Y h:i:sa')]]);
        $item->save();

        return [$user, $order, $item];
    }

    public function test_get_cities_caches_daily_and_supports_force_refresh(): void
    {
        Http::fake([
            'https://stg-app.bosta.co/api/v2/cities*' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        'list' => [
                            ['_id' => 'c1', 'name' => 'Cairo', 'nameAr' => 'القاهرة', 'code' => 'EG-C'],
                            ['_id' => 'c2', 'name' => 'Giza', 'nameAr' => 'الجيزة', 'code' => 'EG-GZ'],
                        ],
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'data' => [
                        'list' => [
                            ['_id' => 'c1', 'name' => 'Cairo', 'nameAr' => 'القاهرة', 'code' => 'EG-C'],
                            ['_id' => 'c3', 'name' => 'Alexandria', 'nameAr' => 'الإسكندرية', 'code' => 'EG-ALX'],
                        ],
                    ],
                ], 200),
        ]);

        $first = $this->service->getCities();
        $second = $this->service->getCities();

        $this->assertCount(2, $first);
        $this->assertSame('Cairo', $first[0]['name']);
        $this->assertSame($first, $second);
        Http::assertSentCount(1);

        $refreshed = $this->service->getCities(true);
        $this->assertCount(2, $refreshed);
        $this->assertSame('Alexandria', $refreshed[1]['name']);
        Http::assertSentCount(2);
    }

    public function test_calculate_price_returns_vat_inclusive_egp_rate(): void
    {
        Http::fake([
            'https://stg-app.bosta.co/api/v2/pricing/shipment/calculator*' => Http::response([
                'success' => true,
                'data' => [
                    'priceBeforeVat' => 52.63,
                    'priceAfterVat' => 60.00,
                ],
            ], 200),
        ]);

        $price = $this->service->calculatePrice([
            'pickup_city' => 'Cairo',
            'dropoff_city' => 'Alexandria',
            'cod_amount' => 500,
            'weight' => 1.5,
        ]);

        $this->assertSame(60.0, $price);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'dropOffCity=Alexandria')
            && $request->hasHeader('Authorization', 'bosta_test_api_key_12345'));
    }

    public function test_create_shipment_retries_transient_server_error_and_is_idempotent(): void
    {
        [, $order] = $this->createSampleOrder();

        Http::fake([
            'https://stg-app.bosta.co/api/v2/deliveries*' => Http::sequence()
                ->push(['message' => 'Temporary upstream timeout'], 500)
                ->push([
                    'success' => true,
                    'data' => [
                        '_id' => 'bosta_del_999',
                        'trackingNumber' => 'TRK-EGY-9001',
                        'state' => ['code' => 10, 'value' => 'Pickup requested'],
                        'currentLocation' => ['city' => ['name' => 'Cairo']],
                        'promisedDate' => '2026-12-10T12:00:00Z',
                    ],
                ], 200),
        ]);

        $shipment = $this->service->createShipment($order);
        $duplicate = $this->service->createShipment($order);

        $this->assertSame($shipment->id, $duplicate->id);
        $this->assertSame('TRK-EGY-9001', $shipment->tracking_number);
        $this->assertSame('bosta_del_999', $shipment->bosta_shipment_id);
        $this->assertSame(500.0, $shipment->cod_amount);
        $this->assertSame('Cairo', $shipment->current_city);
        $this->assertSame('2026-12-10', $shipment->estimated_delivery_date?->format('Y-m-d'));

        // Only 2 HTTP calls total (1st failed 500, 2nd succeeded 200; duplicate call returned local record)
        Http::assertSentCount(2);

        $tracking = OrderTracking::where('order_id', $order->id)->first();
        $this->assertNotNull($tracking);
        $this->assertSame('Bosta', $tracking->courier_agency);
        $this->assertSame('TRK-EGY-9001', $tracking->tracking_id);
    }

    public function test_print_waybill_handles_json_url_and_binary_pdf(): void
    {
        Storage::fake('public');
        [, $order] = $this->createSampleOrder();

        $shipment = BostaShipment::create([
            'order_id' => $order->id,
            'bosta_shipment_id' => 'bosta_awb_1',
            'tracking_number' => 'TRK-AWB-100',
            'status' => BostaShipment::STATUS_PENDING,
        ]);

        Http::fake([
            'https://stg-app.bosta.co/api/v2/deliveries/awb/bosta_awb_1' => Http::sequence()
                ->push(['data' => ['url' => 'https://cdn.bosta.co/awb/TRK-AWB-100.pdf']], 200)
                ->push('%PDF-1.4 mock waybill bytes', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $urlFromJson = $this->service->printWaybill('TRK-AWB-100');
        $this->assertSame('https://cdn.bosta.co/awb/TRK-AWB-100.pdf', $urlFromJson);
        $this->assertSame($urlFromJson, $shipment->fresh()->waybill_url);

        $urlFromBinary = $this->service->printWaybill('TRK-AWB-100');
        $this->assertStringContainsString('waybills/bosta_TRK-AWB-100.pdf', $urlFromBinary);
        Storage::disk('public')->assertExists('waybills/bosta_TRK-AWB-100.pdf');
    }

    public function test_webhook_signature_verification_and_idempotent_cod_collection(): void
    {
        [$user, $order, $item] = $this->createSampleOrder([
            'payment_method' => 'COD',
            'total_payable' => 625.50,
        ]);

        BostaShipment::create([
            'order_id' => $order->id,
            'bosta_shipment_id' => 'bosta_wh_1',
            'tracking_number' => 'TRK-WH-555',
            'status' => BostaShipment::STATUS_IN_TRANSIT,
            'current_city' => 'Cairo',
            'cod_amount' => 625.50,
            'webhook_events' => [],
        ]);

        $payload = [
            'eventId' => 'evt_bosta_delivered_1',
            'trackingNumber' => 'TRK-WH-555',
            'state' => ['code' => 45, 'value' => 'Delivered'],
            'currentLocation' => ['city' => ['name' => 'Giza']],
            'codCollected' => true,
            'timeStamp' => '2026-12-07T15:00:00Z',
        ];
        $raw = json_encode($payload);

        // Missing or wrong signature fails closed with 401
        $this->postJson(route('shipping.bosta.webhook'), $payload)
            ->assertStatus(401);

        $this->withHeaders(['X-Bosta-Signature' => 'invalid_sig'])
            ->postJson(route('shipping.bosta.webhook'), $payload)
            ->assertStatus(401);

        // Valid HMAC-SHA256 signature succeeds
        $sig = hash_hmac('sha256', $raw, 'bosta_webhook_secret_key');
        $this->call(
            'POST',
            '/shipping/bosta/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_BOSTA_SIGNATURE' => $sig,
            ],
            $raw
        )->assertStatus(200)
            ->assertJsonPath('data.status', BostaShipment::STATUS_DELIVERED)
            ->assertJsonPath('data.duplicate', false)
            ->assertJsonPath('data.cod_collected', true);

        // Replaying same eventId is idempotent and does not duplicate transaction
        $this->call(
            'POST',
            '/shipping/bosta/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_BOSTA_SIGNATURE' => $sig,
            ],
            $raw
        )->assertStatus(200)
            ->assertJsonPath('data.duplicate', true);

        $shipment = BostaShipment::where('tracking_number', 'TRK-WH-555')->first();
        $this->assertSame(BostaShipment::STATUS_DELIVERED, $shipment->status);
        $this->assertSame('Giza', $shipment->current_city);
        $this->assertNotNull($shipment->cod_collected_at);
        $this->assertSame(1, (int) $order->fresh()->is_cod_collected);
        $this->assertSame('delivered', $item->fresh()->active_status);
        $this->assertSame(1, Transaction::where('order_id', $order->id)->where('type', 'bosta_cod')->count());
        $this->assertSame(625.50, (float) Transaction::where('order_id', $order->id)->value('amount'));
    }

    public function test_cancel_shipment_updates_status_and_triggers_customer_fcm_notification(): void
    {
        [$user, $order] = $this->createSampleOrder();

        \DB::table('user_fcm')->insert([
            'user_id' => $user->id,
            'fcm_id' => 'fcm_token_customer_1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fcmMock = $this->mock(FirebaseNotificationService::class);
        $fcmMock->shouldReceive('sendNotification')
            ->once()
            ->withArgs(function ($arg1, $tokens, $payload) use ($order) {
                return ($payload['order_id'] ?? '') === (string) $order->id
                    && str_contains((string) ($payload['title'] ?? ''), 'Cancelled');
            });

        $mailMock = $this->mock(MailService::class);
        $mailMock->shouldReceive('isEmailConfigured')->andReturn(false);

        $service = new BostaShippingService(
            app(\App\Services\SettingService::class),
            $mailMock,
            $fcmMock,
        );

        BostaShipment::create([
            'order_id' => $order->id,
            'bosta_shipment_id' => 'bosta_cancel_1',
            'tracking_number' => 'TRK-CANCEL-1',
            'status' => BostaShipment::STATUS_PENDING,
        ]);

        Http::fake([
            'https://stg-app.bosta.co/api/v2/deliveries/business/bosta_cancel_1/terminate' => Http::response(['success' => true], 200),
        ]);

        $this->assertTrue($service->cancelShipment('TRK-CANCEL-1'));
        $this->assertSame(
            BostaShipment::STATUS_CANCELLED,
            BostaShipment::where('tracking_number', 'TRK-CANCEL-1')->value('status')
        );
    }

    public function test_public_tracking_page_and_authenticated_mobile_api_enforce_ownership(): void
    {
        [$owner, $order] = $this->createSampleOrder();
        $otherUser = User::create([
            'username' => 'Other Customer',
            'role_id' => 2,
            'email' => 'other@example.com',
            'password' => bcrypt('secret123'),
        ]);

        BostaShipment::create([
            'order_id' => $order->id,
            'bosta_shipment_id' => 'bosta_api_1',
            'tracking_number' => 'TRK-API-777',
            'status' => BostaShipment::STATUS_PICKED_UP,
            'current_city' => 'Cairo',
            'cod_amount' => 500.00,
            'webhook_events' => [[
                'event_key' => 'e1',
                'status' => BostaShipment::STATUS_PICKED_UP,
                'raw_state' => 'Picked Up',
                'city' => 'Cairo',
                'timestamp' => '2026-12-07T10:00:00Z',
            ]],
        ]);

        // Public Blade tracking page renders
        $this->get('/shipping/bosta/track/TRK-API-777')
            ->assertStatus(200)
            ->assertSee('TRK-API-777')
            ->assertSee('Cairo');

        // Public JSON tracking format
        $this->getJson('/shipping/bosta/track/TRK-API-777?format=json')
            ->assertStatus(200)
            ->assertJsonPath('data.tracking_number', 'TRK-API-777')
            ->assertJsonPath('data.status', 'picked_up');

        // Unauthenticated API call rejected
        $this->getJson('/api/bosta/track_order?order_id=' . $order->id)
            ->assertStatus(401);

        // Wrong owner gets 403
        $otherToken = $otherUser->createToken('test')->plainTextToken;
        $this->withToken($otherToken)
            ->getJson('/api/bosta/track_order?order_id=' . $order->id)
            ->assertStatus(403);

        // Actual owner gets 200 payload matching Flutter ApiService contract
        $this->app['auth']->forgetGuards();
        $ownerToken = $owner->createToken('test')->plainTextToken;
        $this->withToken($ownerToken)
            ->getJson('/api/bosta/track_order?order_id=' . $order->id)
            ->assertStatus(200)
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.tracking_number', 'TRK-API-777')
            ->assertJsonPath('data.status', 'picked_up')
            ->assertJsonPath('data.cod_amount', 500);
    }

    public function test_admin_can_bulk_create_shipments_and_save_bosta_settings(): void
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

        $admin = User::create([
            'username' => 'Store Admin',
            'role_id' => 1,
            'email' => 'admin@example.com',
            'mobile' => '01000000099',
            'password' => bcrypt('secret123'),
        ]);

        [, $order1] = $this->createSampleOrder();

        $order2 = new Order();
        $order2->user_id = $order1->user_id;
        $order2->address_id = $order1->address_id;
        $order2->mobile = '01000000001';
        $order2->payment_method = 'PREPAID';
        $order2->total_payable = 0;
        $order2->final_total = 350;
        $order2->save();

        Http::fake([
            'https://stg-app.bosta.co/api/v2/deliveries*' => Http::sequence()
                ->push([
                    'data' => [
                        '_id' => 'bulk_1',
                        'trackingNumber' => 'TRK-BULK-1',
                        'state' => ['value' => 'Pending'],
                    ],
                ], 200)
                ->push([
                    'data' => [
                        '_id' => 'bulk_2',
                        'trackingNumber' => 'TRK-BULK-2',
                        'state' => ['value' => 'Pending'],
                    ],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson('/shipping/bosta/bulk-create', [
                'order_ids' => [$order1->id, $order2->id],
            ])
            ->assertStatus(200)
            ->assertJsonPath('error', false)
            ->assertJsonCount(2, 'created');

        $this->assertDatabaseHas('bosta_shipments', ['order_id' => $order1->id, 'tracking_number' => 'TRK-BULK-1']);
        $this->assertDatabaseHas('bosta_shipments', ['order_id' => $order2->id, 'tracking_number' => 'TRK-BULK-2']);

        // Save Bosta settings as super_admin
        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson('/admin/settings/shipping_settings/bosta', [
                'enabled' => true,
                'api_key' => 'bosta_test_api_key_12345',
                'account_id' => 'bosta_acc_updated',
                'environment' => 'staging',
                'webhook_secret' => 'bosta_webhook_secret_key',
                'default_pickup_city' => 'Cairo',
                'country_id' => '60e4482c7cb7d4bc4849c4d5',
            ])
            ->assertStatus(200)
            ->assertJsonPath('error', false);

        $saved = Setting::where('variable', 'bosta_settings')->first();
        $this->assertNotNull($saved);
        $decoded = json_decode($saved->value, true);
        $this->assertSame('bosta_acc_updated', $decoded['account_id']);
    }
}
