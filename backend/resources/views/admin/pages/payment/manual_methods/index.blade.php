@extends('admin/layout')
@section('title')
    {{ labels('admin_labels.manual_payment_methods', 'Custom Manual Payment Methods') }}
@endsection
@section('content')
    <x-admin.breadcrumb
        :title="labels('admin_labels.manual_payment_methods', 'Custom Manual / Offline Payment Methods')"
        :subtitle="labels('admin_labels.manual_payment_methods_subtitle', 'Configure Vodafone Cash, InstaPay, Bank Transfers, QR wallets, and offline payment channels')"
        :breadcrumbs="[
            ['label' => labels('admin_labels.settings', 'Settings'), 'url' => route('settings.index')],
            ['label' => labels('admin_labels.payment_methods', 'Payment Methods'), 'url' => route('payment_settings')],
            ['label' => labels('admin_labels.manual_payment_methods', 'Manual Payment Methods')],
        ]"
    />

    <style>
        .mq-pm-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 16px;
        }
        .mq-pm-card {
            background: var(--surface, #FFFFFF);
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .mq-pm-card:hover {
            transform: translateY(-2px);
        }
        .mq-pm-card.dragging {
            opacity: 0.65;
            border-color: #0F4C3A;
        }
        .mq-pm-handle {
            cursor: grab;
            min-width: 44px;
            min-height: 44px;
            border-radius: 8px;
            border: 1px dashed #CBD5E1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748B;
        }
        .mq-pm-btn {
            min-height: 44px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .mq-pm-btn-pine {
            background-color: #0F4C3A;
            border-color: #0F4C3A;
            color: #FFFFFF;
        }
        .mq-pm-btn-pine:hover {
            background-color: #0A3528;
            border-color: #0A3528;
            color: #FFFFFF;
        }
        [data-bs-theme="dark"] .mq-pm-card {
            background: #1F2937;
            border-color: #334155;
            color: #F8FAFC;
        }
        @media (prefers-reduced-motion: reduce) {
            .mq-pm-card { transition: none; }
            .mq-pm-card:hover { transform: none; }
        }
    </style>

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-1">{{ labels('admin_labels.manual_payment_methods_list', 'Configured Manual & Offline Methods') }}</h5>
                <p class="text-muted mb-0 small">
                    {{ labels('admin_labels.drag_to_reorder_hint', 'Drag cards to reorder checkout display priority or use the arrow buttons.') }}
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('payment_settings') }}" class="btn btn-outline-secondary mq-pm-btn">
                    <i class='bx bx-arrow-back'></i>
                    <span>{{ labels('admin_labels.payment_settings', 'Gateway Settings') }}</span>
                </a>
                <a href="{{ route('admin.manual_payment_methods.create') }}" class="btn mq-pm-btn mq-pm-btn-pine">
                    <i class='bx bx-plus'></i>
                    <span>{{ labels('admin_labels.add_manual_payment_method', 'Add Payment Method') }}</span>
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($methods->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <img src="/assets/brand/icon.svg" alt="MUQTARIN Store" style="width:48px;height:48px;" class="mb-3" />
                <h5 class="mb-2">{{ labels('admin_labels.no_manual_methods', 'No custom manual payment methods configured yet') }}</h5>
                <p class="text-muted mb-4">
                    {{ labels('admin_labels.no_manual_methods_desc', 'Add InstaPay, Vodafone Cash, Orange Cash, Bank Transfer, or QR wallet channels.') }}
                </p>
                <a href="{{ route('admin.manual_payment_methods.create') }}" class="btn mq-pm-btn mq-pm-btn-pine">
                    <i class='bx bx-plus'></i>
                    <span>{{ labels('admin_labels.add_first_method', 'Create First Method') }}</span>
                </a>
            </div>
        </div>
    @else
        <div class="mq-pm-grid" id="manual-methods-grid">
            @foreach ($methods as $method)
                <div class="mq-pm-card" draggable="true" data-id="{{ $method->id }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="mq-pm-handle" title="{{ labels('admin_labels.drag_to_reorder', 'Drag to reorder') }}">
                                <i class='bx bx-grid-vertical fs-5'></i>
                            </span>
                            <img src="{{ $method->icon_url ?: '/assets/brand/icon.svg' }}"
                                onerror="this.src='/assets/img/default_full_logo.png'"
                                alt="{{ $method->name_en }}"
                                style="width:48px;height:48px;object-fit:contain;border-radius:8px;border:1px solid #E2E8F0;background:#F8FAFC;padding:4px;" />
                            <div class="min-w-0">
                                <h6 class="mb-0 text-truncate">{{ $method->name_ar }}</h6>
                                <div class="small text-muted text-truncate">{{ $method->name_en }}</div>
                            </div>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input js-toggle-method" type="checkbox"
                                data-url="{{ route('admin.manual_payment_methods.toggle', $method) }}"
                                {{ $method->is_active ? 'checked' : '' }}
                                aria-label="Toggle {{ $method->name_en }}" />
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge {{ $method->type === 'offline' ? 'bg-secondary' : 'bg-success' }}">
                            {{ strtoupper($method->type) }}
                        </span>
                        @if ($method->requires_reference_number)
                            <span class="badge bg-info text-dark">{{ labels('admin_labels.requires_reference', 'Ref # Required') }}</span>
                        @endif
                        @if ($method->requires_receipt_upload)
                            <span class="badge bg-warning text-dark">{{ labels('admin_labels.requires_receipt', 'Receipt Required') }}</span>
                        @endif
                        @if ($method->qr_code_url)
                            <span class="badge bg-light text-dark border"><i class='bx bx-qr me-1'></i>QR</span>
                        @endif
                    </div>

                    @if ($method->instructions_ar || $method->instructions_en)
                        <p class="small text-muted mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                            {{ $method->localizedInstructions() }}
                        </p>
                    @endif

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm btn-outline-secondary js-move-up" title="Move Up">
                                <i class='bx bx-chevron-up'></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary js-move-down" title="Move Down">
                                <i class='bx bx-chevron-down'></i>
                            </button>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.manual_payment_methods.edit', $method) }}"
                                class="btn btn-sm btn-outline-primary px-3">
                                <i class='bx bx-edit'></i> {{ labels('admin_labels.edit', 'Edit') }}
                            </a>
                            <form action="{{ route('admin.manual_payment_methods.destroy', $method) }}" method="POST"
                                onsubmit="return confirm('{{ labels('admin_labels.confirm_delete', 'Delete this payment method?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger px-3">
                                    <i class='bx bx-trash'></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const grid = document.getElementById('manual-methods-grid');

            document.querySelectorAll('.js-toggle-method').forEach((checkbox) => {
                checkbox.addEventListener('change', async function () {
                    const url = this.dataset.url;
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                        if (!res.ok) throw new Error('Toggle failed');
                    } catch (e) {
                        this.checked = !this.checked;
                    }
                });
            });

            if (!grid) return;

            let draggedCard = null;

            async function persistOrder() {
                const order = Array.from(grid.querySelectorAll('.mq-pm-card')).map((el) => parseInt(el.dataset.id, 10));
                await fetch('{{ route('admin.manual_payment_methods.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ order }),
                });
            }

            grid.querySelectorAll('.mq-pm-card').forEach((card) => {
                card.addEventListener('dragstart', () => {
                    draggedCard = card;
                    card.classList.add('dragging');
                });
                card.addEventListener('dragend', () => {
                    card.classList.remove('dragging');
                    draggedCard = null;
                    persistOrder();
                });
                card.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    if (!draggedCard || draggedCard === card) return;
                    const rect = card.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > rect.height / 2;
                    grid.insertBefore(draggedCard, after ? card.nextSibling : card);
                });

                card.querySelector('.js-move-up')?.addEventListener('click', () => {
                    if (card.previousElementSibling) {
                        grid.insertBefore(card, card.previousElementSibling);
                        persistOrder();
                    }
                });
                card.querySelector('.js-move-down')?.addEventListener('click', () => {
                    if (card.nextElementSibling) {
                        grid.insertBefore(card.nextElementSibling, card);
                        persistOrder();
                    }
                });
            });
        });
    </script>
@endsection
