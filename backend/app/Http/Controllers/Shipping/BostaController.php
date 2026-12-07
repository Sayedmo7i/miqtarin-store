<?php

namespace App\Http\Controllers\Shipping;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkCreateBostaShipmentsRequest;
use App\Http\Requests\CalculateBostaPriceRequest;
use App\Http\Requests\CreateBostaShipmentRequest;
use App\Models\BostaShipment;
use App\Models\Order;
use App\Models\OrderItems;
use App\Models\Seller;
use App\Services\Shipping\BostaShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class BostaController extends Controller
{
    public function __construct(
        protected BostaShippingService $bostaService,
    ) {}

    /**
     * Admin Bosta Shipments dashboard and list.
     */
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $shipmentsQuery = BostaShipment::with(['order.user'])->latest('id');
        if ($status !== '') {
            $shipmentsQuery->where('status', $status);
        }
        if ($search !== '') {
            $shipmentsQuery->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('bosta_shipment_id', 'like', "%{$search}%")
                    ->orWhere('current_city', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%");
            });
        }

        $shipments = $shipmentsQuery->paginate(15)->withQueryString();

        $stats = [
            'total' => BostaShipment::count(),
            'pending' => BostaShipment::where('status', BostaShipment::STATUS_PENDING)->count(),
            'picked_up' => BostaShipment::where('status', BostaShipment::STATUS_PICKED_UP)->count(),
            'in_transit' => BostaShipment::where('status', BostaShipment::STATUS_IN_TRANSIT)->count(),
            'delivered' => BostaShipment::where('status', BostaShipment::STATUS_DELIVERED)->count(),
            'returned' => BostaShipment::whereIn('status', [BostaShipment::STATUS_RETURNED, BostaShipment::STATUS_CANCELLED])->count(),
            'cod_pending_count' => BostaShipment::where('cod_amount', '>', 0)
                ->whereNull('cod_collected_at')
                ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED, BostaShipment::STATUS_RETURNED])
                ->count(),
            'cod_pending_amount' => (float) BostaShipment::where('cod_amount', '>', 0)
                ->whereNull('cod_collected_at')
                ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED, BostaShipment::STATUS_RETURNED])
                ->sum('cod_amount'),
        ];

        $eligibleOrders = collect();
        if (Schema::hasTable('orders')) {
            $activeOrderIds = BostaShipment::whereNotIn('status', [BostaShipment::STATUS_CANCELLED, BostaShipment::STATUS_RETURNED])
                ->pluck('order_id')
                ->all();

            $eligibleOrders = Order::with(['user', 'address'])
                ->when(!empty($activeOrderIds), fn ($q) => $q->whereNotIn('id', $activeOrderIds))
                ->latest('id')
                ->limit(50)
                ->get();
        }

        return view('admin.pages.shipping.bosta.index', [
            'shipments' => $shipments,
            'stats' => $stats,
            'eligibleOrders' => $eligibleOrders,
            'bostaConfig' => $this->bostaService->getConfig(),
            'isConfigured' => $this->bostaService->isConfigured(),
            'statusFilter' => $status,
            'searchFilter' => $search,
        ]);
    }

    /**
     * JSON list endpoint for admin tables / AJAX refresh.
     */
    public function list(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->query('limit', 15)));
        $offset = max(0, (int) $request->query('offset', 0));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $query = BostaShipment::with(['order.user'])->latest('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('current_city', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%");
            });
        }

        $total = $query->count();
        $rows = $query->skip($offset)->take($limit)->get()->map(function (BostaShipment $shipment) {
            $meta = BostaShipment::statusMeta($shipment->status);
            return [
                'id' => $shipment->id,
                'order_id' => $shipment->order_id,
                'tracking_number' => $shipment->tracking_number,
                'status' => $shipment->status,
                'status_label' => $meta['label'],
                'badge_class' => $meta['badge_class'],
                'current_city' => $shipment->current_city,
                'estimated_delivery_date' => $shipment->estimated_delivery_date?->format('Y-m-d'),
                'cod_amount' => $shipment->cod_amount,
                'cod_collected' => (bool) $shipment->cod_collected_at,
                'waybill_url' => $shipment->waybill_url,
                'track_url' => route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]),
                'created_at' => $shipment->created_at?->toDateTimeString(),
            ];
        });

        return response()->json([
            'total' => $total,
            'rows' => $rows,
        ]);
    }

    /**
     * Create a Bosta shipment/waybill for an order.
     */
    public function create(CreateBostaShipmentRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $order = Order::findOrFail((int) $validated['order_id']);
        $this->authorizeOrderAccess($request, $order);

        try {
            $shipment = $this->bostaService->createShipment($order, array_filter([
                'city' => $validated['city'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'cod_amount' => $validated['cod_amount'] ?? null,
            ], static fn ($v) => $v !== null && $v !== ''));

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => false,
                    'message' => __('admin_labels.bosta_shipment_created'),
                    'data' => $shipment,
                    'track_url' => route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]),
                ]);
            }

            return back()->with('success', __('admin_labels.bosta_shipment_created'));
        } catch (Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => true,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Bulk create Bosta shipments for multiple eligible orders.
     */
    public function bulkCreate(BulkCreateBostaShipmentsRequest $request): JsonResponse
    {
        $orderIds = $request->validated('order_ids', []);
        $created = [];
        $failed = [];

        foreach ($orderIds as $orderId) {
            try {
                $order = Order::findOrFail((int) $orderId);
                $this->authorizeOrderAccess($request, $order);
                $shipment = $this->bostaService->createShipment($order);
                $created[] = [
                    'order_id' => $order->id,
                    'tracking_number' => $shipment->tracking_number,
                    'status' => $shipment->status,
                ];
            } catch (Throwable $e) {
                $failed[] = [
                    'order_id' => (int) $orderId,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'error' => count($created) === 0 && count($failed) > 0,
            'message' => sprintf('Created %d shipment(s); %d failed.', count($created), count($failed)),
            'created' => $created,
            'failed' => $failed,
        ], count($created) === 0 && count($failed) > 0 ? 422 : 200);
    }

    /**
     * Handle incoming Bosta webhooks with HMAC-SHA256 verification (CSRF exempt).
     */
    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('X-Bosta-Signature')
            ?? $request->header('X-Webhook-Signature')
            ?? $request->header('X-Signature')
            ?? $request->header('Authorization');

        $rawPayload = $request->getContent();
        if (!$this->bostaService->verifyWebhookSignature($rawPayload, $signature)) {
            return response()->json([
                'error' => true,
                'message' => 'Invalid Bosta webhook signature.',
            ], 401);
        }

        $payload = $request->json()->all();
        if (empty($payload)) {
            $payload = $request->all();
        }

        $result = $this->bostaService->handleWebhook($payload);

        return response()->json([
            'error' => false,
            'data' => $result,
        ]);
    }

    /**
     * Public Bosta tracking page and JSON endpoint.
     */
    public function track(Request $request, string $trackingNumber): View|JsonResponse
    {
        $shipment = BostaShipment::with(['order'])
            ->where('tracking_number', $trackingNumber)
            ->first();

        $liveStatus = null;
        $refreshError = null;

        if ($this->bostaService->isConfigured() && ($request->boolean('refresh') || !$shipment)) {
            try {
                $liveStatus = $this->bostaService->trackShipment($trackingNumber);
                $shipment = BostaShipment::with(['order'])
                    ->where('tracking_number', $trackingNumber)
                    ->first() ?? $shipment;
            } catch (Throwable $e) {
                $refreshError = $e->getMessage();
            }
        }

        if (!$shipment && !$liveStatus) {
            if ($request->expectsJson() || $request->query('format') === 'json') {
                return response()->json([
                    'error' => true,
                    'message' => 'Tracking number not found.',
                ], 404);
            }

            abort(404);
        }

        $statusData = $liveStatus?->toArray() ?? [
            'tracking_number' => $shipment->tracking_number,
            'status' => $shipment->status,
            'status_label' => BostaShipment::statusMeta($shipment->status)['label'],
            'status_code' => null,
            'current_city' => $shipment->current_city,
            'estimated_delivery_date' => $shipment->estimated_delivery_date?->format('Y-m-d'),
            'cod_collected' => (bool) $shipment->cod_collected_at,
            'cod_amount' => (float) $shipment->cod_amount,
            'waybill_url' => $shipment->waybill_url,
            'events' => $shipment->webhook_events ?? [],
        ];

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json([
                'error' => false,
                'data' => $statusData,
                'refresh_error' => $refreshError,
            ]);
        }

        return view('shipping.bosta.track', [
            'shipment' => $shipment,
            'tracking' => $statusData,
            'statusMeta' => BostaShipment::statusMeta($statusData['status']),
            'refreshError' => $refreshError,
        ]);
    }

    /**
     * Authenticated mobile API endpoint for customer real-time Bosta tracking.
     */
    public function apiTrackOrder(Request $request): JsonResponse
    {
        $orderId = (int) $request->query('order_id', 0);
        $trackingNumber = trim((string) $request->query('tracking_number', ''));

        if ($orderId <= 0 && $trackingNumber === '') {
            return response()->json([
                'error' => true,
                'message' => 'order_id or tracking_number is required.',
            ], 422);
        }

        $shipment = BostaShipment::with('order')
            ->when($orderId > 0, fn ($q) => $q->where('order_id', $orderId))
            ->when($trackingNumber !== '', fn ($q) => $q->where('tracking_number', $trackingNumber))
            ->latest('id')
            ->first();

        if (!$shipment) {
            return response()->json([
                'error' => true,
                'message' => 'Bosta shipment not found for this order.',
            ], 404);
        }

        if ($shipment->order && (int) $shipment->order->user_id !== (int) $request->user()?->id) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized to view this shipment.',
            ], 403);
        }

        if ($request->boolean('refresh') && $this->bostaService->isConfigured() && !$shipment->isTerminal()) {
            try {
                $this->bostaService->trackShipment($shipment->tracking_number);
                $shipment->refresh();
            } catch (Throwable) {
                // Keep cached local status if upstream refresh is temporarily unavailable
            }
        }

        $meta = BostaShipment::statusMeta($shipment->status);

        return response()->json([
            'error' => false,
            'message' => 'Tracking data retrieved successfully.',
            'data' => [
                'order_id' => $shipment->order_id,
                'tracking_number' => $shipment->tracking_number,
                'status' => $shipment->status,
                'status_label' => $meta['label'],
                'current_city' => $shipment->current_city,
                'estimated_delivery_date' => $shipment->estimated_delivery_date?->format('Y-m-d'),
                'cod_amount' => (float) $shipment->cod_amount,
                'cod_collected' => (bool) $shipment->cod_collected_at,
                'cod_collected_at' => $shipment->cod_collected_at?->toIso8601String(),
                'waybill_url' => $shipment->waybill_url,
                'track_url' => route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]),
                'events' => array_values(array_reverse($shipment->webhook_events ?? [])),
            ],
        ]);
    }

    /**
     * Print / download Bosta waybill PDF URL for an order.
     */
    public function waybill(Request $request, int $orderId): JsonResponse|RedirectResponse
    {
        $order = Order::findOrFail($orderId);
        $this->authorizeOrderAccess($request, $order);

        $shipment = BostaShipment::where('order_id', $order->id)
            ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED])
            ->latest('id')
            ->firstOrFail();

        try {
            $url = (!$request->boolean('refresh') && !empty($shipment->waybill_url))
                ? $shipment->waybill_url
                : $this->bostaService->printWaybill($shipment->tracking_number);

            if ($request->expectsJson() || $request->ajax() || $request->boolean('json')) {
                return response()->json([
                    'error' => false,
                    'waybill_url' => $url,
                    'tracking_number' => $shipment->tracking_number,
                ]);
            }

            return redirect()->away($url);
        } catch (Throwable $e) {
            if ($request->expectsJson() || $request->ajax() || $request->boolean('json')) {
                return response()->json([
                    'error' => true,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel an active Bosta shipment for an order.
     */
    public function cancel(Request $request, int $orderId): JsonResponse
    {
        $order = Order::findOrFail($orderId);
        $this->authorizeOrderAccess($request, $order);

        $shipment = BostaShipment::where('order_id', $order->id)
            ->whereNotIn('status', [BostaShipment::STATUS_CANCELLED, BostaShipment::STATUS_DELIVERED])
            ->latest('id')
            ->first();

        if (!$shipment) {
            return response()->json([
                'error' => true,
                'message' => 'No active cancellable Bosta shipment found for this order.',
            ], 404);
        }

        try {
            $cancelled = $this->bostaService->cancelShipment($shipment->tracking_number);

            return response()->json([
                'error' => !$cancelled,
                'message' => $cancelled
                    ? __('admin_labels.bosta_shipment_cancelled')
                    : 'Unable to cancel shipment with Bosta.',
            ], $cancelled ? 200 : 422);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Manually mark COD cash as collected for a Bosta order.
     */
    public function collectCash(Request $request, int $orderId): JsonResponse
    {
        $order = Order::findOrFail($orderId);
        $this->authorizeAdminOnly($request);

        $this->bostaService->collectCash($order);

        return response()->json([
            'error' => false,
            'message' => __('admin_labels.bosta_cod_marked_collected'),
        ]);
    }

    /**
     * Calculate shipping fee via Bosta pricing calculator.
     */
    public function calculatePrice(CalculateBostaPriceRequest $request): JsonResponse
    {
        try {
            $price = $this->bostaService->calculatePrice($request->validated());

            return response()->json([
                'error' => false,
                'price' => $price,
                'currency' => 'EGP',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Return cached list of Egypt cities supported by Bosta.
     */
    public function cities(Request $request): JsonResponse
    {
        try {
            $cities = $this->bostaService->getCities($request->boolean('refresh'));

            return response()->json([
                'error' => false,
                'data' => $cities,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    protected function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $user->loadMissing('role');
        $roleName = strtolower((string) ($user->role?->name ?? ''));
        if (in_array($roleName, ['super_admin', 'admin', 'editor'], true) || (int) $user->role_id === 1) {
            return;
        }

        if ($roleName === 'seller' || (int) $user->role_id === 4) {
            $sellerId = Seller::where('user_id', $user->id)->value('id');
            if ($sellerId && OrderItems::where('order_id', $order->id)->where('seller_id', $sellerId)->exists()) {
                return;
            }
        }

        abort(403, 'Unauthorized to manage Bosta shipments for this order.');
    }

    protected function authorizeAdminOnly(Request $request): void
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $user->loadMissing('role');
        $roleName = strtolower((string) ($user->role?->name ?? ''));
        if (in_array($roleName, ['super_admin', 'admin', 'editor'], true) || (int) $user->role_id === 1) {
            return;
        }

        abort(403, 'Only administrators can perform this action.');
    }
}
