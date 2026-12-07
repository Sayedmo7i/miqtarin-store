@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.flextock_dashboard', 'Flextock Fulfillment & Inventory') }}
@endsection
@section('content')
    <x-admin.breadcrumb :title="labels('admin_labels.flextock_dashboard', 'Flextock Fulfillment & Inventory')"
        :subtitle="labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment') . ' — Warehouse Stock Sync & Auto Dispatch'"
        :breadcrumbs="[
            ['label' => labels('admin_labels.orders_manage', 'Orders Manage')],
            ['label' => labels('admin_labels.flextock_fulfillment', 'Flextock Fulfillment')],
        ]" />

    @if (!$isConfigured)
        <div class="alert alert-warning d-flex align-items-center justify-content-between mb-4">
            <div>
                <strong>Flextock fulfillment credentials are not configured.</strong>
                Enable Flextock and enter your API key in Shipping Settings to synchronize stock and fulfill orders.
            </div>
            <a href="{{ route('admin.settings.shipping_settings') }}" class="btn btn-sm btn-primary">
                Configure Flextock
            </a>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Pending / Processing</span>
                <div class="h4 mb-0 fw-bold mt-1">{{ $stats['pending_orders'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Packed / Shipped</span>
                <div class="h4 mb-0 fw-bold mt-1">
                    {{ ($stats['packed_orders'] ?? 0) + ($stats['shipped_orders'] ?? 0) }}
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">{{ labels('admin_labels.fulfilled_by_flextock', 'Fulfilled by Flextock') }}</span>
                <div class="h4 mb-0 fw-bold mt-1">{{ $stats['flextock_products'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Low Stock / Depleted</span>
                <div class="h4 mb-0 fw-bold mt-1 text-danger">
                    {{ $stats['low_stock_products'] ?? 0 }}
                    <small class="text-muted fs-6">({{ $stats['depleted_products'] ?? 0 }} out)</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Warehouse Sync Comparison Table --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="mb-0">Warehouse Stock vs Store Stock</h6>
                <small class="text-muted">Threshold: {{ $flextockConfig['low_stock_threshold'] ?? 5 }} units</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary bosta-action-btn js-flextock-action"
                    data-method="POST"
                    data-url="{{ route('admin.fulfillment.flextock.sync_all') }}">
                    <i class="bx bx-upload me-1"></i>{{ labels('admin_labels.sync_all_inventory', 'Sync All Inventory') }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary bosta-action-btn js-flextock-action"
                    data-method="GET"
                    data-url="{{ route('admin.fulfillment.flextock.pull_inventory') }}">
                    <i class="bx bx-download me-1"></i>{{ labels('admin_labels.pull_warehouse_stock', 'Pull Warehouse Stock') }}
                </button>
            </div>
        </div>

        <div class="card-body border-bottom py-2">
            <form method="GET" action="{{ route('admin.fulfillment.flextock.index') }}" class="d-flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ $searchFilter }}" class="form-control form-control-sm"
                    placeholder="Product name, SKU, Flextock ID..." style="width: 240px;">
                <select name="stock_filter" class="form-select form-select-sm" style="width: 190px;">
                    <option value="flextock" {{ $stockFilter === 'flextock' ? 'selected' : '' }}>Flextock Products</option>
                    <option value="low_stock" {{ $stockFilter === 'low_stock' ? 'selected' : '' }}>Low / Depleted Only</option>
                    <option value="all" {{ $stockFilter === 'all' ? 'selected' : '' }}>All Products</option>
                </select>
                <button type="submit" class="btn btn-sm btn-secondary">Apply</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>{{ labels('admin_labels.store_stock', 'Store Stock') }}</th>
                        <th>{{ labels('admin_labels.warehouse_stock', 'Warehouse Stock') }}</th>
                        <th>{{ labels('admin_labels.last_synced_at', 'Last Synced') }}</th>
                        <th class="text-end">Sync</th>
                    </tr>
                </thead>
                <tbody>
                    @php $threshold = (int) ($flextockConfig['low_stock_threshold'] ?? 5); @endphp
                    @forelse ($products as $product)
                        @php
                            $whStock = $product->flextock_warehouse_stock;
                            $isDepleted = $whStock !== null && (int) $whStock <= 0;
                            $isLow = $whStock !== null && (int) $whStock > 0 && (int) $whStock <= $threshold;
                        @endphp
                        <tr class="{{ $isDepleted ? 'table-danger' : ($isLow ? 'table-warning' : '') }}">
                            <td>
                                <span class="fw-semibold">{{ $product->name }}</span>
                                @if ($product->fulfilled_by_flextock)
                                    <span class="badge bg-success ms-1">Flextock</span>
                                @endif
                            </td>
                            <td><code>{{ $product->sku ?: ('PROD-' . $product->id) }}</code></td>
                            <td>{{ $product->stock ?? 0 }}</td>
                            <td>
                                @if ($whStock === null)
                                    <span class="text-muted">Not synced</span>
                                @elseif ($isDepleted)
                                    <span class="badge bg-danger">0 (Depleted)</span>
                                @elseif ($isLow)
                                    <span class="badge bg-warning text-dark">{{ $whStock }} (Low)</span>
                                @else
                                    <span class="fw-bold text-success">{{ $whStock }}</span>
                                @endif
                            </td>
                            <td>{{ $product->flextock_last_synced_at?->diffForHumans() ?? '—' }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-primary bosta-action-btn js-flextock-action"
                                    data-method="POST"
                                    data-url="{{ route('admin.fulfillment.flextock.sync_product', ['product' => $product->id]) }}">
                                    <i class="bx bx-refresh me-1"></i>Sync Now
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No Flextock-enabled products found. Toggle "Fulfilled by Flextock" on any product to start syncing.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="card-footer">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    {{-- Fulfillment Queue --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h6 class="mb-0">{{ labels('admin_labels.fulfillment_queue', 'Fulfillment Queue') }} ({{ $stats['total_orders'] ?? 0 }})</h6>
            @if ($eligibleOrders->isNotEmpty())
                <div class="d-flex align-items-center gap-2">
                    <select id="flextockQuickOrderSelect" class="form-select form-select-sm" style="width: 240px;">
                        <option value="">Dispatch an order manually...</option>
                        @foreach ($eligibleOrders as $eligible)
                            <option value="{{ route('admin.fulfillment.flextock.create_order', ['order' => $eligible->id]) }}">
                                Order #{{ $eligible->id }} — {{ $eligible->user?->username ?? 'Customer' }}
                            </option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-sm btn-primary bosta-action-btn" id="flextockQuickDispatchBtn">
                        Dispatch
                    </button>
                </div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Store Order</th>
                        <th>Flextock Order ID</th>
                        <th>Status</th>
                        <th>Warehouse</th>
                        <th>Tracking #</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fulfillmentOrders as $fo)
                        @php $meta = \App\Models\FlextockOrder::statusMeta($fo->status); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.edit', $fo->order_id) }}" class="fw-semibold">
                                    #{{ $fo->order_id }}
                                </a>
                            </td>
                            <td><code>{{ $fo->flextock_order_id }}</code></td>
                            <td>
                                <span class="bosta-badge {{ $meta['badge_class'] }}">
                                    <i class="{{ $meta['icon'] }}"></i>
                                    {{ $meta['label'] }}
                                </span>
                            </td>
                            <td>{{ $fo->warehouse_location ?: '—' }}</td>
                            <td>{{ $fo->tracking_number ?: '—' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-xs btn-outline-primary bosta-action-btn js-flextock-action"
                                        data-method="GET"
                                        data-url="{{ route('admin.fulfillment.flextock.track_order', ['flextockOrderId' => $fo->flextock_order_id]) }}">
                                        <i class="bx bx-refresh"></i>
                                    </button>
                                    @if (!in_array($fo->status, [\App\Models\FlextockOrder::STATUS_CANCELLED, \App\Models\FlextockOrder::STATUS_DELIVERED], true))
                                        <button type="button" class="btn btn-xs btn-outline-danger bosta-action-btn js-flextock-action"
                                            data-method="POST"
                                            data-confirm="Cancel Flextock fulfillment order {{ $fo->flextock_order_id }}?"
                                            data-url="{{ route('admin.fulfillment.flextock.cancel_order', ['flextockOrderId' => $fo->flextock_order_id]) }}">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No Flextock fulfillment orders yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($fulfillmentOrders->hasPages())
            <div class="card-footer">
                {{ $fulfillmentOrders->links() }}
            </div>
        @endif
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            function notify(ok, msg) {
                if (window.iziToast) {
                    iziToast[ok ? 'success' : 'error']({
                        message: msg || (ok ? 'Completed.' : 'Request failed.'),
                        position: 'topRight'
                    });
                } else {
                    alert(msg || (ok ? 'Completed.' : 'Request failed.'));
                }
            }

            async function runAction(url, method) {
                const res = await fetch(url, {
                    method: method,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const data = await res.json();
                const ok = res.ok && !data.error;
                notify(ok, data.message || (ok ? 'Updated.' : 'Action failed.'));
                if (ok) {
                    setTimeout(() => window.location.reload(), 650);
                }
            }

            document.querySelectorAll('.js-flextock-action').forEach(function(btn) {
                btn.addEventListener('click', async function() {
                    const confirmMsg = btn.getAttribute('data-confirm');
                    if (confirmMsg && !window.confirm(confirmMsg)) {
                        return;
                    }
                    const url = btn.getAttribute('data-url');
                    const method = btn.getAttribute('data-method') || 'POST';
                    btn.disabled = true;
                    try {
                        await runAction(url, method);
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        btn.disabled = false;
                    }
                });
            });

            const dispatchBtn = document.getElementById('flextockQuickDispatchBtn');
            const dispatchSelect = document.getElementById('flextockQuickOrderSelect');
            if (dispatchBtn && dispatchSelect) {
                dispatchBtn.addEventListener('click', async function() {
                    const url = dispatchSelect.value;
                    if (!url) {
                        notify(false, 'Choose an order to dispatch.');
                        return;
                    }
                    dispatchBtn.disabled = true;
                    try {
                        await runAction(url, 'POST');
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        dispatchBtn.disabled = false;
                    }
                });
            }
        })();
    </script>
@endsection
