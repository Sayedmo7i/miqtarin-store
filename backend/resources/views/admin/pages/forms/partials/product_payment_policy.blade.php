@php
    $productObj = $product ?? null;
    $manualMethods = \App\Models\PaymentMethod::query()->ordered()->get();
    $selectedAllowed = $productObj?->allowed_payment_methods;
    if (is_string($selectedAllowed)) {
        $selectedAllowed = json_decode($selectedAllowed, true);
    }
    $selectedAllowed = is_array($selectedAllowed) ? $selectedAllowed : [];

    $standardMethods = [
        'cod' => labels('admin_labels.cash_on_delivery', 'Cash on Delivery (COD)'),
        'tabby' => labels('admin_labels.tabby', 'Tabby (BNPL)'),
        'tamara' => labels('admin_labels.tamara', 'Tamara (BNPL)'),
        'stripe' => labels('admin_labels.stripe', 'Stripe / Cards'),
        'paypal' => labels('admin_labels.paypal', 'PayPal'),
        'razorpay' => labels('admin_labels.razorpay', 'Razorpay'),
        'paystack' => labels('admin_labels.paystack', 'Paystack'),
        'phonepe' => labels('admin_labels.phonepe', 'PhonePe'),
        'direct_bank_transfer' => labels('admin_labels.direct_bank_transfer', 'Direct Bank Transfer'),
        'wallet' => labels('admin_labels.wallet', 'Wallet Balance'),
    ];
@endphp

<div class="col-md-12 mt-4">
    <div class="card border shadow-none" style="border-color: #E2E8F0 !important; border-radius: 12px;">
        <div class="card-header d-flex justify-content-between align-items-center py-3"
            style="background: rgba(15, 76, 58, 0.05); border-bottom: 1px solid #E2E8F0;">
            <div class="d-flex align-items-center gap-2">
                <i class='bx bx-shield-quarter text-success fs-5'></i>
                <h6 class="mb-0 fw-semibold">{{ labels('admin_labels.payment_policy_and_deposit', 'Payment Policy & Deposit (Earnest Money)') }}</h6>
            </div>
            <span class="badge bg-success-subtle text-success">{{ labels('admin_labels.per_product_policy', 'Per-Product Rules') }}</span>
        </div>
        <div class="card-body pt-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input js-policy-online-only" type="checkbox" id="policy_online_only"
                            name="online_only" value="1"
                            {{ old('online_only', $productObj?->online_only) ? 'checked' : '' }} />
                        <label class="form-check-label fw-medium" for="policy_online_only">
                            {{ labels('admin_labels.online_payment_only', 'Online Payment Only (Disable COD & Offline)') }}
                        </label>
                    </div>
                    <small class="text-muted d-block mt-1">
                        {{ labels('admin_labels.online_only_help', 'When enabled, checkout disables Cash on Delivery and offline channels for this item.') }}
                    </small>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch">
                        <input class="form-check-input js-policy-requires-deposit" type="checkbox" id="policy_requires_deposit"
                            name="requires_deposit" value="1"
                            {{ old('requires_deposit', $productObj?->requires_deposit) ? 'checked' : '' }} />
                        <label class="form-check-label fw-medium" for="policy_requires_deposit">
                            {{ labels('admin_labels.requires_deposit', 'Requires Deposit / Earnest Money') }}
                        </label>
                    </div>
                    <small class="text-muted d-block mt-1">
                        {{ labels('admin_labels.requires_deposit_help', 'Requires an online deposit before confirming COD orders containing this item.') }}
                    </small>
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-medium">{{ labels('admin_labels.allowed_payment_methods', 'Allowed Payment Methods (Leave unchecked to allow all active methods)') }}</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($standardMethods as $code => $label)
                            <label class="border rounded px-3 py-2 d-inline-flex align-items-center gap-2 bg-light-subtle" style="cursor:pointer; border-radius:8px;">
                                <input type="checkbox" class="form-check-input mt-0" name="allowed_payment_methods[]"
                                    value="{{ $code }}"
                                    {{ in_array($code, $selectedAllowed, true) ? 'checked' : '' }} />
                                <span class="small">{{ $label }}</span>
                            </label>
                        @endforeach
                        @foreach ($manualMethods as $manualMethod)
                            @php $mCode = 'manual_' . $manualMethod->id; @endphp
                            <label class="border rounded px-3 py-2 d-inline-flex align-items-center gap-2 bg-light-subtle" style="cursor:pointer; border-radius:8px;">
                                <input type="checkbox" class="form-check-input mt-0" name="allowed_payment_methods[]"
                                    value="{{ $mCode }}"
                                    {{ in_array($mCode, $selectedAllowed, true) ? 'checked' : '' }} />
                                <span class="small">{{ $manualMethod->localizedName() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="col-12 js-deposit-fields" style="{{ old('requires_deposit', $productObj?->requires_deposit) ? '' : 'display:none;' }}">
                    <div class="row g-3 p-3 rounded border" style="background: rgba(246, 198, 103, 0.08);">
                        <div class="col-md-4">
                            <label class="form-label" for="deposit_type">{{ labels('admin_labels.deposit_type', 'Deposit Type') }}</label>
                            <select class="form-select" id="deposit_type" name="deposit_type">
                                <option value="fixed" {{ old('deposit_type', $productObj?->deposit_type ?? 'fixed') === 'fixed' ? 'selected' : '' }}>
                                    {{ labels('admin_labels.fixed_amount', 'Fixed Amount') }}
                                </option>
                                <option value="percentage" {{ old('deposit_type', $productObj?->deposit_type) === 'percentage' ? 'selected' : '' }}>
                                    {{ labels('admin_labels.percentage', 'Percentage (%)') }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="deposit_amount">{{ labels('admin_labels.deposit_amount', 'Deposit Amount / %') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="deposit_amount" name="deposit_amount"
                                value="{{ old('deposit_amount', $productObj?->deposit_amount ?? 0) }}" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deposit_note_ar">{{ labels('admin_labels.deposit_note_ar', 'Deposit Note (Arabic)') }}</label>
                            <input type="text" class="form-control" dir="rtl" id="deposit_note_ar" name="deposit_note_ar"
                                value="{{ old('deposit_note_ar', $productObj?->deposit_note_ar) }}"
                                placeholder="مثال: يتطلب هذا المنتج دفع عربون قبل الشحن" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="deposit_note_en">{{ labels('admin_labels.deposit_note_en', 'Deposit Note (English)') }}</label>
                            <input type="text" class="form-control" dir="ltr" id="deposit_note_en" name="deposit_note_en"
                                value="{{ old('deposit_note_en', $productObj?->deposit_note_en) }}"
                                placeholder="e.g. This custom item requires an upfront deposit" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const toggle = document.getElementById('policy_requires_deposit');
        const box = document.querySelector('.js-deposit-fields');
        if (toggle && box) {
            toggle.addEventListener('change', function () {
                box.style.display = this.checked ? '' : 'none';
            });
        }
    })();
</script>
