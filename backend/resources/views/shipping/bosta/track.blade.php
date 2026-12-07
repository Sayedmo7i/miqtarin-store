@php
    $isRtl = session('is_rtl') == 1;
    $locale = app()->getLocale() ?: ($isRtl ? 'ar' : 'en');
    $events = array_reverse($tracking['events'] ?? ($shipment?->webhook_events ?? []));
    $status = $tracking['status'] ?? ($shipment?->status ?? 'pending');
    $steps = [
        ['key' => 'pending', 'label' => 'Order Confirmed', 'icon' => 'bx-receipt'],
        ['key' => 'picked_up', 'label' => 'Picked Up by Bosta', 'icon' => 'bx-package'],
        ['key' => 'in_transit', 'label' => 'In Transit', 'icon' => 'bxs-truck'],
        ['key' => 'delivered', 'label' => 'Delivered', 'icon' => 'bx-check-circle'],
    ];
    $rankMap = [
        'pending' => 0,
        'picked_up' => 1,
        'in_transit' => 2,
        'delivered' => 3,
        'returned' => -1,
        'cancelled' => -1,
    ];
    $currentRank = $rankMap[$status] ?? 0;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ labels('front_messages.bosta_live_tracking', 'Live Bosta Tracking') }} — {{ $tracking['tracking_number'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/boxicons/css/boxicons.min.css') }}">
    <style>
        :root {
            --mq-pine: #0F4C3A;
            --mq-emerald: #22C55E;
            --mq-surface: #FFFFFF;
            --mq-bg: #F6F9F7;
            --mq-ink: #0F172A;
            --mq-muted: #64748B;
            --mq-border: rgba(15, 76, 58, 0.12);
        }
        [data-theme="dark"] {
            --mq-surface: #111827;
            --mq-bg: #0B1210;
            --mq-ink: #F8FAFC;
            --mq-muted: #94A3B8;
            --mq-border: rgba(255, 255, 255, 0.12);
        }
        body {
            background: var(--mq-bg);
            color: var(--mq-ink);
            font-family: {{ $isRtl ? "'Tajawal', 'Inter', sans-serif" : "'Inter', 'Tajawal', sans-serif" }};
            min-height: 100vh;
            font-feature-settings: "liga" 1, "calt" 1;
        }
        [dir="rtl"] * { letter-spacing: 0 !important; }
        .mq-track-card {
            background: var(--mq-surface);
            border: 1px solid var(--mq-border);
            border-radius: 16px;
            box-shadow: 0 12px 32px -12px rgba(15, 76, 58, 0.14);
        }
        .mq-stepper {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (max-width: 640px) {
            .mq-stepper { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .mq-step {
            padding: 0.9rem;
            border-radius: 12px;
            border: 1px solid var(--mq-border);
            background: rgba(15, 76, 58, 0.03);
            text-align: center;
        }
        .mq-step.is-done {
            border-color: rgba(34, 197, 94, 0.45);
            background: rgba(34, 197, 94, 0.1);
        }
        .mq-step-icon {
            width: 38px;
            height: 38px;
            border-radius: 9999px;
            margin: 0 auto 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(15, 76, 58, 0.1);
            color: var(--mq-pine);
            font-size: 1.2rem;
        }
        .mq-step.is-done .mq-step-icon {
            background: var(--mq-pine);
            color: #FFFFFF;
        }
        .mq-timeline {
            list-style: none;
            margin: 0;
            padding-inline-start: 1.5rem;
            position: relative;
        }
        .mq-timeline::before {
            content: "";
            position: absolute;
            inset-inline-start: 0.45rem;
            top: 0.4rem;
            bottom: 0.4rem;
            width: 2px;
            background: rgba(15, 76, 58, 0.22);
        }
        .mq-timeline li {
            position: relative;
            padding-bottom: 1.15rem;
        }
        .mq-timeline li:last-child { padding-bottom: 0; }
        .mq-timeline-dot {
            position: absolute;
            inset-inline-start: -1.35rem;
            top: 0.25rem;
            width: 0.72rem;
            height: 0.72rem;
            border-radius: 9999px;
            background: var(--mq-pine);
            border: 2px solid var(--mq-surface);
            box-shadow: 0 0 0 2px rgba(15, 76, 58, 0.22);
        }
        .mq-timeline li:first-child .mq-timeline-dot {
            background: var(--mq-emerald);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.28);
        }
        .btn-mq-primary {
            background: var(--mq-pine);
            border-color: var(--mq-pine);
            color: #FFFFFF;
        }
        .btn-mq-primary:hover {
            background: #0A3528;
            border-color: #0A3528;
            color: #FFFFFF;
        }
        .btn-mq-primary:focus-visible {
            outline: 2px solid var(--mq-emerald);
            outline-offset: 2px;
        }
    </style>
    <script>
        (function() {
            try {
                var t = localStorage.getItem('muqtarin_storefront_theme') || localStorage.getItem('muqtarin_admin_theme') || 'light';
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) {}
        })();
    </script>
</head>
<body>
    <div class="container py-5" style="max-width: 860px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <a href="{{ url('/') }}" class="text-decoration-none fw-bold fs-5" style="color: var(--mq-pine);">
                <i class="bx bxs-store me-1"></i>MUQTARIN Store · مقترن ستور
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('shipping.bosta.track', ['trackingNumber' => $tracking['tracking_number'], 'refresh' => 1]) }}"
                    class="btn btn-sm btn-mq-primary">
                    <i class="bx bx-refresh me-1"></i>{{ labels('front_messages.refresh_tracking', 'Refresh Status') }}
                </a>
            </div>
        </div>

        @if (!empty($refreshError))
            <div class="alert alert-warning small mb-4">
                {{ $refreshError }}
            </div>
        @endif

        <div class="mq-track-card p-4 mb-4">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
                <div>
                    <div class="small text-uppercase fw-semibold" style="color: var(--mq-muted);">
                        {{ labels('front_messages.bosta_live_tracking', 'Live Bosta Tracking') }}
                    </div>
                    <h1 class="h3 fw-bold mt-1 mb-1">{{ $tracking['tracking_number'] }}</h1>
                    @if ($shipment?->order_id)
                        <div class="small" style="color: var(--mq-muted);">
                            Order #{{ $shipment->order_id }}
                        </div>
                    @endif
                </div>
                <span class="badge rounded-pill px-3 py-2 fs-6"
                    style="background: rgba(15, 76, 58, 0.12); color: var(--mq-pine);">
                    <i class="bx {{ str_replace('bx ', '', $statusMeta['icon'] ?? 'bx-package') }} me-1"></i>
                    {{ $statusMeta['label'] ?? ucfirst(str_replace('_', ' ', $status)) }}
                </span>
            </div>

            <div class="mq-stepper mb-4">
                @foreach ($steps as $idx => $step)
                    <div class="mq-step {{ $currentRank >= $idx ? 'is-done' : '' }}">
                        <div class="mq-step-icon">
                            <i class="bx {{ $step['icon'] }}"></i>
                        </div>
                        <div class="small fw-semibold">{{ $step['label'] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="row g-3 pt-3 border-top" style="border-color: var(--mq-border) !important;">
                <div class="col-md-4">
                    <div class="small" style="color: var(--mq-muted);">{{ labels('front_messages.current_city', 'Current City') }}</div>
                    <div class="fw-bold">{{ $tracking['current_city'] ?? '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="small" style="color: var(--mq-muted);">{{ labels('front_messages.estimated_delivery', 'Estimated Delivery') }}</div>
                    <div class="fw-bold">{{ $tracking['estimated_delivery_date'] ?? '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="small" style="color: var(--mq-muted);">{{ labels('front_messages.cod_amount', 'Cash on Delivery') }}</div>
                    @if (($tracking['cod_amount'] ?? 0) > 0)
                        <div class="fw-bold">
                            {{ number_format((float) $tracking['cod_amount'], 2) }} EGP
                            <span class="badge {{ !empty($tracking['cod_collected']) ? 'bg-success' : 'bg-warning text-dark' }} ms-1">
                                {{ !empty($tracking['cod_collected']) ? labels('front_messages.cod_collected', 'Collected') : labels('front_messages.cod_due_on_delivery', 'Due on Delivery') }}
                            </span>
                        </div>
                    @else
                        <div class="fw-bold">Prepaid</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mq-track-card p-4">
            <h2 class="h5 fw-bold mb-3">
                <i class="bx bx-time-five me-1" style="color: var(--mq-pine);"></i>
                {{ labels('front_messages.shipment_timeline', 'Shipment Timeline') }}
            </h2>
            @if (!empty($events))
                <ul class="mq-timeline">
                    @foreach ($events as $event)
                        <li>
                            <span class="mq-timeline-dot"></span>
                            <div class="fw-semibold">{{ $event['status_label'] ?? $event['status'] ?? 'Status Update' }}</div>
                            <div class="small" style="color: var(--mq-muted);">
                                {{ $event['city'] ?? 'Egypt' }}
                                @if (!empty($event['timestamp']))
                                    · {{ $event['timestamp'] }}
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small mb-0" style="color: var(--mq-muted);">
                    {{ labels('front_messages.no_tracking_events_yet', 'Your shipment has been registered and is awaiting courier scan.') }}
                </p>
            @endif
        </div>
    </div>
</body>
</html>
