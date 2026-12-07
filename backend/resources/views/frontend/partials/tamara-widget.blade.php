@php
    $tamaraService = app(\App\Services\Payment\TamaraPaymentService::class);
    $tamaraConfig = $tamaraService->getConfig();
    $tamaraActive = (bool) ($tamaraConfig['enabled'] ?? false);

    $productAllowed = $productAllowedMethods ?? ($product_details->allowed_payment_methods ?? null);
    if (is_string($productAllowed)) {
        $decodedAllowed = json_decode($productAllowed, true);
        $productAllowed = is_array($decodedAllowed) ? $decodedAllowed : null;
    }
    $tamaraPermittedForProduct = !is_array($productAllowed) || empty($productAllowed) || in_array('tamara', $productAllowed, true);

    $rawPrice = (float) ($effectivePrice ?? 0);
    if ($rawPrice <= 0 && isset($product_details)) {
        $variantPrice = (float) ($product_details->variants[0]['special_price'] ?? 0);
        if ($variantPrice <= 0) {
            $variantPrice = (float) ($product_details->variants[0]['price'] ?? ($product_details->min_max_price['special_min_price'] ?? ($product_details->min_max_price['min_price'] ?? 0)));
        }
        $rawPrice = $variantPrice;
    }

    $displayPrice = (float) app(\App\Services\CurrencyService::class)->currentCurrencyPrice($rawPrice);
    $installmentAmount = $tamaraService->calculateInstallment($displayPrice);
    $currencyLabel = $tamaraConfig['currency'] ?? 'SAR';
    $isRtl = str_starts_with((string) app()->getLocale(), 'ar');
@endphp

@if ($tamaraActive && $tamaraPermittedForProduct && $installmentAmount > 0)
    <div class="mq-bnpl-widget mq-bnpl-tamara" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" style="
        border: 1px solid #E2E8F0;
        border-inline-start: 4px solid #F6C667;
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
                background:#1F2937;color:#F6C667;font-weight:700;font-size:12px;flex-shrink:0;
            ">tamara</span>
            <span style="font-size:14px;font-weight:500;line-height:1.4;">
                @if ($isRtl)
                    {{ __('أو قسم فاتورتك على 4 دفعات بقيمة') }}
                    <strong style="color:#0F4C3A;">{{ number_format($installmentAmount, 2) }} {{ $currencyLabel }}</strong>
                    {{ __('بدون فوائد') }}
                @else
                    {{ __('Pay in 4 installments of') }}
                    <strong style="color:#0F4C3A;">{{ number_format($installmentAmount, 2) }} {{ $currencyLabel }}</strong>
                    {{ __('with Tamara') }}
                @endif
            </span>
        </div>
        <span style="font-size:12px;font-weight:600;color:#16A34A;white-space:nowrap;">{{ $isRtl ? 'متوافق مع الشريعة' : 'Sharia-compliant' }}</span>
    </div>
@endif
