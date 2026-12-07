<?php

namespace App\Services\Fulfillment;

use App\Models\FlextockOrder;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\Product;
use App\Models\Product_variants;
use App\Models\Seller;
use App\Models\User;
use App\Models\UserFcm;
use App\Services\FirebaseNotificationService;
use App\Services\Fulfillment\DTOs\FulfillmentStatus;
use App\Services\MailService;
use App\Services\SettingService;
use App\Services\Shipping\BostaShippingService;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class FlextockService
{
    public function __construct(
        protected ?SettingService $settingService = null,
        protected ?BostaShippingService $bostaService = null,
        protected ?MailService $mailService = null,
        protected ?FirebaseNotificationService $fcmService = null,
    ) {
        $this->settingService ??= app(SettingService::class);
        $this->bostaService ??= app(BostaShippingService::class);
        $this->mailService ??= app(MailService::class);
        $this->fcmService ??= app(FirebaseNotificationService::class);
    }

    /**
     * Resolve effective Flextock configuration (DB settings take precedence over config/env).
     */
    public function getConfig(): array
    {
        $base = config('services.flextock', []);
        $dbSettings = [];

        try {
            $raw = $this->settingService->getSettings('flextock_settings', true);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $dbSettings = $decoded;
                }
            } elseif (is_array($raw)) {
                $dbSettings = $raw;
            }
        } catch (Throwable) {
            // Ignore when settings table is unavailable
        }

        $environment = $dbSettings['environment'] ?? ($base['environment'] ?? 'sandbox');
        $baseUrl = $dbSettings['base_url']
            ?? $base['base_url']
            ?? ($environment === 'production'
                ? ($base['production_url'] ?? 'https://api.flextock.com/api/v1')
                : ($base['sandbox_url'] ?? 'https://sandbox.flextock.com/api/v1'));

        $enabledSellers = $dbSettings['enabled_sellers'] ?? [];
        if (is_string($enabledSellers)) {
            $enabledSellers = array_values(array_filter(array_map('intval', explode(',', $enabledSellers))));
        }

        return [
            'enabled' => isset($dbSettings['enabled']) ? (bool) $dbSettings['enabled'] : (bool) ($base['enabled'] ?? false),
            'api_key' => (string) ($dbSettings['api_key'] ?? ($base['api_key'] ?? '')),
            'username' => (string) ($dbSettings['username'] ?? ($base['username'] ?? '')),
            'password' => (string) ($dbSettings['password'] ?? ($base['password'] ?? '')),
            'environment' => $environment,
            'base_url' => rtrim((string) $baseUrl, '/'),
            'webhook_secret' => (string) ($dbSettings['webhook_secret'] ?? ($base['webhook_secret'] ?? '')),
            'default_warehouse' => (string) ($dbSettings['default_warehouse'] ?? ($base['default_warehouse'] ?? 'Cairo-FC-01')),
            'low_stock_threshold' => (int) ($dbSettings['low_stock_threshold'] ?? ($base['low_stock_threshold'] ?? 5)),
            'auto_create_bosta_waybill' => isset($dbSettings['auto_create_bosta_waybill'])
                ? (bool) $dbSettings['auto_create_bosta_waybill']
                : (bool) ($base['auto_create_bosta_waybill'] ?? true),
            'enabled_sellers' => is_array($enabledSellers) ? array_map('intval', $enabledSellers) : [],
            'timeout' => (int) ($base['timeout'] ?? 15),
            'retry_times' => max(1, (int) ($base['retry_times'] ?? 3)),
            'retry_sleep_ms' => max(10, (int) ($base['retry_sleep_ms'] ?? 200)),
        ];
    }

    public function isConfigured(): bool
    {
        $cfg = $this->getConfig();
        return $cfg['api_key'] !== '';
    }

    /**
     * Push product & variant inventory levels to Flextock warehouse.
     */
    public function syncInventory(Product $product): void
    {
        $variants = Schema::hasTable('product_variants')
            ? Product_variants::where('product_id', $product->id)->get()
            : collect();

        $items = [];
        $totalStock = 0;

        if ($variants->isNotEmpty() && (int) $product->stock_type === 2) {
            foreach ($variants as $variant) {
                $qty = (int) ($variant->stock ?? 0);
                $totalStock += $qty;
                $items[] = [
                    'sku' => $variant->sku ?: ('PRD-' . $product->id . '-VAR-' . $variant->id),
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => $qty,
                    'name' => $this->decodeProductName($product->name),
                ];
            }
        } else {
            $qty = (int) ($product->stock ?? ($variants->first()?->stock ?? 0));
            $totalStock = $qty;
            $items[] = [
                'sku' => $product->sku ?: ($variants->first()?->sku ?: ('PRD-' . $product->id)),
                'product_id' => $product->id,
                'variant_id' => $variants->first()?->id,
                'quantity' => $qty,
                'name' => $this->decodeProductName($product->name),
            ];
        }

        $cfg = $this->getConfig();
        $response = $this->request('post', '/inventory/sync', [
            'warehouse' => $cfg['default_warehouse'],
            'items' => $items,
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Flextock inventory sync failed with HTTP ' . $response->status());
        }

        $remoteQty = $response->json('data.quantity')
            ?? $response->json('quantity')
            ?? $totalStock;

        $product->update([
            'flextock_warehouse_stock' => (int) $remoteQty,
            'flextock_last_synced_at' => now(),
        ]);

        if ((int) $remoteQty <= 0) {
            $this->alertStockDepleted($product, (int) $remoteQty);
        }
    }

    /**
     * Create a Flextock fulfillment order (idempotent per order).
     */
    public function createFulfillmentOrder(Order $order): FlextockOrder
    {
        $existing = FlextockOrder::where('order_id', $order->id)
            ->whereNotIn('status', [FlextockOrder::STATUS_CANCELLED])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $order->loadMissing(['user', 'address', 'items.productVariant.product']);
        $cfg = $this->getConfig();

        $lineItems = [];
        foreach ($order->items as $item) {
            $variant = $item->productVariant;
            $product = $variant?->product;
            $lineItems[] = [
                'sku' => $variant?->sku ?: ($product?->sku ?: ('VAR-' . $item->product_variant_id)),
                'name' => $product ? $this->decodeProductName($product->name) : ('Item #' . $item->id),
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->price,
            ];
        }

        $payload = [
            'external_order_id' => (string) $order->id,
            'reference' => 'MUQ-' . $order->id,
            'warehouse' => $cfg['default_warehouse'],
            'payment_method' => strtoupper((string) $order->payment_method) === 'COD' ? 'COD' : 'PREPAID',
            'cod_amount' => strtoupper((string) $order->payment_method) === 'COD'
                ? (float) ($order->total_payable > 0 ? $order->total_payable : ($order->final_total ?? 0))
                : 0.0,
            'customer' => [
                'name' => (string) ($order->address?->name ?: $order->user?->username ?: 'Customer'),
                'phone' => (string) ($order->mobile ?: $order->address?->mobile ?: $order->user?->mobile ?: ''),
                'email' => (string) ($order->email ?: $order->user?->email ?: ''),
                'address' => (string) ($order->address?->address ?: $order->address ?: ''),
                'city' => (string) ($order->address?->city ?? 'Cairo'),
            ],
            'items' => $lineItems,
        ];

        $response = $this->request('post', '/orders', $payload);
        $data = $response->json('data') ?? $response->json() ?? [];
        if (!is_array($data)) {
            $data = [];
        }

        $flextockOrderId = (string) ($data['id'] ?? $data['order_id'] ?? $data['flextock_order_id'] ?? '');
        if ($flextockOrderId === '') {
            throw new RuntimeException('Flextock API did not return a fulfillment order ID.');
        }

        $status = $this->normalizeStatus((string) ($data['status'] ?? FlextockOrder::STATUS_PENDING));

        return FlextockOrder::create([
            'order_id' => $order->id,
            'flextock_order_id' => $flextockOrderId,
            'status' => $status,
            'tracking_number' => $data['tracking_number'] ?? null,
            'warehouse_location' => $data['warehouse'] ?? $data['warehouse_location'] ?? $cfg['default_warehouse'],
            'events' => [[
                'event_key' => 'fulfillment_created_' . $flextockOrderId,
                'status' => $status,
                'raw_status' => (string) ($data['status'] ?? 'pending'),
                'timestamp' => now()->toIso8601String(),
                'source' => 'api_create',
            ]],
        ]);
    }

    /**
     * Cancel an active Flextock fulfillment order.
     */
    public function cancelFulfillmentOrder(string $flextockOrderId): bool
    {
        $response = $this->request('post', "/orders/{$flextockOrderId}/cancel");
        if (!$response->successful()) {
            Log::warning('Flextock cancelFulfillmentOrder failed', [
                'flextock_order_id' => $flextockOrderId,
                'status' => $response->status(),
            ]);
            return false;
        }

        $record = FlextockOrder::where('flextock_order_id', $flextockOrderId)->first();
        if ($record) {
            $events = $record->events ?? [];
            $events[] = [
                'event_key' => 'fulfillment_cancelled_' . now()->timestamp,
                'status' => FlextockOrder::STATUS_CANCELLED,
                'raw_status' => 'cancelled',
                'timestamp' => now()->toIso8601String(),
                'source' => 'api_cancel',
            ];
            $record->update([
                'status' => FlextockOrder::STATUS_CANCELLED,
                'events' => $events,
            ]);
        }

        return true;
    }

    /**
     * Track fulfillment status for a Flextock order ID.
     */
    public function trackFulfillment(string $flextockOrderId): FulfillmentStatus
    {
        $response = $this->request('get', "/orders/{$flextockOrderId}");
        $data = $response->json('data') ?? $response->json() ?? [];
        if (!is_array($data)) {
            $data = [];
        }

        $status = $this->normalizeStatus((string) ($data['status'] ?? 'pending'));
        $trackingNumber = $data['tracking_number'] ?? $data['trackingNumber'] ?? null;
        $warehouse = $data['warehouse_location'] ?? $data['warehouse'] ?? null;
        $packedAt = $this->parseDateTime($data['packed_at'] ?? null);
        $shippedAt = $this->parseDateTime($data['shipped_at'] ?? null);
        $events = is_array($data['events'] ?? null) ? $data['events'] : [];

        $record = FlextockOrder::where('flextock_order_id', $flextockOrderId)->first();
        if ($record) {
            $record->update([
                'status' => $status,
                'tracking_number' => $trackingNumber ?? $record->tracking_number,
                'warehouse_location' => $warehouse ?? $record->warehouse_location,
                'packed_at' => $packedAt ?? $record->packed_at,
                'shipped_at' => $shippedAt ?? $record->shipped_at,
            ]);
        }

        return new FulfillmentStatus(
            flextockOrderId: $flextockOrderId,
            status: $status,
            trackingNumber: $trackingNumber,
            warehouseLocation: $warehouse,
            packedAt: $packedAt?->toIso8601String(),
            shippedAt: $shippedAt?->toIso8601String(),
            events: !empty($events) ? $events : ($record?->events ?? []),
            raw: $data,
        );
    }

    /**
     * Pull current inventory levels from Flextock and sync local warehouse cache.
     */
    public function getInventoryLevels(): array
    {
        $response = $this->request('get', '/inventory');
        $items = $response->json('data.items')
            ?? $response->json('data')
            ?? $response->json('items')
            ?? $response->json()
            ?? [];

        if (!is_array($items)) {
            return [];
        }

        $levels = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $sku = (string) ($item['sku'] ?? '');
            $productId = isset($item['product_id']) ? (int) $item['product_id'] : null;
            $qty = (int) ($item['available_quantity'] ?? $item['quantity'] ?? $item['stock'] ?? 0);

            $levels[] = [
                'sku' => $sku,
                'product_id' => $productId,
                'warehouse' => (string) ($item['warehouse'] ?? $this->getConfig()['default_warehouse']),
                'quantity' => $qty,
            ];

            if (Schema::hasTable('products')) {
                $product = $productId
                    ? Product::find($productId)
                    : ($sku !== '' ? Product::where('sku', $sku)->first() : null);

                if ($product) {
                    $product->update([
                        'flextock_warehouse_stock' => $qty,
                        'flextock_last_synced_at' => now(),
                    ]);
                    if ($qty <= 0 && $product->fulfilled_by_flextock) {
                        $this->alertStockDepleted($product, $qty);
                    }
                }
            }
        }

        return $levels;
    }

    /**
     * Verify HMAC-SHA256 webhook signature from Flextock.
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader): bool
    {
        $secret = $this->getConfig()['webhook_secret'];
        if ($secret === '' || !$signatureHeader) {
            return false;
        }

        $provided = trim($signatureHeader);
        if (str_starts_with(strtolower($provided), 'sha256=')) {
            $provided = substr($provided, 7);
        }

        $expectedHex = hash_hmac('sha256', $rawPayload, $secret);
        $expectedBase64 = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));

        return hash_equals($expectedHex, strtolower($provided))
            || hash_equals($expectedHex, $provided)
            || hash_equals($expectedBase64, $provided);
    }

    /**
     * Process an incoming Flextock webhook idempotently and run fulfillment automation rules.
     */
    public function handleWebhook(array $payload): array
    {
        $event = strtolower(trim((string) ($payload['event'] ?? $payload['type'] ?? '')));

        if (in_array($event, ['inventory.depleted', 'stock_depleted', 'inventory_depleted'], true)
            || (isset($payload['available_quantity']) && (int) $payload['available_quantity'] <= 0 && empty($payload['flextock_order_id']))) {
            return $this->handleDepletedStockWebhook($payload);
        }

        $flextockOrderId = (string) (
            $payload['flextock_order_id']
            ?? $payload['order_id']
            ?? data_get($payload, 'data.flextock_order_id')
            ?? data_get($payload, 'data.id')
            ?? ''
        );

        $flextockOrder = FlextockOrder::where('flextock_order_id', $flextockOrderId)->first();
        if (!$flextockOrder && !empty($payload['external_order_id'])) {
            $flextockOrder = FlextockOrder::where('order_id', (int) $payload['external_order_id'])->latest('id')->first();
        }

        if (!$flextockOrder) {
            return [
                'processed' => false,
                'duplicate' => false,
                'reason' => 'flextock_order_not_found',
            ];
        }

        $rawStatus = (string) ($payload['status'] ?? data_get($payload, 'data.status') ?? $event ?: 'pending');
        $timestamp = (string) ($payload['timestamp'] ?? $payload['updated_at'] ?? '');
        $eventId = (string) ($payload['event_id'] ?? $payload['id'] ?? '');
        $eventKey = $eventId !== ''
            ? $eventId
            : hash('sha256', $flextockOrder->id . '|' . $rawStatus . '|' . $timestamp . '|' . json_encode($payload));

        $events = $flextockOrder->events ?? [];
        foreach ($events as $recorded) {
            if (($recorded['event_key'] ?? null) === $eventKey) {
                return [
                    'processed' => true,
                    'duplicate' => true,
                    'flextock_order_id' => $flextockOrder->flextock_order_id,
                    'status' => $flextockOrder->status,
                ];
            }
        }

        $newStatus = $this->normalizeStatus($rawStatus);
        $trackingNumber = $payload['tracking_number'] ?? data_get($payload, 'data.tracking_number') ?? $flextockOrder->tracking_number;
        $warehouse = $payload['warehouse_location'] ?? $payload['warehouse'] ?? $flextockOrder->warehouse_location;
        $packedAt = $flextockOrder->packed_at;
        $shippedAt = $flextockOrder->shipped_at;

        if ($newStatus === FlextockOrder::STATUS_PACKED && !$packedAt) {
            $packedAt = now();
        }
        if ($newStatus === FlextockOrder::STATUS_SHIPPED) {
            $packedAt ??= now();
            $shippedAt ??= now();
        }

        $events[] = [
            'event_key' => $eventKey,
            'status' => $newStatus,
            'raw_status' => $rawStatus,
            'warehouse_location' => $warehouse,
            'timestamp' => $timestamp !== '' ? $timestamp : now()->toIso8601String(),
            'source' => 'webhook',
        ];

        $flextockOrder->update([
            'status' => $newStatus,
            'tracking_number' => $trackingNumber,
            'warehouse_location' => $warehouse,
            'packed_at' => $packedAt,
            'shipped_at' => $shippedAt,
            'events' => $events,
        ]);

        // Automation Rule: Flextock ships -> auto-create Bosta waybill when configured
        $bostaTracking = null;
        if ($newStatus === FlextockOrder::STATUS_SHIPPED) {
            $cfg = $this->getConfig();
            $order = $flextockOrder->order;

            if ($order && $cfg['auto_create_bosta_waybill'] && $this->bostaService->isConfigured()) {
                try {
                    $bostaShipment = $this->bostaService->createShipment($order);
                    $bostaTracking = $bostaShipment->tracking_number;
                    if (!$flextockOrder->tracking_number) {
                        $flextockOrder->update(['tracking_number' => $bostaTracking]);
                    }
                } catch (Throwable $e) {
                    Log::error('Flextock -> Bosta auto waybill creation failed', [
                        'order_id' => $order->id,
                        'flextock_order_id' => $flextockOrder->flextock_order_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return [
            'processed' => true,
            'duplicate' => false,
            'flextock_order_id' => $flextockOrder->flextock_order_id,
            'status' => $newStatus,
            'bosta_tracking_number' => $bostaTracking,
        ];
    }

    /**
     * Determine whether an order qualifies for automatic Flextock fulfillment.
     */
    public function shouldAutoFulfillOrder(Order $order): bool
    {
        $cfg = $this->getConfig();
        if (!$cfg['enabled'] && !$this->isConfigured()) {
            return false;
        }

        if (!Schema::hasTable('order_items') || !Schema::hasTable('products')) {
            return false;
        }

        $items = OrderItems::with('productVariant.product')->where('order_id', $order->id)->get();
        foreach ($items as $item) {
            if ($item->productVariant?->product?->fulfilled_by_flextock) {
                return true;
            }
            if (!empty($cfg['enabled_sellers']) && in_array((int) $item->seller_id, $cfg['enabled_sellers'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alert both seller and admin when Flextock warehouse stock is depleted.
     */
    public function alertStockDepleted(Product $product, int $warehouseStock = 0): void
    {
        $cacheKey = 'flextock_depleted_alert_' . $product->id;
        if (!Cache::add($cacheKey, true, now()->addMinutes(30))) {
            return;
        }

        $productName = $this->decodeProductName($product->name);
        $subject = sprintf('MUQTARIN Stock Alert: %s depleted at Flextock', $productName);
        $message = sprintf(
            '<p>Product <strong>%s</strong> (SKU: %s) has reached <strong>%d</strong> units in the Flextock warehouse.</p>'
            . '<p>Please replenish inventory or review product fulfillment settings.</p>',
            e($productName),
            e((string) ($product->sku ?: 'N/A')),
            $warehouseStock
        );

        Log::warning('Flextock stock depleted alert', [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'warehouse_stock' => $warehouseStock,
        ]);

        // Alert Seller
        $sellerUser = null;
        if ($product->seller_id && Schema::hasTable('seller_data') && Schema::hasTable('users')) {
            $seller = Seller::with('user')->find($product->seller_id);
            $sellerUser = $seller?->user;
        }

        if ($sellerUser?->email) {
            $this->safeSendAlertMail($sellerUser->email, $subject, $message);
        }

        // Alert Admins (role_id = 1)
        $adminUsers = Schema::hasTable('users')
            ? User::where('role_id', 1)->get(['id', 'email'])
            : collect();

        foreach ($adminUsers as $admin) {
            if ($admin->email && $admin->email !== $sellerUser?->email) {
                $this->safeSendAlertMail($admin->email, $subject, $message);
            }
        }

        // FCM notification for seller + admins
        $notifyUserIds = collect([$sellerUser?->id])
            ->merge($adminUsers->pluck('id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!empty($notifyUserIds) && Schema::hasTable((new UserFcm())->getTable())) {
            try {
                $tokens = UserFcm::whereIn('user_id', $notifyUserIds)->pluck('fcm_id')->filter()->values()->all();
                if (!empty($tokens)) {
                    $this->fcmService->sendNotification('', array_chunk($tokens, 1000), [
                        'title' => 'Flextock Stock Depleted',
                        'body' => sprintf('%s is out of stock at Flextock (%d remaining).', $productName, $warehouseStock),
                        'type' => 'inventory_alert',
                        'product_id' => (string) $product->id,
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('Flextock depleted FCM alert failed', ['error' => $e->getMessage()]);
            }
        }
    }

    public function normalizeStatus(string $status): string
    {
        $normalized = strtolower(trim(str_replace(['-', ' '], '_', $status)));

        return match (true) {
            in_array($normalized, ['pending', 'created', 'queued', 'received'], true) => FlextockOrder::STATUS_PENDING,
            in_array($normalized, ['processing', 'picking', 'in_progress'], true) => FlextockOrder::STATUS_PROCESSING,
            in_array($normalized, ['packed', 'ready_to_ship'], true) => FlextockOrder::STATUS_PACKED,
            in_array($normalized, ['shipped', 'dispatched', 'in_transit', 'order.shipped'], true) => FlextockOrder::STATUS_SHIPPED,
            in_array($normalized, ['delivered', 'completed'], true) => FlextockOrder::STATUS_DELIVERED,
            in_array($normalized, ['cancelled', 'canceled'], true) => FlextockOrder::STATUS_CANCELLED,
            default => FlextockOrder::STATUS_PENDING,
        };
    }

    protected function handleDepletedStockWebhook(array $payload): array
    {
        $sku = (string) ($payload['sku'] ?? data_get($payload, 'data.sku') ?? '');
        $productId = (int) ($payload['product_id'] ?? data_get($payload, 'data.product_id') ?? 0);
        $stock = (int) ($payload['available_quantity'] ?? $payload['quantity'] ?? 0);

        $product = null;
        if (Schema::hasTable('products')) {
            $product = $productId > 0
                ? Product::find($productId)
                : ($sku !== '' ? Product::where('sku', $sku)->first() : null);
        }

        if (!$product) {
            return [
                'processed' => false,
                'duplicate' => false,
                'reason' => 'product_not_found',
            ];
        }

        $product->update([
            'flextock_warehouse_stock' => $stock,
            'flextock_last_synced_at' => now(),
        ]);

        if ($stock <= 0) {
            $this->alertStockDepleted($product, $stock);
        }

        return [
            'processed' => true,
            'duplicate' => false,
            'product_id' => $product->id,
            'warehouse_stock' => $stock,
            'alert_sent' => $stock <= 0,
        ];
    }

    protected function request(string $method, string $path, array $payload = []): Response
    {
        $cfg = $this->getConfig();
        if ($cfg['api_key'] === '') {
            throw new RuntimeException('Flextock API key is not configured.');
        }

        $url = $cfg['base_url'] . '/' . ltrim($path, '/');

        /** @var PendingRequest $http */
        $http = Http::withHeaders([
            'X-API-KEY' => $cfg['api_key'],
            'Authorization' => 'Bearer ' . $cfg['api_key'],
            'Accept' => 'application/json',
        ])
            ->timeout($cfg['timeout'])
            ->retry(
                $cfg['retry_times'],
                fn (int $attempt): int => $cfg['retry_sleep_ms'] * (2 ** max(0, $attempt - 1)),
                fn (Throwable $exception): bool => $exception instanceof \Illuminate\Http\Client\ConnectionException
                    || ($exception instanceof \Illuminate\Http\Client\RequestException && $exception->response->serverError()),
                throw: false
            );

        $response = match (strtolower($method)) {
            'get' => $http->get($url, $payload),
            'delete' => $http->delete($url, $payload),
            default => $http->post($url, $payload),
        };

        if ($response->failed()) {
            Log::error('Flextock API request failed', [
                'method' => strtoupper($method),
                'path' => $path,
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);
        }

        return $response;
    }

    protected function safeSendAlertMail(string $to, string $subject, string $body): void
    {
        try {
            if ($this->mailService->isEmailConfigured()) {
                $this->mailService->sendCustomMail($to, $subject, $body, '');
            }
        } catch (Throwable $e) {
            Log::warning('Flextock alert email failed', ['error' => $e->getMessage()]);
        }
    }

    protected function decodeProductName(mixed $rawName): string
    {
        if (is_array($rawName)) {
            return (string) ($rawName['en'] ?? reset($rawName) ?: 'Product');
        }
        $decoded = json_decode((string) $rawName, true);
        if (is_array($decoded)) {
            return (string) ($decoded['en'] ?? reset($decoded) ?: 'Product');
        }
        return (string) ($rawName ?: 'Product');
    }

    protected function parseDateTime(mixed $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
