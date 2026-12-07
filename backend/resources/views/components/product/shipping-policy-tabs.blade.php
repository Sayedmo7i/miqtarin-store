@props([
    'product' => null,
    'shiprocketEnabled' => false,
    'shippingData' => [],
    'languageCode' => null,
    'isEdit' => false,
])

@php
    use App\Models\Zone;
    use App\Services\TranslationService;

    $showIndiaShipping = (bool) config('features.show_india_shipping', false);
    $effectiveShiprocket = $showIndiaShipping && (bool) $shiprocketEnabled;
    $lang = $languageCode ?? app()->getLocale();
    $isDigital = $isEdit && isset($product->type) && $product->type === 'digital_product';

    $zones = $isEdit && isset($product->deliverable_zones) && $product->deliverable_zones != null
        ? explode(',', $product->deliverable_zones)
        : [];
    $pickupLocation = $isEdit && !empty($product->pickup_location) ? $product->pickup_location : '';
    $shippingClass = old('shipping_class', $product->shipping_class ?? 'standard');
    $returnWindowDays = old('return_window_days', $product->return_window_days ?? '');
    $returnConditions = old('return_conditions', $product->return_conditions ?? '');
    $cancellationPolicy = old('cancellation_policy', $product->cancellation_policy ?? '');
    $allowDeposit = (bool) old('allow_deposit', $product->allow_deposit ?? false);
    $depositPercentage = old('deposit_percentage', $product->deposit_percentage ?? '');
    $isCancelableChecked = $isEdit && isset($product->is_cancelable) && $product->is_cancelable == '1';
    $fulfilledByFlextock = (bool) old('fulfilled_by_flextock', $product->fulfilled_by_flextock ?? false);
@endphp

