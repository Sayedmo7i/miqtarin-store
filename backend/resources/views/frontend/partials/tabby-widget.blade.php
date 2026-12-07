@php
    $tabbyService = app(\App\Services\Payment\TabbyPaymentService::class);
    $tabbyConfig = $tabbyService->getConfig();
    $tabbyActive = (bool) ($tabbyConfig['enabled'] ?? false);

    $productAllowed = $productAllowedMethods ?? ($product_details->allowed_payment_methods ?? null);
    if (is_string($productAllowed)) {
        $decodedAllowed = json_decode($productAllowed, true);
        $productAllowed = is_array($decodedAllowed) ? $decodedAllowed : null;
    }
    $tabbyPermittedForProduct = !is_array($productAllowed) || empty($productAllowed) || in_array('tabby', $productAllowed, true);

    $rawPrice = (float) ($effectivePrice ?? 0);
    if ($rawPrice <= 0 && isset($product_details)) {
        $variantPrice = (float) ($product_details->variants[0]['special_price'] ?? 0);
        if ($variantPrice <= 0) {
            $variantPrice = (float) ($product_details->variants[0]['price'] ?? ($product_details->min_max_price['special_min_price'] ?? ($product_details->min_max_price['min_price'] ?? 0)));
        }
        $rawPrice = $variantPrice;
    }

    $displayPrice = (float) app(\App\Services\CurrencyService::class)->currentCurrencyPrice($rawPrice);
    $installmentAmount = $tabbyService->calculateInstallment($displayPrice);
    $currencyLabel = $tabbyConfig['currency'] ?? 'SAR';
    $isRtl = str_starts_with((string) app()->getLocale(), 'ar');
@endphp

@if ($tabbyActive && $tabbyPermittedForProduct && $installmentAmount > 0)
    <div class="mq-bnpl-widget mq-bnpl-tabby" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" style="
        border: 1px solid #E2E8F0;
        border-inline-start: 4px solid var(--pine, #0F4C3A);
        border-radius: 8px;
        padding: 12px 16px;
        margin-block: 8px;
        background: var(--surface, #FFFFFF);
        color: var(--ink, #1F2937);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-family: {{ $isRtl ? "'Tajawal', 'Cairo', sans-serif" : "'Inter', sans-serif" }};
        letter-spacing: 0;
        font-feature-settings: 'liga' 1, 'calt' 1;
    ">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <span style="
                display:inline-flex;align-items:center;justify-content:center;
                padding:4px 10px;border-radius:6px;
                background:#0F4C3A;color:#FFFFFF;font-weight:700;font-size:12px;flex-shrink:0;
            ">tabby</span>
            <span style="font-size:14px;font-weight:500;line-height:1.4;">
                @if ($isRtl)
                    {{ __('قسمها على 4 دفعات شهرية بدون فوائد بقيمة') }}
                    <strong style="color:#16A34A;">{{ number_format($installmentAmount, 2) }} {{ $currencyLabel }}</strong>
                @else
                    {{ __('Pay in 4 interest-free installments of') }}
                    <strong style="color:#16A34A;">{{ number_format($installmentAmount, 2) }} {{ $currencyLabel }}</strong>
                    {{ __('with Tabby') }}
                @endif
            </span>
        </div>
        <span style="font-size:12px;font-weight:600;color:#B45309;white-space:nowrap;">0% {{ $isRtl ? 'فوائد' : 'Interest' }}</span>
    </div>
@endif
