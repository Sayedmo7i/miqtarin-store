<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItems;
use App\Models\PaymentMethod;
use App\Models\PaymentWebhookEvent;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Cart\CartSplitterService;
use App\Services\Payment\ManualPaymentService;
use App\Services\Payment\TabbyPaymentService;
use App\Services\Payment\TamaraPaymentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentMethodsAndCartSplittingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureTestTablesExist();
        $this->seedPaymentSettings();
    }

    protected function ensureTestTablesExist(): void
    {
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('variable')->unique();
                $table->longText('value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('username')->nullable();
                $table->string('email')->nullable();
                $table->string('mobile')->nullable();
                $table->string('password')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('seller_id')->default(1);
                $table->unsignedBigInteger('store_id')->default(1);
                $table->string('name')->nullable();
                $table->boolean('cod_allowed')->default(true);
                $table->json('allowed_payment_methods')->nullable();
                $table->boolean('requires_deposit')->default(false);
                $table->string('deposit_type', 20)->default('fixed');
                $table->decimal('deposit_amount', 12, 2)->default(0);
                $table->text('deposit_note_ar')->nullable();
                $table->text('deposit_note_en')->nullable();
                $table->boolean('online_only')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->default(1);
                $table->unsignedBigInteger('store_id')->default(1);
                $table->string('mobile')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('total', 12, 2)->default(0);
                $table->decimal('delivery_charge', 12, 2)->default(0);
                $table->decimal('total_payable', 12, 2)->default(0);
                $table->decimal('final_total', 12, 2)->default(0);
                $table->string('payment_method')->nullable();
                $table->string('order_payment_currency_code', 10)->default('SAR');
                $table->unsignedBigInteger('manual_payment_method_id')->nullable();
                $table->string('payment_reference_number', 191)->nullable();
                $table->string('payment_receipt_path', 512)->nullable();
                $table->decimal('deposit_amount', 12, 2)->default(0);
                $table->boolean('deposit_paid')->default(false);
                $table->decimal('remaining_cod_amount', 12, 2)->default(0);
                $table->string('split_group_id', 64)->nullable();
                $table->boolean('is_split_order')->default(false);
                $table->string('split_reason', 255)->nullable();
                $table->string('gateway_session_id', 191)->nullable();
                $table->string('gateway_payment_id', 191)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('user_id')->default(1);
                $table->unsignedBigInteger('seller_id')->default(1);
                $table->unsignedBigInteger('product_variant_id')->default(1);
                $table->string('product_name')->nullable();
                $table->integer('quantity')->default(1);
                $table->decimal('price', 12, 2)->default(0);
                $table->decimal('discounted_price', 12, 2)->default(0);
                $table->string('active_status', 40)->default('awaiting');
                $table->text('status')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_type')->default('transaction');
                $table->unsignedBigInteger('user_id')->default(1);
                $table->string('order_id')->nullable();
                $table->unsignedBigInteger('order_item_id')->nullable();
                $table->string('type')->nullable();
                $table->string('txn_id')->nullable();
                $table->string('payu_txn_id')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('status')->nullable();
                $table->string('currency_code', 10)->default('SAR');
                $table->string('payer_email')->nullable();
                $table->text('message')->nullable();
                $table->string('transaction_date')->nullable();
                $table->boolean('is_refund')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('languages')) {
            Schema::create('languages', function (Blueprint $table) {
                $table->id();
                $table->string('language')->nullable();
                $table->string('code', 10)->default('en');
                $table->boolean('is_rtl')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payment_methods')) {
            (require database_path('migrations/2026_12_07_000001_create_payment_methods_table.php'))->up();
        }
        if (!Schema::hasTable('payment_webhook_events')) {
            (require database_path('migrations/2026_12_07_000003_add_payment_tracking_to_orders_and_webhooks_table.php'))->up();
        }
    }

    protected function seedPaymentSettings(): void
    {
        $paymentSettings = [
            'cod_method' => '1',
            'stripe_method' => '1',
            'paypal_method' => '1',
            'tabby_method' => '1',
            'tabby_mode' => 'sandbox',
            'tabby_merchant_code' => 'MO7I_SA',
            'tabby_public_key' => 'pk_test_tabby',
            'tabby_secret_key' => 'sk_test_tabby',
            'tabby_webhook_secret' => 'whsec_tabby_secret',
            'tabby_currency' => 'SAR',
            'tamara_method' => '1',
            'tamara_mode' => 'sandbox',
            'tamara_merchant_code' => 'MO7I_TAMARA',
            'tamara_public_key' => 'pk_test_tamara',
            'tamara_secret_key' => 'sk_test_tamara',
            'tamara_notification_token' => 'notif_tamara_secret',
            'tamara_currency' => 'SAR',
        ];

        Setting::updateOrCreate(
            ['variable' => 'payment_method'],
            ['value' => json_encode($paymentSettings)]
        );
    }

    protected function createSampleOrder(array $overrides = []): Order
    {
        $userId = DB::table('users')->insertGetId([
            'username' => 'Ahmed Ali',
            'email' => 'ahmed@example.com',
            'mobile' => '0500000001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order = Order::create(array_merge([
            'user_id' => $userId,
            'store_id' => 1,
            'mobile' => '0500000001',
            'email' => 'ahmed@example.com',
            'address' => 'Riyadh King Fahd Rd',
            'total' => 400.00,
            'delivery_charge' => 0.00,
            'total_payable' => 400.00,
            'final_total' => 400.00,
            'payment_method' => 'tabby',
            'order_payment_currency_code' => 'SAR',
        ], $overrides));

        DB::table('order_items')->insert([
            'order_id' => $order->id,
            'user_id' => $userId,
            'seller_id' => 1,
            'product_variant_id' => 101,
            'product_name' => 'MUQTARIN Watch',
            'quantity' => 1,
            'price' => 400.00,
            'discounted_price' => 400.00,
            'active_status' => 'awaiting',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $order;
    }

    public function test_tabby_initiate_verify_and_refund_flow(): void
    {
        $order = $this->createSampleOrder(['payment_method' => 'tabby']);

        Http::fake([
            'https://api.tabby.ai/api/v2/checkout' => Http::response([
                'id' => 'sess_tabby_123',
                'status' => 'created',
                'payment' => ['id' => 'pay_tabby_123'],
                'configuration' => [
                    'available_products' => [
                        'installments' => [
                            ['web_url' => 'https://checkout.tabby.ai/session/123'],
                        ],
                    ],
                ],
            ], 200),
            'https://api.tabby.ai/api/v2/payments/pay_tabby_123' => Http::response([
                'id' => 'pay_tabby_123',
                'status' => 'AUTHORIZED',
                'amount' => '400.00',
                'order' => ['reference_id' => (string) $order->id],
            ], 200),
            'https://api.tabby.ai/api/v2/payments/pay_tabby_123/refunds' => Http::response([
                'id' => 'ref_tabby_1',
                'status' => 'refunded',
            ], 200),
        ]);

        /** @var TabbyPaymentService $service */
        $service = app(TabbyPaymentService::class);

        $this->assertSame(100.0, $service->calculateInstallment(400.0));

        $session = $service->initiate($order);
        $this->assertSame('sess_tabby_123', $session->sessionId);
        $this->assertSame('pay_tabby_123', $session->paymentId);
        $this->assertSame('https://checkout.tabby.ai/session/123', $session->checkoutUrl);

        $order->refresh();
        $this->assertSame('pay_tabby_123', $order->gateway_payment_id);

        $this->assertTrue($service->verify('pay_tabby_123'));
        $this->assertSame('received', OrderItems::where('order_id', $order->id)->value('active_status'));
        $this->assertSame(1, Transaction::where('txn_id', 'pay_tabby_123')->count());

        // Idempotent second verify does not duplicate transactions
        $this->assertTrue($service->verify('pay_tabby_123'));
        $this->assertSame(1, Transaction::where('txn_id', 'pay_tabby_123')->count());

        $this->assertTrue($service->refund('pay_tabby_123', 100.0));
    }

    public function test_tamara_initiate_verify_and_refund_flow(): void
    {
        $order = $this->createSampleOrder(['payment_method' => 'tamara']);

        Http::fake([
            'https://api-sandbox.tamara.co/checkout' => Http::response([
                'order_id' => 'tam_ord_999',
                'checkout_id' => 'tam_chk_999',
                'checkout_url' => 'https://checkout-sandbox.tamara.co/chk_999',
                'status' => 'new',
            ], 200),
            'https://api-sandbox.tamara.co/orders/tam_ord_999' => Http::response([
                'order_id' => 'tam_ord_999',
                'order_reference_id' => (string) $order->id,
                'status' => 'approved',
                'total_amount' => ['amount' => 400.0, 'currency' => 'SAR'],
            ], 200),
            'https://api-sandbox.tamara.co/orders/tam_ord_999/authorise' => Http::response([
                'order_id' => 'tam_ord_999',
                'status' => 'authorised',
            ], 200),
            'https://api-sandbox.tamara.co/payments/simplified-refund/tam_ord_999' => Http::response([
                'refund_id' => 'tam_ref_1',
            ], 200),
        ]);

        /** @var TamaraPaymentService $service */
        $service = app(TamaraPaymentService::class);

        $session = $service->initiate($order);
        $this->assertSame('tam_chk_999', $session->sessionId);
        $this->assertSame('tam_ord_999', $session->tamaraOrderId);
        $this->assertSame('https://checkout-sandbox.tamara.co/chk_999', $session->checkoutUrl);

        $this->assertTrue($service->verify('tam_ord_999'));
        $this->assertSame('received', OrderItems::where('order_id', $order->id)->value('active_status'));
        $this->assertSame(1, Transaction::where('txn_id', 'tam_ord_999')->count());
        $this->assertTrue($service->refund('tam_ord_999', 150.0));
    }

    public function test_tabby_and_tamara_webhooks_fail_closed_and_deduplicate_replays(): void
    {
        $tabbyOrder = $this->createSampleOrder(['payment_method' => 'tabby']);
        $tamaraOrder = $this->createSampleOrder(['payment_method' => 'tamara']);

        // 1. Tabby bad signature -> 401 fail closed
        $tabbyPayload = json_encode([
            'event_id' => 'evt_tabby_1',
            'id' => 'pay_tabby_wh_1',
            'status' => 'CAPTURED',
            'amount' => '400.00',
            'order' => ['reference_id' => (string) $tabbyOrder->id],
        ]);

        $this->call(
            'POST',
            '/payment/tabby/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TABBY_SIGNATURE' => 'invalid_sig'],
            $tabbyPayload
        )->assertStatus(401)->assertJson(['error' => true]);

        $this->assertSame(0, PaymentWebhookEvent::count());

        // 2. Tabby valid HMAC signature -> 200 & processes once; replay -> duplicate=true
        $tabbySig = hash_hmac('sha256', $tabbyPayload, 'whsec_tabby_secret');
        $this->call(
            'POST',
            '/payment/tabby/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TABBY_SIGNATURE' => 'sha256=' . $tabbySig],
            $tabbyPayload
        )->assertStatus(200)->assertJson(['error' => false, 'duplicate' => false]);

        $this->assertSame(1, PaymentWebhookEvent::where('gateway', 'tabby')->count());
        $this->assertSame(1, Transaction::where('txn_id', 'pay_tabby_wh_1')->count());

        $this->call(
            'POST',
            '/payment/tabby/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TABBY_SIGNATURE' => $tabbySig],
            $tabbyPayload
        )->assertStatus(200)->assertJson(['error' => false, 'duplicate' => true]);

        $this->assertSame(1, Transaction::where('txn_id', 'pay_tabby_wh_1')->count());

        // 3. Tamara missing/invalid token -> 401 fail closed
        $tamaraPayload = json_encode([
            'event_id' => 'evt_tamara_1',
            'order_id' => 'tam_wh_1',
            'order_reference_id' => (string) $tamaraOrder->id,
            'event_type' => 'order_approved',
            'total_amount' => ['amount' => 400.0, 'currency' => 'SAR'],
        ]);

        $this->call(
            'POST',
            '/payment/tamara/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $tamaraPayload
        )->assertStatus(401)->assertJson(['error' => true]);

        // 4. Tamara valid HS256 JWT bearer token -> 200 & idempotent replay
        $b64Url = fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $header = $b64Url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $claims = $b64Url(json_encode(['iss' => 'tamara']));
        $jwtSig = $b64Url(hash_hmac('sha256', "$header.$claims", 'notif_tamara_secret', true));
        $jwt = "$header.$claims.$jwtSig";

        $this->call(
            'POST',
            '/payment/tamara/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $jwt],
            $tamaraPayload
        )->assertStatus(200)->assertJson(['error' => false, 'duplicate' => false]);

        $this->assertSame(1, Transaction::where('txn_id', 'tam_wh_1')->count());

        $this->call(
            'POST',
            '/payment/tamara/webhook',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $jwt],
            $tamaraPayload
        )->assertStatus(200)->assertJson(['error' => false, 'duplicate' => true]);

        $this->assertSame(1, Transaction::where('txn_id', 'tam_wh_1')->count());
    }

    public function test_manual_payment_methods_validation_storage_and_api_listing(): void
    {
        Storage::fake('public');

        $m2 = PaymentMethod::create([
            'name_ar' => 'انستاباي',
            'name_en' => 'InstaPay',
            'description_ar' => 'تحويل فوري عبر انستاباي',
            'description_en' => 'Instant transfer via InstaPay',
            'type' => 'manual',
            'is_active' => true,
            'instructions_ar' => 'حول على account@instapay',
            'instructions_en' => 'Send to account@instapay',
            'requires_reference_number' => true,
            'requires_receipt_upload' => true,
            'sort_order' => 2,
        ]);

        $m1 = PaymentMethod::create([
            'name_ar' => 'فودافون كاش',
            'name_en' => 'Vodafone Cash',
            'type' => 'manual',
            'is_active' => true,
            'instructions_ar' => '01000000000',
            'instructions_en' => '01000000000',
            'requires_reference_number' => false,
            'requires_receipt_upload' => false,
            'sort_order' => 1,
        ]);

        PaymentMethod::create([
            'name_ar' => 'وسيلة معطلة',
            'name_en' => 'Inactive Method',
            'type' => 'manual',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        /** @var ManualPaymentService $manualService */
        $manualService = app(ManualPaymentService::class);
        $activeAr = $manualService->activeMethods('ar');
        $this->assertCount(2, $activeAr);
        $this->assertSame('فودافون كاش', $activeAr[0]['name']);
        $this->assertSame('انستاباي', $activeAr[1]['name']);
        $this->assertSame($m2->id, $manualService->parseMethodId('manual_' . $m2->id));

        // Unauthenticated requests must be rejected
        $this->getJson('/api/get_manual_payment_methods')
            ->assertStatus(401);

        // Authenticated API endpoint returns only active ordered manual payment methods
        $apiUser = User::create([
            'username' => 'API Tester',
            'email' => 'api@example.com',
            'mobile' => '0500000099',
        ]);
        \Laravel\Sanctum\Sanctum::actingAs($apiUser);

        $this->withHeader('Authorization', 'Bearer test-sanctum-token')
            ->getJson('/api/get_manual_payment_methods')
            ->assertStatus(200)
            ->assertJson(['error' => false])
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Vodafone Cash')
            ->assertJsonPath('data.1.name', 'InstaPay');

        // Validation rejects missing reference / receipt when required
        try {
            $manualService->validateSubmission($m2, '', null);
            $this->fail('Expected ValidationException for missing reference & receipt');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('payment_reference_number', $errors);
            $this->assertArrayHasKey('payment_receipt', $errors);
        }

        // Validation rejects disallowed file extension
        $badFile = UploadedFile::fake()->create('virus.exe', 10);
        try {
            $manualService->validateSubmission($m2, 'REF-900', $badFile);
            $this->fail('Expected ValidationException for invalid file type');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_receipt', $e->errors());
        }

        // Valid upload attaches receipt + reference to order
        $order = $this->createSampleOrder(['payment_method' => 'manual_' . $m2->id]);
        $receipt = UploadedFile::fake()->image('receipt.jpg', 300, 300);

        $manualService->attachToOrder($order, $m2, 'REF-12345', $receipt);
        $order->refresh();

        $this->assertSame($m2->id, (int) $order->manual_payment_method_id);
        $this->assertSame('REF-12345', $order->payment_reference_number);
        $this->assertNotEmpty($order->payment_receipt_path);
        Storage::disk('public')->assertExists($order->payment_receipt_path);
    }

    public function test_product_payment_policy_intersection_deposit_calculation_and_smart_cart_splitting(): void
    {
        /** @var CartSplitterService $splitter */
        $splitter = app(CartSplitterService::class);
        $storeMethods = ['cod', 'tabby', 'tamara', 'stripe', 'direct_bank_transfer'];

        // 1. Policy resolution & deposit math
        $onlineProduct = Product::create([
            'name' => 'Custom Laptop',
            'online_only' => true,
            'cod_allowed' => true,
            'allowed_payment_methods' => ['cod', 'tabby', 'stripe'],
        ]);

        $depositProduct = Product::create([
            'name' => 'Custom Sofa',
            'online_only' => false,
            'cod_allowed' => true,
            'requires_deposit' => true,
            'deposit_type' => 'percentage',
            'deposit_amount' => 25,
            'deposit_note_en' => '25% deposit required before COD shipping',
            'deposit_note_ar' => 'مطلوب عربون 25% قبل الشحن',
            'allowed_payment_methods' => ['cod', 'tabby', 'tamara'],
        ]);

        $codOnlyProduct = Product::create([
            'name' => 'Local Grocery Bundle',
            'online_only' => false,
            'cod_allowed' => true,
            'allowed_payment_methods' => ['cod'],
        ]);

        $this->assertSame(['tabby', 'stripe'], $splitter->resolveProductAllowedMethods($onlineProduct, $storeMethods));
        $this->assertSame(150.0, $splitter->calculateItemDeposit($depositProduct, 600.0, 1));

        // 2. Compatible intersection stays single order with deposit computation
        $singleAnalysis = $splitter->analyzeCart([
            ['product' => $depositProduct, 'product_variant_id' => 11, 'quantity' => 1, 'unit_price' => 800, 'line_total' => 800],
        ], $storeMethods, 'en');

        $this->assertFalse($singleAnalysis['requires_split']);
        $this->assertTrue($singleAnalysis['requires_deposit']);
        $this->assertSame(200.0, $singleAnalysis['total_deposit_amount']);

        $codDepositMeta = $splitter->validateMethodForGroup($singleAnalysis['groups'][0], 'cod', 'tabby');
        $this->assertTrue($codDepositMeta['requires_online_deposit']);
        $this->assertSame(200.0, $codDepositMeta['deposit_amount']);
        $this->assertSame(600.0, $codDepositMeta['remaining_cod_amount']);
        $this->assertSame('tabby', $codDepositMeta['charge_gateway']);

        // 3. Conflicting policies trigger automatic cart splitting with bilingual notice
        $conflictAnalysis = $splitter->analyzeCart([
            ['product' => $onlineProduct, 'product_variant_id' => 21, 'quantity' => 1, 'unit_price' => 1000, 'line_total' => 1000],
            ['product' => $codOnlyProduct, 'product_variant_id' => 22, 'quantity' => 1, 'unit_price' => 200, 'line_total' => 200],
        ], $storeMethods, 'ar');

        $this->assertTrue($conflictAnalysis['requires_split']);
        $this->assertSame(2, $conflictAnalysis['split_count']);
        $this->assertSame('conflicting_payment_policies', $conflictAnalysis['split_reason']);
        $this->assertStringContainsString('تم تقسيم سلتك', (string) $conflictAnalysis['split_notice']);

        // 4. Online-only + Deposit product triggers policy split so COD deposit stays available
        $mixedDepositAnalysis = $splitter->analyzeCart([
            ['product' => $onlineProduct, 'product_variant_id' => 31, 'quantity' => 1, 'unit_price' => 500, 'line_total' => 500],
            ['product' => $depositProduct, 'product_variant_id' => 32, 'quantity' => 1, 'unit_price' => 400, 'line_total' => 400],
        ], $storeMethods, 'en');

        $this->assertTrue($mixedDepositAnalysis['requires_split']);
        $this->assertSame('mixed_online_and_deposit_policies', $mixedDepositAnalysis['split_reason']);

        // 5. Atomic splitAndPlaceOrders creates linked split orders under one split_group_id
        $placed = $splitter->splitAndPlaceOrders(
            $conflictAnalysis['groups'],
            [
                1 => ['payment_method' => 'tabby'],
                2 => ['payment_method' => 'cod'],
            ],
            function (array $group, array $meta, string $splitGroupId) {
                return Order::create([
                    'user_id' => 1,
                    'store_id' => 1,
                    'total' => $group['subtotal'],
                    'total_payable' => $group['subtotal'],
                    'final_total' => $group['subtotal'],
                    'payment_method' => $meta['payment_method'],
                    'split_group_id' => $splitGroupId,
                    'is_split_order' => $meta['is_split_order'],
                    'split_reason' => $meta['split_reason'],
                ]);
            },
            $conflictAnalysis['split_reason']
        );

        $this->assertStringStartsWith('SPL-', $placed['split_group_id']);
        $this->assertSame(2, Order::where('split_group_id', $placed['split_group_id'])->count());

        // 6. Atomic rollback: failure on second shipment leaves zero persisted orders for that split group
        $beforeCount = Order::count();
        try {
            $splitter->splitAndPlaceOrders(
                $conflictAnalysis['groups'],
                [
                    1 => ['payment_method' => 'tabby'],
                    2 => ['payment_method' => 'cod'],
                ],
                function (array $group, array $meta, string $splitGroupId) {
                    if ($group['group_index'] === 2) {
                        throw new \RuntimeException('Simulated failure on shipment #2');
                    }
                    return Order::create([
                        'user_id' => 1,
                        'store_id' => 1,
                        'total' => $group['subtotal'],
                        'total_payable' => $group['subtotal'],
                        'final_total' => $group['subtotal'],
                        'payment_method' => $meta['payment_method'],
                        'split_group_id' => $splitGroupId,
                    ]);
                }
            );
            $this->fail('Expected RuntimeException on split failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated failure on shipment #2', $e->getMessage());
        }

        $this->assertSame($beforeCount, Order::count());
    }
}
