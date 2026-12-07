<?php

namespace App\Services\Cart;

use App\Models\PaymentMethod;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartSplitterService
{
    public function getAllKnownMethodCodes(): array
    {
        $base = config('payments.policy.known_gateways', [
            'cod',
            'tabby',
            'tamara',
            'stripe',
            'paypal',
            'razorpay',
            'paystack',
            'phonepe',
            'direct_bank_transfer',
            'wallet',
        ]);

        try {
            $manualCodes = PaymentMethod::query()
                ->active()
                ->ordered()
                ->pluck('id')
                ->map(fn ($id) => 'manual_' . $id)
                ->all();
        } catch (\Throwable) {
            $manualCodes = [];
        }

        return array_values(array_unique(array_merge($base, $manualCodes)));
    }

    public function getOnlineMethodCodes(): array
    {
        return config('payments.policy.online_gateways', [
            'tabby',
            'tamara',
            'stripe',
            'paypal',
            'razorpay',
            'paystack',
            'phonepe',
        ]);
    }

    public function resolveProductAllowedMethods(Product $product, ?array $availableCodes = null): array
    {
        $universe = $availableCodes !== null && !empty($availableCodes)
            ? array_values(array_unique(array_map('strtolower', $availableCodes)))
            : $this->getAllKnownMethodCodes();

        $configured = $product->allowed_payment_methods;
        if (is_string($configured)) {
            $decoded = json_decode($configured, true);
            $configured = is_array($decoded) ? $decoded : null;
        }

        $allowed = is_array($configured) && !empty($configured)
            ? array_values(array_intersect($universe, array_map('strtolower', $configured)))
            : $universe;

        if ((bool) $product->online_only) {
            $online = $this->getOnlineMethodCodes();
            $allowed = array_values(array_intersect($allowed, $online));
        }

        if ($product->cod_allowed === false || (int) $product->cod_allowed === 0) {
            $allowed = array_values(array_diff($allowed, ['cod']));
        }

        return array_values(array_unique($allowed));
    }

    public function calculateItemDeposit(Product $product, float $lineTotal, int $quantity = 1): float
    {
        if (!$product->requires_deposit || (float) $product->deposit_amount <= 0) {
            return 0.0;
        }

        $quantity = max(1, $quantity);
        $lineTotal = max(0.0, $lineTotal);
        $depositType = strtolower((string) ($product->deposit_type ?: 'fixed'));

        if ($depositType === 'percentage') {
            $pct = min(100.0, max(0.0, (float) $product->deposit_amount));
            return round(($lineTotal * $pct) / 100.0, 2);
        }

        $fixedDeposit = round((float) $product->deposit_amount * $quantity, 2);
        return $lineTotal > 0 ? min($lineTotal, $fixedDeposit) : $fixedDeposit;
    }

    /**
     * Analyze cart items for payment policy intersection, deposit totals, and smart cart splitting.
     *
     * @param  iterable  $cartItems  Items with keys/props: product|product_id, quantity|qty, sub_total|line_total, unit_price|price, product_variant_id
     * @param  array|null  $activeCodes  Currently active store payment method codes (if null, uses all known + active manual codes)
     */
    public function analyzeCart(iterable $cartItems, ?array $activeCodes = null, ?string $locale = null): array
    {
        $locale = $locale ?: app()->getLocale();
        $universe = $activeCodes !== null && !empty($activeCodes)
            ? array_values(array_unique(array_map('strtolower', $activeCodes)))
            : $this->getAllKnownMethodCodes();

        $rawItems = collect($cartItems)->values();
        if ($rawItems->isEmpty()) {
            return [
                'requires_split' => false,
                'split_count' => 0,
                'split_reason' => null,
                'split_notice' => null,
                'allowed_payment_methods' => $universe,
                'cod_allowed' => in_array('cod', $universe, true),
                'online_only' => false,
                'requires_deposit' => false,
                'total_deposit_amount' => 0.0,
                'deposit_notes' => [],
                'groups' => [],
            ];
        }

        $productIds = $rawItems
            ->map(fn ($item) => $this->extractValue($item, 'product_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $productsById = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $normalizedItems = $rawItems->map(function ($item) use ($productsById, $universe, $locale) {
            $product = $this->extractValue($item, 'product');
            $comboProduct = $this->extractValue($item, 'comboProduct') ?? $this->extractValue($item, 'comboproduct');
            $cartProductType = (string) ($this->extractValue($item, 'cart_product_type') ?? $this->extractValue($item, 'product_type') ?? 'regular');
            if ($cartProductType !== 'combo') {
                $cartProductType = 'regular';
            }

            $productId = (int) ($this->extractValue($item, 'product_id') ?? ($product instanceof Product ? $product->id : 0));

            if (!$product instanceof Product && $productId > 0) {
                $product = $productsById->get($productId);
            }

            $qty = max(1, (int) ($this->extractValue($item, 'quantity') ?? $this->extractValue($item, 'qty') ?? 1));
            $unitPrice = $this->extractValue($item, 'unit_price') ?? $this->extractValue($item, 'price');
            if ($unitPrice === null) {
                $pv = $cartProductType === 'combo' ? $comboProduct : $this->extractValue($item, 'productVariant');
                if ($pv) {
                    $sp = (float) ($this->extractValue($pv, 'special_price') ?? 0);
                    $p = (float) ($this->extractValue($pv, 'price') ?? 0);
                    $unitPrice = ($sp > 0 && ($p <= 0 || $sp < $p)) ? $sp : $p;
                } else {
                    $unitPrice = 0;
                }
            }
            $unitPrice = (float) $unitPrice;
            $explicitLine = $this->extractValue($item, 'sub_total') ?? $this->extractValue($item, 'line_total');
            $lineTotal = $explicitLine !== null ? (float) $explicitLine : ($unitPrice * $qty);

            $allowed = $product instanceof Product
                ? $this->resolveProductAllowedMethods($product, $universe)
                : $universe;

            $deposit = $product instanceof Product
                ? $this->calculateItemDeposit($product, $lineTotal, $qty)
                : 0.0;

            $depositNote = null;
            if ($product instanceof Product && $deposit > 0) {
                $depositNote = str_starts_with((string) $locale, 'ar')
                    ? ($product->deposit_note_ar ?: $product->deposit_note_en)
                    : ($product->deposit_note_en ?: $product->deposit_note_ar);
            }

            $displayName = (string) ($this->extractValue($item, 'product_name')
                ?? $this->extractValue($item, 'name')
                ?? ($product instanceof Product ? $product->name : null)
                ?? ('#' . $productId));

            return [
                'raw' => $item,
                'product_id' => $productId,
                'product_variant_id' => (int) ($this->extractValue($item, 'product_variant_id') ?? $this->extractValue($item, 'id') ?? 0),
                'cart_product_type' => $cartProductType,
                'seller_id' => (int) ($this->extractValue($item, 'seller_id') ?? ($product?->seller_id ?? ($comboProduct?->seller_id ?? 0))),
                'name' => $displayName,
                'quantity' => $qty,
                'line_total' => round($lineTotal, 2),
                'allowed_payment_methods' => $allowed,
                'online_only' => $product instanceof Product ? (bool) $product->online_only : false,
                'cod_allowed' => in_array('cod', $allowed, true),
                'requires_deposit' => $deposit > 0,
                'deposit_amount' => $deposit,
                'deposit_note' => $depositNote,
            ];
        });

        // Compute global intersection
        $globalIntersection = $universe;
        foreach ($normalizedItems as $entry) {
            $globalIntersection = array_values(array_intersect($globalIntersection, $entry['allowed_payment_methods']));
        }

        $hasOnlineOnly = $normalizedItems->contains(fn ($e) => $e['online_only'] === true);
        $hasCodAllowed = $normalizedItems->contains(fn ($e) => $e['online_only'] === false && $e['cod_allowed'] === true);
        $hasDepositItem = $normalizedItems->contains(fn ($e) => $e['requires_deposit'] === true);

        $splitReason = null;
        $groups = [];

        if (empty($globalIntersection) && $normalizedItems->count() > 1) {
            $splitReason = 'conflicting_payment_policies';
            $groups = $this->partitionIntoCompatibleGroups($normalizedItems, $locale);
        } elseif ($hasOnlineOnly && $hasDepositItem && $normalizedItems->count() > 1) {
            // Separate online-only items from deposit-on-COD items so customer can pay deposit+COD for eligible items
            $groups = $this->partitionIntoPolicyGroups($normalizedItems, $locale);
            if (count($groups) > 1) {
                $splitReason = 'mixed_online_and_deposit_policies';
            }
        } elseif ($hasOnlineOnly && $hasCodAllowed && count($globalIntersection) > 0 && count($this->extractOnlineOnlyVsCodConflict($normalizedItems)) > 1) {
            // When items share a fallback online gateway, keep as single checkout unless user or policy requires split;
            // no forced split when a valid shared payment method exists.
            $groups = [$this->buildSingleGroup($normalizedItems, $globalIntersection, 1, $locale)];
        } else {
            $groups = [$this->buildSingleGroup($normalizedItems, $globalIntersection, 1, $locale)];
        }

        $requiresSplit = count($groups) > 1;
        $totalDeposit = round((float) $normalizedItems->sum('deposit_amount'), 2);
        $depositNotes = $normalizedItems
            ->pluck('deposit_note')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $splitNotice = null;
        if ($requiresSplit) {
            $count = count($groups);
            $splitNotice = str_starts_with((string) $locale, 'ar')
                ? "تم تقسيم سلتك إلى {$count} شحنات بسبب اختلاف متطلبات الدفع للمنتجات"
                : "Your cart has been split into {$count} shipments due to different payment requirements";
        }

        return [
            'requires_split' => $requiresSplit,
            'split_count' => count($groups),
            'split_reason' => $splitReason,
            'split_notice' => $splitNotice,
            'allowed_payment_methods' => $requiresSplit
                ? array_values(array_unique(collect($groups)->flatMap(fn ($g) => $g['allowed_payment_methods'])->all()))
                : $globalIntersection,
            'cod_allowed' => !$hasOnlineOnly && in_array('cod', $globalIntersection, true),
            'online_only' => $hasOnlineOnly && !$hasCodAllowed,
            'requires_deposit' => $totalDeposit > 0,
            'total_deposit_amount' => $totalDeposit,
            'deposit_notes' => $depositNotes,
            'groups' => $groups,
        ];
    }

    public function resolveActiveStoreMethodCodes(mixed $paymentSettings = null): array
    {
        if (is_string($paymentSettings)) {
            $paymentSettings = json_decode($paymentSettings, true);
        } elseif (is_object($paymentSettings)) {
            $paymentSettings = (array) $paymentSettings;
        } elseif (!is_array($paymentSettings)) {
            $raw = app(\App\Services\SettingService::class)->getSettings('payment_method', true);
            $paymentSettings = json_decode((string) $raw, true) ?: [];
        }

        $codes = [];
        $map = [
            'cod_method' => 'cod',
            'tabby_method' => 'tabby',
            'tamara_method' => 'tamara',
            'stripe_method' => 'stripe',
            'paypal_method' => 'paypal',
            'razorpay_method' => 'razorpay',
            'paystack_method' => 'paystack',
            'phonepe_method' => 'phonepe',
            'direct_bank_transfer_method' => 'direct_bank_transfer',
        ];

        foreach ($map as $settingKey => $gatewayCode) {
            if ((string) ($paymentSettings[$settingKey] ?? '0') === '1') {
                $codes[] = $gatewayCode;
            }
        }

        try {
            $manualIds = PaymentMethod::query()->active()->ordered()->pluck('id');
            foreach ($manualIds as $id) {
                $codes[] = 'manual_' . $id;
            }
        } catch (\Throwable) {
            // Skip if payment_methods table is unavailable in legacy contexts
        }

        $codes[] = 'wallet';

        return array_values(array_unique($codes));
    }

    public function validateMethodForGroup(array $group, string $selectedMethod, ?string $depositGateway = null): array
    {
        $selectedMethod = strtolower(trim($selectedMethod));
        if ($selectedMethod === 'bank_transfer') {
            $selectedMethod = 'direct_bank_transfer';
        }
        $allowed = $group['allowed_payment_methods'] ?? [];

        if (!in_array($selectedMethod, $allowed, true)) {
            throw ValidationException::withMessages([
                'payment_method' => [__('Selected payment method is not permitted for one or more products in this order.')],
            ]);
        }

        $depositAmount = round((float) ($group['deposit_amount'] ?? 0), 2);
        $subtotal = round((float) ($group['subtotal'] ?? 0), 2);

        if ($selectedMethod === 'cod' && $depositAmount > 0) {
            $depositGateway = strtolower(trim((string) $depositGateway));
            $onlineGateways = $this->getOnlineMethodCodes();

            if ($depositGateway === '' || !in_array($depositGateway, $onlineGateways, true)) {
                throw ValidationException::withMessages([
                    'deposit_payment_method' => [__('This order requires a :amount deposit paid online before COD confirmation.', ['amount' => number_format($depositAmount, 2)])],
                ]);
            }

            return [
                'requires_online_deposit' => true,
                'deposit_amount' => $depositAmount,
                'remaining_cod_amount' => round(max(0, $subtotal - $depositAmount), 2),
                'charge_gateway' => $depositGateway,
                'charge_amount' => $depositAmount,
            ];
        }

        return [
            'requires_online_deposit' => false,
            'deposit_amount' => $depositAmount > 0 ? $depositAmount : 0.0,
            'remaining_cod_amount' => 0.0,
            'charge_gateway' => $selectedMethod,
            'charge_amount' => $subtotal,
        ];
    }

    /**
     * Execute creation of split sub-orders atomically with proportional cost allocation.
     *
     * @param  array  $groups  Groups produced by analyzeCart()
     * @param  array  $groupPaymentSelections  Map of group_index => ['payment_method' => string, 'deposit_gateway' => ?string]
     * @param  callable  $createOrderFn  fn(array $group, array $paymentMeta, string $splitGroupId): mixed
     */
    public function splitAndPlaceOrders(
        array $groups,
        array $groupPaymentSelections,
        callable $createOrderFn,
        string $splitReason = 'conflicting_payment_policies'
    ): array {
        $splitGroupId = 'SPL-' . Str::upper(Str::random(10));

        return DB::transaction(function () use ($groups, $groupPaymentSelections, $createOrderFn, $splitGroupId, $splitReason) {
            $createdOrders = [];
            $totalSubtotal = max(0.01, (float) collect($groups)->sum('subtotal'));

            foreach ($groups as $index => $group) {
                $selection = $groupPaymentSelections[$group['group_index']] ?? ($groupPaymentSelections[$index] ?? []);
                $selectedMethod = (string) ($selection['payment_method'] ?? $group['default_payment_method'] ?? '');
                $depositGateway = $selection['deposit_gateway'] ?? null;

                $paymentMeta = $this->validateMethodForGroup($group, $selectedMethod, $depositGateway);
                $paymentMeta['split_group_id'] = $splitGroupId;
                $paymentMeta['is_split_order'] = count($groups) > 1;
                $paymentMeta['split_reason'] = count($groups) > 1 ? $splitReason : null;
                $paymentMeta['proportion'] = round(((float) ($group['subtotal'] ?? 0)) / $totalSubtotal, 6);
                $paymentMeta['payment_method'] = $selectedMethod;

                $createdOrders[] = $createOrderFn($group, $paymentMeta, $splitGroupId);
            }

            return [
                'split_group_id' => $splitGroupId,
                'orders' => $createdOrders,
            ];
        });
    }

    protected function partitionIntoCompatibleGroups(Collection $items, string $locale): array
    {
        $buckets = [];

        foreach ($items as $entry) {
            $placed = false;
            foreach ($buckets as &$bucket) {
                $candidateIntersection = array_values(array_intersect($bucket['allowed'], $entry['allowed_payment_methods']));
                if (!empty($candidateIntersection) && $bucket['online_only'] === $entry['online_only']) {
                    $bucket['allowed'] = $candidateIntersection;
                    $bucket['items']->push($entry);
                    $placed = true;
                    break;
                }
            }
            unset($bucket);

            if (!$placed) {
                $buckets[] = [
                    'allowed' => $entry['allowed_payment_methods'],
                    'online_only' => $entry['online_only'],
                    'items' => collect([$entry]),
                ];
            }
        }

        $groups = [];
        foreach ($buckets as $idx => $bucket) {
            $groups[] = $this->buildSingleGroup($bucket['items'], $bucket['allowed'], $idx + 1, $locale);
        }

        return $groups;
    }

    protected function partitionIntoPolicyGroups(Collection $items, string $locale): array
    {
        $onlineItems = $items->filter(fn ($e) => $e['online_only'] === true)->values();
        $otherItems = $items->filter(fn ($e) => $e['online_only'] === false)->values();

        if ($onlineItems->isEmpty() || $otherItems->isEmpty()) {
            $allAllowed = $this->intersectItemMethods($items);
            return [$this->buildSingleGroup($items, $allAllowed, 1, $locale)];
        }

        return [
            $this->buildSingleGroup($onlineItems, $this->intersectItemMethods($onlineItems), 1, $locale),
            $this->buildSingleGroup($otherItems, $this->intersectItemMethods($otherItems), 2, $locale),
        ];
    }

    protected function extractOnlineOnlyVsCodConflict(Collection $items): array
    {
        return $items->groupBy(fn ($e) => $e['online_only'] ? 'online' : 'standard')->all();
    }

    protected function intersectItemMethods(Collection $items): array
    {
        $first = $items->first();
        $allowed = $first ? $first['allowed_payment_methods'] : [];
        foreach ($items as $entry) {
            $allowed = array_values(array_intersect($allowed, $entry['allowed_payment_methods']));
        }
        return $allowed;
    }

    protected function buildSingleGroup(Collection $items, array $allowedMethods, int $groupIndex, string $locale): array
    {
        $subtotal = round((float) $items->sum('line_total'), 2);
        $depositAmount = round((float) $items->sum('deposit_amount'), 2);
        $onlineOnly = $items->every(fn ($e) => $e['online_only'] === true);
        $codAllowed = !$onlineOnly && in_array('cod', $allowedMethods, true);
        $defaultMethod = $allowedMethods[0] ?? '';

        $labelEn = $onlineOnly
            ? "Shipment #{$groupIndex} (Online Payment Only)"
            : ($depositAmount > 0 ? "Shipment #{$groupIndex} (Deposit Required)" : "Shipment #{$groupIndex}");

        $labelAr = $onlineOnly
            ? "الشحنة #{$groupIndex} (دفع إلكتروني فقط)"
            : ($depositAmount > 0 ? "الشحنة #{$groupIndex} (يتطلب عربون)" : "الشحنة #{$groupIndex}");

        return [
            'group_index' => $groupIndex,
            'label' => str_starts_with((string) $locale, 'ar') ? $labelAr : $labelEn,
            'label_ar' => $labelAr,
            'label_en' => $labelEn,
            'items' => $items->all(),
            'product_variant_ids' => $items->pluck('product_variant_id')->filter()->values()->all(),
            'item_count' => $items->count(),
            'subtotal' => $subtotal,
            'allowed_payment_methods' => array_values($allowedMethods),
            'default_payment_method' => $defaultMethod,
            'online_only' => $onlineOnly,
            'cod_allowed' => $codAllowed,
            'requires_deposit' => $depositAmount > 0,
            'deposit_amount' => $depositAmount,
            'deposit_notes' => $items->pluck('deposit_note')->filter()->unique()->values()->all(),
        ];
    }

    protected function extractValue(mixed $item, string $key): mixed
    {
        if (is_array($item)) {
            return $item[$key] ?? null;
        }
        if (is_object($item)) {
            return $item->{$key} ?? null;
        }
        return null;
    }
}
