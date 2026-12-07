<?php

namespace App\Http\Controllers\Fulfillment;

use App\Http\Controllers\Controller;
use App\Models\FlextockOrder;
use App\Models\Order;
use App\Models\Product;
use App\Services\Fulfillment\FlextockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class FlextockController extends Controller
{
    public function __construct(
        protected FlextockService $flextockService,
    ) {}

    /**
     * Admin Flextock inventory sync & fulfillment dashboard.
     */
    public function dashboard(Request $request): View
    {
        $config = $this->flextockService->getConfig();
        $lowStockThreshold = (int) ($config['low_stock_threshold'] ?? 5);
        $statusFilter = trim((string) $request->query('status', ''));
        $stockFilter = trim((string) $request->query('stock_filter', 'flextock'));
        $search = trim((string) $request->query('search', ''));

        $ordersQuery = FlextockOrder::with(['order.user'])->latest('id');
        if ($statusFilter !== '') {
            $ordersQuery->where('status', $statusFilter);
        }
        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('flextock_order_id', 'like', "%{$search}%")
                    ->orWhere('tracking_number', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%");
            });
        }
        $fulfillmentOrders = $ordersQuery->paginate(12, ['*'], 'orders_page')->withQueryString();

        $productsQuery = Product::query()->latest('id');
        if ($stockFilter === 'flextock') {
            $productsQuery->where('fulfilled_by_flextock', true);
        } elseif ($stockFilter === 'low_stock') {
            $productsQuery->where('fulfilled_by_flextock', true)
                ->where(function ($q) use ($lowStockThreshold) {
                    $q->whereNull('flextock_warehouse_stock')
                        ->orWhere('flextock_warehouse_stock', '<=', $lowStockThreshold);
                });
        }
        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }
        $products = $productsQuery->paginate(15, ['*'], 'products_page')->withQueryString();

        $stats = [
            'total_orders' => FlextockOrder::count(),
            'pending_orders' => FlextockOrder::whereIn('status', [FlextockOrder::STATUS_PENDING, FlextockOrder::STATUS_PROCESSING])->count(),
            'packed_orders' => FlextockOrder::where('status', FlextockOrder::STATUS_PACKED)->count(),
            'shipped_orders' => FlextockOrder::whereIn('status', [FlextockOrder::STATUS_SHIPPED, FlextockOrder::STATUS_DELIVERED])->count(),
            'flextock_products' => Product::where('fulfilled_by_flextock', true)->count(),
            'low_stock_products' => Product::where('fulfilled_by_flextock', true)
                ->where('flextock_warehouse_stock', '<=', $lowStockThreshold)
                ->count(),
            'depleted_products' => Product::where('fulfilled_by_flextock', true)
                ->where('flextock_warehouse_stock', '<=', 0)
                ->count(),
        ];

        $eligibleOrders = collect();
        if (Schema::hasTable('orders')) {
            $existingOrderIds = FlextockOrder::whereNotIn('status', [FlextockOrder::STATUS_CANCELLED])
                ->pluck('order_id')
                ->all();

            $eligibleOrders = Order::with('user')
                ->when(!empty($existingOrderIds), fn ($q) => $q->whereNotIn('id', $existingOrderIds))
                ->latest('id')
                ->limit(30)
                ->get();
        }

        return view('admin.pages.fulfillment.flextock.index', [
            'fulfillmentOrders' => $fulfillmentOrders,
            'products' => $products,
            'stats' => $stats,
            'eligibleOrders' => $eligibleOrders,
            'flextockConfig' => $config,
            'isConfigured' => $this->flextockService->isConfigured(),
            'statusFilter' => $statusFilter,
            'stockFilter' => $stockFilter,
            'searchFilter' => $search,
        ]);
    }

    /**
     * Handle incoming Flextock webhooks with HMAC-SHA256 verification (CSRF exempt).
     */
    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('X-Flextock-Signature')
            ?? $request->header('X-Webhook-Signature')
            ?? $request->header('X-Signature');

        $rawPayload = $request->getContent();
        if (!$this->flextockService->verifyWebhookSignature($rawPayload, $signature)) {
            return response()->json([
                'error' => true,
                'message' => 'Invalid Flextock webhook signature.',
            ], 401);
        }

        $payload = $request->json()->all();
        if (empty($payload)) {
            $payload = $request->all();
        }

        $result = $this->flextockService->handleWebhook($payload);

        return response()->json([
            'error' => false,
            'data' => $result,
        ]);
    }

    /**
     * Sync single product stock to Flextock warehouse.
     */
    public function syncProduct(Product $product): JsonResponse
    {
        try {
            $this->flextockService->syncInventory($product);
            $product->refresh();

            return response()->json([
                'error' => false,
                'message' => __('admin_labels.flextock_inventory_synced'),
                'data' => [
                    'product_id' => $product->id,
                    'warehouse_stock' => $product->flextock_warehouse_stock,
                    'last_synced_at' => $product->flextock_last_synced_at?->toDateTimeString(),
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Push inventory for all Flextock-fulfilled products.
     */
    public function syncAll(): JsonResponse
    {
        $products = Product::where('fulfilled_by_flextock', true)->get();
        $synced = 0;
        $errors = [];

        foreach ($products as $product) {
            try {
                $this->flextockService->syncInventory($product);
                $synced++;
            } catch (Throwable $e) {
                $errors[] = [
                    'product_id' => $product->id,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'error' => $synced === 0 && !empty($errors),
            'message' => sprintf('Synced %d product(s) to Flextock.', $synced),
            'synced' => $synced,
            'errors' => $errors,
        ], $synced === 0 && !empty($errors) ? 422 : 200);
    }

    /**
     * Pull latest warehouse stock levels from Flextock API.
     */
    public function pullInventory(): JsonResponse
    {
        try {
            $levels = $this->flextockService->getInventoryLevels();

            return response()->json([
                'error' => false,
                'message' => sprintf('Pulled %d inventory record(s) from Flextock.', count($levels)),
                'data' => $levels,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Manually create a Flextock fulfillment order for a store order.
     */
    public function createOrder(Order $order): JsonResponse
    {
        try {
            $fulfillmentOrder = $this->flextockService->createFulfillmentOrder($order);

            return response()->json([
                'error' => false,
                'message' => __('admin_labels.flextock_order_created'),
                'data' => $fulfillmentOrder,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel a Flextock fulfillment order.
     */
    public function cancelOrder(string $flextockOrderId): JsonResponse
    {
        try {
            $cancelled = $this->flextockService->cancelFulfillmentOrder($flextockOrderId);

            return response()->json([
                'error' => !$cancelled,
                'message' => $cancelled
                    ? __('admin_labels.flextock_order_cancelled')
                    : 'Unable to cancel Flextock fulfillment order.',
            ], $cancelled ? 200 : 422);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Refresh fulfillment status from Flextock API.
     */
    public function trackOrder(string $flextockOrderId): JsonResponse
    {
        try {
            $status = $this->flextockService->trackFulfillment($flextockOrderId);

            return response()->json([
                'error' => false,
                'data' => $status->toArray(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
