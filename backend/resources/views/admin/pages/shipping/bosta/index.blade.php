@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.bosta_shipments', 'Bosta Shipments') }}
@endsection
@section('content')
    <x-admin.breadcrumb :title="labels('admin_labels.bosta_shipments', 'Bosta Shipments')"
        :subtitle="labels('admin_labels.bosta_shipping', 'Bosta (Egypt)') . ' — Waybills, Live Tracking & COD Collection'"
        :breadcrumbs="[
            ['label' => labels('admin_labels.orders_manage', 'Orders Manage')],
            ['label' => labels('admin_labels.bosta_shipments', 'Bosta Shipments')],
        ]" />

    @if (!$isConfigured)
        <div class="alert alert-warning d-flex align-items-center justify-content-between mb-4">
            <div>
                <strong>Bosta API key is not configured.</strong>
                Add your Bosta credentials in Shipping Settings to create live waybills and sync tracking.
            </div>
            <a href="{{ route('admin.settings.shipping_settings') }}" class="btn btn-sm btn-primary">
                Configure Bosta
            </a>
        </div>
    @endif

    {{-- Status KPI Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Pending</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h4 mb-0 fw-bold">{{ $stats['pending'] ?? 0 }}</span>
                    <span class="bosta-badge bosta-badge--pending"><i class="bx bx-time-five"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Picked Up</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h4 mb-0 fw-bold">{{ $stats['picked_up'] ?? 0 }}</span>
                    <span class="bosta-badge bosta-badge--picked-up"><i class="bx bx-package"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">In Transit</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h4 mb-0 fw-bold">{{ $stats['in_transit'] ?? 0 }}</span>
                    <span class="bosta-badge bosta-badge--in-transit"><i class="bx bxs-truck"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Delivered</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h4 mb-0 fw-bold">{{ $stats['delivered'] ?? 0 }}</span>
                    <span class="bosta-badge bosta-badge--delivered"><i class="bx bx-check-circle"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">Returned / Cancelled</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h4 mb-0 fw-bold">{{ $stats['returned'] ?? 0 }}</span>
                    <span class="bosta-badge bosta-badge--returned"><i class="bx bx-undo"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card bosta-kpi-card p-3 h-100">
                <span class="text-muted small">{{ labels('admin_labels.cod_pending_collection', 'COD Pending Collection') }}</span>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="h5 mb-0 fw-bold">{{ number_format((float) ($stats['cod_pending_amount'] ?? 0), 0) }} EGP</span>
                    <span class="badge bg-warning text-dark">{{ $stats['cod_pending_count'] ?? 0 }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Create Shipments Card --}}
    @if ($eligibleOrders->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h6 class="mb-0">{{ labels('admin_labels.bulk_create_bosta_shipments', 'Create Bulk Shipments') }}</h6>
                    <small class="text-muted">Select orders without an active Bosta waybill to dispatch together.</small>
                </div>
                <button type="button" class="btn btn-primary btn-sm bosta-action-btn" id="bostaBulkSubmitBtn">
                    <i class="bx bxs-truck me-1"></i>{{ labels('admin_labels.bulk_create_bosta_shipments', 'Create Bulk Shipments') }}
                </button>
            </div>
            <div class="card-body">
                <form id="bostaBulkCreateForm" action="{{ route('shipping.bosta.bulk_create') }}" method="POST">
                    @csrf
                    <div class="row g-2" style="max-height: 220px; overflow-y: auto;">
                        @foreach ($eligibleOrders as $order)
                            <div class="col-md-4 col-lg-3">
                                <label class="border rounded-2 p-2 d-flex align-items-start gap-2 w-100 cursor-pointer small">
                                    <input class="form-check-input mt-1" type="checkbox" name="order_ids[]" value="{{ $order->id }}">
                                    <span>
                                        <strong>Order #{{ $order->id }}</strong>
                                        <span class="d-block text-muted">
                                            {{ $order->user?->username ?? 'Customer' }} · {{ number_format((float) $order->final_total, 2) }}
                                        </span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Shipments Filter + Table --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h6 class="mb-0">{{ labels('admin_labels.bosta_shipments', 'Bosta Shipments') }} ({{ $stats['total'] ?? 0 }})</h6>
            <form method="GET" action="{{ route('admin.shipping.bosta.index') }}" class="d-flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ $searchFilter }}" class="form-control form-control-sm"
                    placeholder="Tracking #, order #, city..." style="width: 220px;">
                <select name="status" class="form-select form-select-sm" style="width: 170px;">
                    <option value="">All Statuses</option>
                    @foreach ([
                        \App\Models\BostaShipment::STATUS_PENDING => 'Pending',
                        \App\Models\BostaShipment::STATUS_PICKED_UP => 'Picked Up',
                        \App\Models\BostaShipment::STATUS_IN_TRANSIT => 'In Transit',
                        \App\Models\BostaShipment::STATUS_DELIVERED => 'Delivered',
                        \App\Models\BostaShipment::STATUS_RETURNED => 'Returned',
                        \App\Models\BostaShipment::STATUS_CANCELLED => 'Cancelled',
                    ] as $val => $label)
                        <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>{{ labels('admin_labels.tracking_number', 'Tracking Number') }}</th>
                        <th>Status</th>
                        <th>{{ labels('admin_labels.current_city', 'Current City') }}</th>
                        <th>{{ labels('admin_labels.estimated_delivery', 'Estimated Delivery') }}</th>
                        <th>COD</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipments as $shipment)
                        @php $meta = \App\Models\BostaShipment::statusMeta($shipment->status); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.edit', $shipment->order_id) }}" class="fw-semibold">
                                    #{{ $shipment->order_id }}
                                </a>
                                <div class="small text-muted">{{ $shipment->order?->user?->username ?? '—' }}</div>
                            </td>
                            <td>
                                <a href="{{ route('shipping.bosta.track', ['trackingNumber' => $shipment->tracking_number]) }}"
                                    target="_blank" class="fw-bold text-primary">
                                    {{ $shipment->tracking_number }}
                                </a>
                            </td>
                            <td>
                                <span class="bosta-badge {{ $meta['badge_class'] }}">
                                    <i class="{{ $meta['icon'] }}"></i>
                                    {{ $meta['label'] }}
                                </span>
                            </td>
                            <td>{{ $shipment->current_city ?: '—' }}</td>
                            <td>{{ $shipment->estimated_delivery_date?->format('Y-m-d') ?? '—' }}</td>
                            <td>
                                @if ($shipment->cod_amount > 0)
                                    <span class="fw-semibold">{{ number_format($shipment->cod_amount, 2) }} EGP</span>
                                    @if ($shipment->cod_collected_at)
                                        <span class="badge bg-success ms-1">Collected</span>
                                    @else
                                        <span class="badge bg-warning text-dark ms-1">Pending</span>
                                    @endif
                                @else
                                    <span class="text-muted small">Prepaid</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('shipping.bosta.waybill', ['orderId' => $shipment->order_id]) }}"
                                        target="_blank" class="btn btn-xs btn-outline-primary bosta-action-btn"
                                        title="{{ labels('admin_labels.print_waybill', 'Print Waybill (PDF)') }}">
                                        <i class="bx bx-printer"></i>
                                    </a>
                                    @if ($shipment->cod_amount > 0 && !$shipment->cod_collected_at)
                                        <button type="button"
                                            class="btn btn-xs btn-outline-success bosta-action-btn js-bosta-table-post"
                                            data-url="{{ route('shipping.bosta.collect_cash', ['orderId' => $shipment->order_id]) }}"
                                            data-confirm="Mark COD cash as collected for order #{{ $shipment->order_id }}?"
                                            title="{{ labels('admin_labels.collect_cod', 'Mark COD Collected') }}">
                                            <i class="bx bx-money"></i>
                                        </button>
                                    @endif
                                    @if (!$shipment->isTerminal())
                                        <button type="button"
                                            class="btn btn-xs btn-outline-danger bosta-action-btn js-bosta-table-post"
                                            data-url="{{ route('shipping.bosta.cancel', ['orderId' => $shipment->order_id]) }}"
                                            data-confirm="Cancel shipment {{ $shipment->tracking_number }}?"
                                            title="{{ labels('admin_labels.cancel_shipment', 'Cancel Shipment') }}">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No Bosta shipments recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($shipments->hasPages())
            <div class="card-footer">
                {{ $shipments->links() }}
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

            const bulkBtn = document.getElementById('bostaBulkSubmitBtn');
            const bulkForm = document.getElementById('bostaBulkCreateForm');
            if (bulkBtn && bulkForm) {
                bulkBtn.addEventListener('click', async function() {
                    const checked = bulkForm.querySelectorAll('input[name="order_ids[]"]:checked');
                    if (checked.length === 0) {
                        notify(false, 'Select at least one order first.');
                        return;
                    }
                    const prev = bulkBtn.innerHTML;
                    bulkBtn.disabled = true;
                    bulkBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating...';
                    try {
                        const res = await fetch(bulkForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: new FormData(bulkForm)
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        notify(ok, data.message);
                        if (ok) {
                            setTimeout(() => window.location.reload(), 700);
                        }
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        bulkBtn.disabled = false;
                        bulkBtn.innerHTML = prev;
                    }
                });
            }

            document.querySelectorAll('.js-bosta-table-post').forEach(function(btn) {
                btn.addEventListener('click', async function() {
                    const confirmMsg = btn.getAttribute('data-confirm');
                    if (confirmMsg && !window.confirm(confirmMsg)) {
                        return;
                    }
                    const url = btn.getAttribute('data-url');
                    btn.disabled = true;
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        });
                        const data = await res.json();
                        const ok = res.ok && !data.error;
                        notify(ok, data.message);
                        if (ok) {
                            setTimeout(() => window.location.reload(), 650);
                        }
                    } catch (err) {
                        notify(false, err.message || 'Network error');
                    } finally {
                        btn.disabled = false;
                    }
                });
            });
        })();
    </script>
@endsection
