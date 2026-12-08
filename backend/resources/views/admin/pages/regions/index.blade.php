@extends('admin.layout')

@section('title')
    {{ labels('admin_labels.store_regions', 'Store Regions') }}
@endsection

@section('content')
    <x-admin.breadcrumb
        title="{{ labels('admin_labels.store_regions', 'Store Regions') }}"
        subtitle="{{ labels('admin_labels.manage_store_regions_subtitle', 'Manage regional storefronts, currencies, exchange rates, and product visibility.') }}"
        :breadcrumbs="[['label' => labels('admin_labels.store_regions', 'Store Regions')]]"
    />

    <div class="container-fluid py-3">
        @if (session('message'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('message') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
                <form method="GET" action="{{ route('admin.regions.index') }}" class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 420px;">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="{{ labels('admin_labels.search_regions_placeholder', 'Search by name, country code, or currency...') }}"
                        >
                        <button type="submit" class="btn btn-outline-secondary">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </form>

                <a href="{{ route('admin.regions.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bx bx-plus"></i>
                    <span>{{ labels('admin_labels.add_region', 'Add Region') }}</span>
                </a>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">{{ labels('admin_labels.region', 'Region') }}</th>
                                <th>{{ labels('admin_labels.country_code', 'Code') }}</th>
                                <th>{{ labels('admin_labels.currency', 'Currency') }}</th>
                                <th>{{ labels('admin_labels.exchange_rate', 'Exchange Rate') }}</th>
                                <th>{{ labels('admin_labels.default_language', 'Language') }}</th>
                                <th>{{ labels('admin_labels.mode', 'Type') }}</th>
                                <th>{{ labels('admin_labels.status', 'Status') }}</th>
                                <th class="text-end pe-4">{{ labels('admin_labels.actions', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($regions as $region)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fs-4" aria-hidden="true">{{ $region->flag_emoji }}</span>
                                            <div>
                                                <div class="fw-semibold">{{ $region->name_ar }}</div>
                                                <small class="text-muted">{{ $region->name_en }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border fw-semibold">{{ $region->country_code }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $region->currency_code }}</span>
                                        <small class="text-muted d-block">{{ $region->currency_symbol_ar }} / {{ $region->currency_symbol_en }}</small>
                                    </td>
                                    <td>
                                        <code>{{ number_format((float) $region->exchange_rate, 4) }}</code>
                                    </td>
                                    <td>
                                        <span class="text-uppercase small fw-semibold">{{ $region->default_language }}</span>
                                    </td>
                                    <td>
                                        @if ($region->is_digital_only)
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                {{ labels('admin_labels.digital_only_no_shipping', 'Digital Only') }}
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                {{ labels('admin_labels.physical_and_digital', 'Full Store') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.regions.toggle_status', $region) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $region->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                                {{ $region->is_active ? labels('admin_labels.active', 'Active') : labels('admin_labels.inactive', 'Inactive') }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <a
                                                href="{{ route('admin.regions.products', $region) }}"
                                                class="btn btn-sm btn-outline-primary"
                                                title="{{ labels('admin_labels.manage_regional_products', 'Manage Regional Products & Prices') }}"
                                            >
                                                <i class="bx bx-package"></i>
                                                <span class="d-none d-lg-inline ms-1">
                                                    {{ labels('admin_labels.products', 'Products') }}
                                                    @if (($region->price_overrides_count ?? 0) > 0 || ($region->hidden_products_count ?? 0) > 0)
                                                        <span class="badge bg-primary ms-1">{{ ($region->price_overrides_count ?? 0) + ($region->hidden_products_count ?? 0) }}</span>
                                                    @endif
                                                </span>
                                            </a>
                                            <a
                                                href="{{ route('admin.regions.edit', $region) }}"
                                                class="btn btn-sm btn-outline-secondary"
                                                title="{{ labels('admin_labels.edit', 'Edit') }}"
                                            >
                                                <i class="bx bx-edit-alt"></i>
                                            </a>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.regions.destroy', $region) }}"
                                                class="d-inline"
                                                onsubmit="return confirm('{{ labels('admin_labels.confirm_delete_region', 'Are you sure you want to delete this region?') }}');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ labels('admin_labels.delete', 'Delete') }}">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        {{ labels('admin_labels.no_regions_found', 'No store regions configured yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
