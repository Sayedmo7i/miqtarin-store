@extends('admin.layout')

@section('title')
    {{ labels('admin_labels.regional_products', 'Regional Products') }} — {{ $region->localizedName() }}
@endsection

@section('content')
    <x-admin.breadcrumb
        title="{{ $region->flag_emoji }} {{ $region->localizedName() }} — {{ labels('admin_labels.regional_products', 'Regional Products & Pricing') }}"
        subtitle="{{ labels('admin_labels.regional_products_subtitle', 'Toggle product visibility and set custom price overrides for this region. Leave price blank to auto-convert using the exchange rate.') }}"
        :breadcrumbs="[
            ['label' => labels('admin_labels.store_regions', 'Store Regions'), 'url' => route('admin.regions.index')],
            ['label' => $region->localizedName()]
        ]"
    />

    <div class="container-fluid py-3">
        @if (session('message'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('message') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
                <form method="GET" action="{{ route('admin.regions.products', $region) }}" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 420px;">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="{{ labels('admin_labels.search_products', 'Search products by name, slug, or SKU...') }}"
                        >
                        <button type="submit" class="btn btn-outline-secondary">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </form>

                <div class="d-flex align-items-center gap-2 text-muted small">
                    <span>{{ labels('admin_labels.currency', 'Currency') }}: <strong>{{ $region->currency_code }} ({{ $region->localizedCurrencySymbol() }})</strong></span>
                    <span>•</span>
                    <span>{{ labels('admin_labels.exchange_rate', 'Rate') }}: <code>{{ number_format((float) $region->exchange_rate, 4) }}</code></span>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.regions.products.update', $region) }}">
                @csrf
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">{{ labels('admin_labels.product', 'Product') }}</th>
                                    <th>{{ labels('admin_labels.base_price', 'Base Price') }}</th>
                                    <th>{{ labels('admin_labels.visible_in_region', 'Visible') }}</th>
                                    <th style="width: 200px;">{{ labels('admin_labels.price_override', 'Price Override') }} ({{ $region->currency_code }})</th>
                                    <th style="width: 200px;" class="pe-4">{{ labels('admin_labels.special_price_override', 'Special Price Override') }} ({{ $region->currency_code }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($products as $index => $product)
                                    @php
                                        $setting = $product->regionSettings->first();
                                        $isVisible = $setting ? (bool) $setting->is_visible : true;
                                        $basePrice = $product->firstVariant->price ?? 0;
                                        $decodedName = json_decode($product->name, true);
                                        $displayName = is_array($decodedName)
                                            ? ($decodedName[app()->getLocale()] ?? $decodedName['en'] ?? reset($decodedName))
                                            : $product->name;
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $product->id }}">
                                            <div class="fw-semibold">{{ $displayName }}</div>
                                            <small class="text-muted">#{{ $product->id }} • {{ $product->type }}</small>
                                        </td>
                                        <td>
                                            <code>{{ number_format((float) $basePrice, 2) }}</code>
                                        </td>
                                        <td>
                                            <div class="form-check form-switch">
                                                <input type="hidden" name="items[{{ $index }}][is_visible]" value="0">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    role="switch"
                                                    name="items[{{ $index }}][is_visible]"
                                                    value="1"
                                                    @checked($isVisible)
                                                >
                                            </div>
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                name="items[{{ $index }}][price_override]"
                                                class="form-control form-control-sm"
                                                dir="ltr"
                                                placeholder="{{ labels('admin_labels.auto_convert', 'Auto') }}"
                                                value="{{ $setting?->price_override }}"
                                            >
                                        </td>
                                        <td class="pe-4">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                name="items[{{ $index }}][special_price_override]"
                                                class="form-control form-control-sm"
                                                dir="ltr"
                                                placeholder="{{ labels('admin_labels.auto_convert', 'Auto') }}"
                                                value="{{ $setting?->special_price_override }}"
                                            >
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            {{ labels('admin_labels.no_products_found', 'No products found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
                    <div>
                        {{ $products->links() }}
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.regions.index') }}" class="btn btn-outline-secondary">
                            {{ labels('admin_labels.back', 'Back') }}
                        </a>
                        @if ($products->count() > 0)
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i>
                                {{ labels('admin_labels.save_changes', 'Save Changes') }}
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