<div class="card p-4 p-md-5 mt-4 delivery_and_shipping_settings {{ $isDigital ? 'd-none' : '' }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="mb-1 fw-bold">
                {{ labels('admin_labels.shipping_policy_payment_settings', 'Shipping, Policy & Payment Settings') }}
            </h6>
            <small class="text-muted">
                {{ labels('admin_labels.shipping_policy_payment_subtitle', 'Configure delivery rules, return/cancellation policies, and payment options.') }}
            </small>
        </div>
    </div>

    <ul class="nav nav-pills nav-fill gap-2 p-2 rounded-3 mb-4 border bg-light-subtle" id="mqProductSettingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button
                class="nav-link active d-flex align-items-center justify-content-center gap-2 fw-semibold"
                id="mq-shipping-tab-btn"
                data-bs-toggle="tab"
                data-bs-target="#mq-shipping-tab-pane"
                type="button"
                role="tab"
                aria-controls="mq-shipping-tab-pane"
                aria-selected="true"
            >
                <i class="bx bx-package"></i>
                <span>{{ labels('admin_labels.shipping_card_title', 'Shipping') }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button
                class="nav-link d-flex align-items-center justify-content-center gap-2 fw-semibold"
                id="mq-policy-tab-btn"
                data-bs-toggle="tab"
                data-bs-target="#mq-policy-tab-pane"
                type="button"
                role="tab"
                aria-controls="mq-policy-tab-pane"
                aria-selected="false"
            >
                <i class="bx bx-undo"></i>
                <span>{{ labels('admin_labels.return_cancellation_card_title', 'Return & Cancellation Policy') }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button
                class="nav-link d-flex align-items-center justify-content-center gap-2 fw-semibold"
                id="mq-payment-tab-btn"
                data-bs-toggle="tab"
                data-bs-target="#mq-payment-tab-pane"
                type="button"
                role="tab"
                aria-controls="mq-payment-tab-pane"
                aria-selected="false"
            >
                <i class="bx bx-credit-card"></i>
                <span>{{ labels('admin_labels.payment_deposit_card_title', 'Payment & Deposit') }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="mqProductSettingsTabsContent">
        {{-- Card 1: Shipping --}}
        <div class="tab-pane fade show active" id="mq-shipping-tab-pane" role="tabpanel" aria-labelledby="mq-shipping-tab-btn">
            <div class="border rounded-3 p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="deliverable_type" class="form-label fw-semibold">
                                {{ labels('admin_labels.deliverable_type', 'Deliverable Type') }}
                            </label>
                            <select class="form-select deliverable_type" name="deliverable_type" id="deliverable_type">
                                <option value="0" @selected($isEdit && $product->deliverable_type == '0')>
                                    {{ labels('admin_labels.none_option', 'None') }}
                                </option>
                                <option class="all_deliverable_type" value="1" @selected($isEdit && $product->deliverable_type == '1')>
                                    {{ labels('admin_labels.all_option', 'All') }}
                                </option>
                                <option value="2" @selected($isEdit && $product->deliverable_type == '2')>
                                    {{ labels('admin_labels.specific_lower', 'Specific') }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="deliverable_zones" class="form-label fw-semibold">
                                {{ labels('admin_labels.deliverable_zones', 'Deliverable Zones') }}
                                <span class="text-asterisks text-sm">*</span>
                            </label>
                            <select
                                name="deliverable_zones[]"
                                class="search_seller_zone form-select w-100"
                                multiple
                                id="deliverable_zones"
                                {{ $isEdit && isset($product->deliverable_type) && ($product->deliverable_type == 2 || $product->deliverable_type == 3) ? '' : 'disabled' }}
                            >
                                @if ($isEdit && isset($product->deliverable_type) && ($product->deliverable_type == 2 || $product->deliverable_type == 3))
                                    @php
                                        $zoneNames = fetchDetails(
                                            Zone::class,
                                            '',
                                            ['name', 'id', 'serviceable_city_ids', 'serviceable_zipcode_ids'],
                                            '',
                                            '',
                                            '',
                                            '',
                                            'id',
                                            $zones
                                        );
                                        foreach ($zoneNames as $zoneRow) {
                                            $zoneRow->serviceable_city_names = getCityNamesFromIds($zoneRow->serviceable_city_ids, $lang);
                                            $zoneRow->serviceable_zipcodes = getZipcodesFromIds($zoneRow->serviceable_zipcode_ids);
                                        }
                                    @endphp
                                    @foreach ($zoneNames as $row)
                                        <option value="{{ $row->id }}" {{ in_array($row->id, $zones) ? 'selected' : '' }}>
                                            ID - {{ $row->id }} | Name -
                                            {{ app(TranslationService::class)->getDynamicTranslation(Zone::class, 'name', $row->id, $lang) }}
                                            | Serviceable Cities: {{ implode(', ', $row->serviceable_city_names) }}
                                            | Serviceable Zipcodes: {{ implode(', ', $row->serviceable_zipcodes) }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value=""></option>
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="shipping_class" class="form-label fw-semibold">
                                {{ labels('admin_labels.shipping_class', 'Shipping Class') }}
                            </label>
                            <select class="form-select" name="shipping_class" id="shipping_class">
                                <option value="standard" @selected($shippingClass === 'standard')>{{ labels('admin_labels.shipping_class_standard', 'Standard Shipping') }}</option>
                                <option value="express" @selected($shippingClass === 'express')>{{ labels('admin_labels.shipping_class_express', 'Express Shipping') }}</option>
                                <option value="heavy" @selected($shippingClass === 'heavy')>{{ labels('admin_labels.shipping_class_heavy', 'Heavy / Bulky Cargo') }}</option>
                                <option value="free" @selected($shippingClass === 'free')>{{ labels('admin_labels.shipping_class_free', 'Free Shipping') }}</option>
                            </select>
                        </div>
                    </div>

                    @if (!$effectiveShiprocket)
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label for="delivery_charges" class="form-label fw-semibold">
                                    {{ labels('admin_labels.delivery_charges', 'Delivery Charges') }}
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="form-control"
                                    id="delivery_charges"
                                    name="delivery_charges"
                                    value="{{ $isEdit ? ($product->delivery_charges ?? '') : old('delivery_charges', '') }}"
                                >
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label for="minimum_free_delivery_order_qty" class="form-label fw-semibold">
                                    {{ labels('admin_labels.minimum_free_delivery_order_quantity', 'Minimum Free Delivery Order Quantity') }}
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    class="form-control"
                                    id="minimum_free_delivery_order_qty"
                                    name="minimum_free_delivery_order_qty"
                                    value="{{ $isEdit ? ($product->minimum_free_delivery_order_qty ?? '') : old('minimum_free_delivery_order_qty', '') }}"
                                >
                            </div>
                        </div>
                    @endif

                    @if ($showIndiaShipping)
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label for="pickup_location" class="form-label fw-semibold">
                                    {{ labels('admin_labels.for_standard_shipping', 'For Standard Shipping (Pickup Location)') }}
                                </label>
                                <select class="form-control form-select shiprocket_type" name="pickup_location" id="pickup_location">
                                    <option value=" ">
                                        {{ labels('admin_labels.select_pickup_location', 'Select Pickup Location') }}
                                    </option>
                                    @foreach ($shippingData as $val)
                                        <option value="{{ $val->id }}" @selected($val->id == $pickupLocation)>
                                            {{ $val->pickup_location }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="fulfilled_by_flextock" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.fulfilled_by_flextock', 'Fulfilled by Flextock') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.fulfilled_by_flextock_hint', 'Enable automatic warehouse fulfillment and inventory sync with Flextock.') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="fulfilled_by_flextock"
                                    name="fulfilled_by_flextock"
                                    {{ $fulfilledByFlextock ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Return & Cancellation Policy --}}
        <div class="tab-pane fade" id="mq-policy-tab-pane" role="tabpanel" aria-labelledby="mq-policy-tab-btn">
            <div class="border rounded-3 p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="is_returnable_switch" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.is_returnable', 'Is Returnable') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.enable_disable', 'Enable/Disable') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="is_returnable_switch"
                                    name="is_returnable"
                                    {{ $isEdit && isset($product->is_returnable) && $product->is_returnable == '1' ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="return_window_days" class="form-label fw-semibold">
                                {{ labels('admin_labels.return_window_days', 'Return Window (Days)') }}
                            </label>
                            <input
                                type="number"
                                min="0"
                                max="365"
                                class="form-control"
                                id="return_window_days"
                                name="return_window_days"
                                placeholder="14"
                                value="{{ $returnWindowDays }}"
                            >
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-group mb-0">
                            <label for="return_conditions" class="form-label fw-semibold">
                                {{ labels('admin_labels.return_conditions', 'Return Conditions') }}
                            </label>
                            <textarea
                                class="form-control"
                                id="return_conditions"
                                name="return_conditions"
                                rows="2"
                                placeholder="{{ labels('admin_labels.return_conditions_placeholder', 'e.g., Original packaging unopened within 14 days of delivery.') }}"
                            >{{ $returnConditions }}</textarea>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="is_cancelable_checkbox" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.is_cancelable', 'Is Cancelable') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.enable_disable', 'Enable/Disable') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="is_cancelable_checkbox"
                                    name="is_cancelable"
                                    {{ $isCancelableChecked ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 {{ $isCancelableChecked ? '' : 'collapse' }}" id="cancelable_till">
                        <div class="form-group mb-0">
                            <label for="cancelable_till_select" class="form-label fw-semibold">
                                {{ labels('admin_labels.till_which_status', 'Cancelable Till Which Status') }}
                            </label>
                            <select class="form-select" id="cancelable_till_select" name="cancelable_till">
                                <option value="received" @selected($isEdit && ($product->cancelable_till ?? '') === 'received')>
                                    {{ labels('admin_labels.received_option', 'Received') }}
                                </option>
                                <option value="processed" @selected($isEdit && ($product->cancelable_till ?? '') === 'processed')>
                                    {{ labels('admin_labels.processed_option', 'Processed') }}
                                </option>
                                <option value="shipped" @selected($isEdit && ($product->cancelable_till ?? '') === 'shipped')>
                                    {{ labels('admin_labels.shipped_option', 'Shipped') }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-group mb-0">
                            <label for="cancellation_policy" class="form-label fw-semibold">
                                {{ labels('admin_labels.cancellation_policy', 'Cancellation Policy Notes') }}
                            </label>
                            <textarea
                                class="form-control"
                                id="cancellation_policy"
                                name="cancellation_policy"
                                rows="2"
                                placeholder="{{ labels('admin_labels.cancellation_policy_placeholder', 'Optional custom cancellation terms for this product.') }}"
                            >{{ $cancellationPolicy }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: Payment & Deposit --}}
        <div class="tab-pane fade" id="mq-payment-tab-pane" role="tabpanel" aria-labelledby="mq-payment-tab-btn">
            <div class="border rounded-3 p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="cod_allowed_switch" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.is_cod_allowed', 'Cash on Delivery (COD) Allowed') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.enable_disable', 'Enable/Disable') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="cod_allowed_switch"
                                    name="cod_allowed"
                                    {{ $isEdit && isset($product->cod_allowed) && $product->cod_allowed == '1' ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="is_attachment_required_checkbox" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.is_attachment_required', 'Attachment Required at Checkout') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.enable_disable', 'Enable/Disable') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="is_attachment_required_checkbox"
                                    name="is_attachment_required"
                                    {{ $isEdit && isset($product->is_attachment_required) && $product->is_attachment_required == '1' ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="allow_deposit_switch" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.allow_deposit', 'Allow Partial Deposit Payment') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.allow_deposit_hint', 'Let customers reserve with an upfront deposit percentage.') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input type="hidden" name="allow_deposit" value="0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="allow_deposit_switch"
                                    name="allow_deposit"
                                    value="1"
                                    @checked($allowDeposit)
                                >
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="deposit_percentage" class="form-label fw-semibold">
                                {{ labels('admin_labels.deposit_percentage', 'Deposit Percentage (%)') }}
                            </label>
                            <input
                                type="number"
                                min="0"
                                max="100"
                                step="0.5"
                                class="form-control"
                                id="deposit_percentage"
                                name="deposit_percentage"
                                placeholder="20"
                                value="{{ $depositPercentage }}"
                            >
                        </div>
                    </div>

                    <div class="col-md-6" id="affiliate_info" style="display:none;">
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 border">
                            <div>
                                <label for="is_in_affiliate" class="form-label fw-semibold mb-0">
                                    {{ labels('admin_labels.is_in_affiliate', 'Is In Affiliate') }}
                                </label>
                                <small class="text-muted d-block">
                                    {{ labels('admin_labels.enable_disable', 'Enable/Disable') }}
                                </small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="is_in_affiliate"
                                    name="is_in_affiliate"
                                    {{ $isEdit && isset($product->is_in_affiliate) && $product->is_in_affiliate == '1' ? 'checked' : '' }}
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
