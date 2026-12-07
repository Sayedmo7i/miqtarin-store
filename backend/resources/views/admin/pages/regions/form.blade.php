@extends('admin.layout')

@section('title')
    {{ $isEdit ? labels('admin_labels.edit_region', 'Edit Store Region') : labels('admin_labels.add_region', 'Add Store Region') }}
@endsection

@section('content')
    <x-admin.breadcrumb
        title="{{ $isEdit ? labels('admin_labels.edit_region', 'Edit Store Region') : labels('admin_labels.add_region', 'Add Store Region') }}"
        subtitle="{{ labels('admin_labels.region_form_subtitle', 'Configure country/region identity, currency conversion rate, language, and shipping behavior.') }}"
        :breadcrumbs="[
            ['label' => labels('admin_labels.store_regions', 'Store Regions'), 'url' => route('admin.regions.index')],
            ['label' => $isEdit ? labels('admin_labels.edit', 'Edit') : labels('admin_labels.add_region', 'Add Region')]
        ]"
    />

    <div class="container-fluid py-3">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form
                    method="POST"
                    action="{{ $isEdit ? route('admin.regions.update', $region) : route('admin.regions.store') }}"
                >
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name_ar" class="form-label fw-semibold">
                                {{ labels('admin_labels.region_name_ar', 'Region Name (Arabic)') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="name_ar"
                                name="name_ar"
                                class="form-control"
                                dir="rtl"
                                required
                                value="{{ old('name_ar', $region->name_ar) }}"
                                placeholder="مصر"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="name_en" class="form-label fw-semibold">
                                {{ labels('admin_labels.region_name_en', 'Region Name (English)') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="name_en"
                                name="name_en"
                                class="form-control"
                                dir="ltr"
                                required
                                value="{{ old('name_en', $region->name_en) }}"
                                placeholder="Egypt"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="country_code" class="form-label fw-semibold">
                                {{ labels('admin_labels.country_code', 'Country / Region Code') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="country_code"
                                name="country_code"
                                class="form-control text-uppercase"
                                dir="ltr"
                                required
                                maxlength="16"
                                value="{{ old('country_code', $region->country_code) }}"
                                placeholder="EG, SA, DIGITAL"
                            >
                            <small class="text-muted">{{ labels('admin_labels.country_code_hint', 'ISO 3166-1 alpha-2 (EG, SA) or custom code (DIGITAL).') }}</small>
                        </div>

                        <div class="col-md-4">
                            <label for="flag_emoji" class="form-label fw-semibold">
                                {{ labels('admin_labels.flag_emoji', 'Flag / Icon Emoji') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="flag_emoji"
                                name="flag_emoji"
                                class="form-control"
                                required
                                maxlength="16"
                                value="{{ old('flag_emoji', $region->flag_emoji) }}"
                                placeholder="🇪🇬"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="default_language" class="form-label fw-semibold">
                                {{ labels('admin_labels.default_language', 'Default Language') }} <span class="text-danger">*</span>
                            </label>
                            <select id="default_language" name="default_language" class="form-select" required>
                                <option value="ar" @selected(old('default_language', $region->default_language) === 'ar')>العربية (ar)</option>
                                <option value="en" @selected(old('default_language', $region->default_language) === 'en')>English (en)</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="currency_code" class="form-label fw-semibold">
                                {{ labels('admin_labels.currency_code', 'Currency Code') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="currency_code"
                                name="currency_code"
                                class="form-control text-uppercase"
                                dir="ltr"
                                required
                                maxlength="8"
                                value="{{ old('currency_code', $region->currency_code) }}"
                                placeholder="EGP, SAR, USD"
                            >
                        </div>

                        <div class="col-md-3">
                            <label for="currency_symbol_ar" class="form-label fw-semibold">
                                {{ labels('admin_labels.currency_symbol_ar', 'Currency Symbol (Arabic)') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="currency_symbol_ar"
                                name="currency_symbol_ar"
                                class="form-control"
                                dir="rtl"
                                required
                                maxlength="16"
                                value="{{ old('currency_symbol_ar', $region->currency_symbol_ar) }}"
                                placeholder="ج.م"
                            >
                        </div>

                        <div class="col-md-3">
                            <label for="currency_symbol_en" class="form-label fw-semibold">
                                {{ labels('admin_labels.currency_symbol_en', 'Currency Symbol (English)') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="currency_symbol_en"
                                name="currency_symbol_en"
                                class="form-control"
                                dir="ltr"
                                required
                                maxlength="16"
                                value="{{ old('currency_symbol_en', $region->currency_symbol_en) }}"
                                placeholder="EGP"
                            >
                        </div>

                        <div class="col-md-3">
                            <label for="exchange_rate" class="form-label fw-semibold">
                                {{ labels('admin_labels.exchange_rate', 'Exchange Rate') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.000001"
                                min="0.000001"
                                id="exchange_rate"
                                name="exchange_rate"
                                class="form-control"
                                dir="ltr"
                                required
                                value="{{ old('exchange_rate', $region->exchange_rate) }}"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="description_ar" class="form-label fw-semibold">
                                {{ labels('admin_labels.description_ar', 'Short Description (Arabic)') }}
                            </label>
                            <input
                                type="text"
                                id="description_ar"
                                name="description_ar"
                                class="form-control"
                                dir="rtl"
                                maxlength="255"
                                value="{{ old('description_ar', $region->description_ar) }}"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="description_en" class="form-label fw-semibold">
                                {{ labels('admin_labels.description_en', 'Short Description (English)') }}
                            </label>
                            <input
                                type="text"
                                id="description_en"
                                name="description_en"
                                class="form-control"
                                dir="ltr"
                                maxlength="255"
                                value="{{ old('description_en', $region->description_en) }}"
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="sort_order" class="form-label fw-semibold">
                                {{ labels('admin_labels.sort_order', 'Sort Order') }}
                            </label>
                            <input
                                type="number"
                                id="sort_order"
                                name="sort_order"
                                min="0"
                                max="9999"
                                class="form-control"
                                value="{{ old('sort_order', $region->sort_order ?? 0) }}"
                            >
                        </div>

                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_active" value="0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="is_active"
                                    name="is_active"
                                    value="1"
                                    @checked(old('is_active', $region->is_active ?? true))
                                >
                                <label class="form-check-label fw-semibold" for="is_active">
                                    {{ labels('admin_labels.region_active', 'Region Active') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_digital_only" value="0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="is_digital_only"
                                    name="is_digital_only"
                                    value="1"
                                    @checked(old('is_digital_only', $region->is_digital_only ?? false))
                                >
                                <label class="form-check-label fw-semibold" for="is_digital_only">
                                    {{ labels('admin_labels.digital_only_region', 'Digital Only (Skip Shipping Address)') }}
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('admin.regions.index') }}" class="btn btn-outline-secondary">
                            {{ labels('admin_labels.cancel', 'Cancel') }}
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            {{ $isEdit ? labels('admin_labels.update_region', 'Update Region') : labels('admin_labels.create_region', 'Create Region') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
