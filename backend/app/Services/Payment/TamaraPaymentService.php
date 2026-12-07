<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\OrderItems;
use App\Models\PaymentWebhookEvent;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TamaraPaymentService
{
    public function getConfig(): array
    {
        $base = config('payments.tamara', []);
        $dbSettings = $this->readDbPaymentSettings();

        $mode = $dbSettings['tamara_mode'] ?? ($base['mode'] ?? 'sandbox');
        if (!in_array($mode, ['sandbox', 'production'], true)) {
            $mode = 'sandbox';
        }

        $endpoints = $base['endpoints'] ?? [];
        $baseUrl = $endpoints[$mode] ?? ($endpoints['sandbox'] ?? '');

        return [
            'enabled' => isset($dbSettings['tamara_method'])
                ? ((string) $dbSettings['tamara_method'] === '1')
                : (bool) ($base['enabled'] ?? false),
            'mode' => $mode,
            'base_url' => rtrim((string) $baseUrl, '/'),
            'merchant_code' => (string) ($dbSettings['tamara_merchant_code'] ?? ($base['merchant_code'] ?? '')),
            'public_key' => (string) ($dbSettings['tamara_public_key'] ?? ($base['public_key'] ?? '')),
            'secret_key' => (string) ($dbSettings['tamara_secret_key'] ?? ($base['secret_key'] ?? '')),
            'notification_token' => (string) ($dbSettings['tamara_notification_token'] ?? ($base['notification_token'] ?? '')),
            'currency' => (string) ($dbSettings['tamara_currency'] ?? ($base['currency'] ?? 'SAR')),
            'installments_count' => (int) ($base['installments_count'] ?? 4),
            'timeout' => (int) ($base['timeout'] ?? 15),
        ];
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->getConfig()['enabled'] ?? false);
    }

    public function calculateInstallment(float $price, ?int $count = null): float
    {
        $installments = max(1, $count ?? ($this->getConfig()['installments_count'] ?? 4));
        return round(max(0, $price) / $installments, 2);
    }

    public function initiate(Order $order, ?float $chargeAmount = null, array $urls = []): TamaraSession
    {
        $config = $this->getConfig();

        if (empty($config['secret_key']) || empty($config['base_url'])) {
            throw new RuntimeException('Tamara gateway credentials are not configured.');
        }

        $order->loadMissing(['user', 'orderItems']);

        $amountToCharge = $chargeAmount !== null
            ? round($chargeAmount, 2)
            : $this->resolveOrderChargeAmount($order);

        $currency = strtoupper((string) ($order->order_payment_currency_code ?: $config['currency']));

        $items = $order->orderItems->map(function ($item) use ($currency) {
            $unitPrice = (float) ($item->discounted_price > 0 ? $item->discounted_price : $item->price);
            $qty = max(1, (int) $item->quantity);

            return [
                'reference_id' => (string) $item->product_variant_id,
                'type' => 'Physical',
                'name' => (string) ($item->product_name ?: 'Product #' . $item->product_variant_id),
                'sku' => 'SKU-' . $item->product_variant_id,
                'quantity' => $qty,
                'unit_price' => [
                    'amount' => round($unitPrice, 2),
                    'currency' => $currency,
                ],
                'total_amount' => [
                    'amount' => round($unitPrice * $qty, 2),
                    'currency' => $currency,
                ],
            ];
        })->values()->all();

        $user = $order->user;
        $fullName = trim((string) ($user?->username ?? ('Customer ' . $order->user_id)));
        $parts = preg_split('/\s+/', $fullName, 2);

        $payload = [
            'order_reference_id' => (string) $order->id,
            'order_number' => 'ORD-' . $order->id,
            'total_amount' => [
                'amount' => $amountToCharge,
                'currency' => $currency,
            ],
            'shipping_amount' => [
                'amount' => round((float) ($order->delivery_charge ?? 0), 2),
                'currency' => $currency,
            ],
            'tax_amount' => [
                'amount' => 0,
                'currency' => $currency,
            ],
            'description' => 'Order #' . $order->id,
            'country_code' => $currency === 'EGP' ? 'EG' : ($currency === 'AED' ? 'AE' : 'SA'),
            'payment_type' => 'PAY_BY_INSTALMENTS',
            'instalments' => $config['installments_count'],
            'locale' => str_starts_with((string) app()->getLocale(), 'ar') ? 'ar_SA' : 'en_US',
            'items' => $items,
            'consumer' => [
                'first_name' => $parts[0] ?? 'Customer',
                'last_name' => $parts[1] ?? 'MUQTARIN',
                'phone_number' => (string) ($order->mobile ?: ($user?->mobile ?? '')),
                'email' => (string) ($order->email ?: ($user?->email ?? '')),
            ],
            'shipping_address' => [
                'first_name' => $parts[0] ?? 'Customer',
                'last_name' => $parts[1] ?? 'MUQTARIN',
                'line1' => (string) ($order->address ?: 'N/A'),
                'city' => 'Riyadh',
                'country_code' => $currency === 'EGP' ? 'EG' : ($currency === 'AED' ? 'AE' : 'SA'),
                'phone_number' => (string) ($order->mobile ?: ($user?->mobile ?? '')),
            ],
            'merchant_url' => [
                'success' => $urls['success'] ?? route('payment.tamara.success', ['order_id' => $order->id]),
                'failure' => $urls['failure'] ?? route('payment.tamara.failure', ['order_id' => $order->id]),
                'cancel' => $urls['cancel'] ?? route('payment.tamara.cancel', ['order_id' => $order->id]),
                'notification' => $urls['notification'] ?? route('payment.tamara.webhook'),
            ],
        ];

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->post($config['base_url'] . '/checkout', $payload);

        if (!$response->successful()) {
            Log::warning('[Tamara] Checkout session creation failed', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Tamara session creation failed (HTTP ' . $response->status() . ').');
        }

        $body = $response->json() ?? [];
        $tamaraOrderId = (string) ($body['order_id'] ?? '');
        $checkoutId = (string) ($body['checkout_id'] ?? $tamaraOrderId);
        $checkoutUrl = (string) ($body['checkout_url'] ?? '');
        $status = (string) ($body['status'] ?? 'new');

        if ($checkoutUrl === '') {
            throw new RuntimeException('Tamara did not return a valid checkout URL.');
        }

        $order->update([
            'gateway_session_id' => $checkoutId !== '' ? $checkoutId : $tamaraOrderId,
            'gateway_payment_id' => $tamaraOrderId,
        ]);

        return new TamaraSession(
            sessionId: $checkoutId !== '' ? $checkoutId : $tamaraOrderId,
            tamaraOrderId: $tamaraOrderId,
            checkoutUrl: $checkoutUrl,
            status: $status,
            amount: $amountToCharge,
            currency: $currency,
            orderId: (int) $order->id,
            raw: $body,
        );
    }

    public function verify(string $tamaraOrderId): bool
    {
        $tamaraOrderId = trim($tamaraOrderId);
        if ($tamaraOrderId === '') {
            return false;
        }

        $config = $this->getConfig();
        if (empty($config['secret_key']) || empty($config['base_url'])) {
            return false;
        }

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->get($config['base_url'] . '/orders/' . urlencode($tamaraOrderId));

        if (!$response->successful()) {
            Log::warning('[Tamara] Order verification HTTP error', [
                'tamara_order_id' => $this->maskId($tamaraOrderId),
                'status' => $response->status(),
            ]);
            return false;
        }

        $data = $response->json() ?? [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'approved') {
            $this->authoriseOrder($tamaraOrderId);
            $status = 'authorised';
        }

        if (!in_array($status, ['approved', 'authorised', 'fully_captured', 'captured'], true)) {
            return false;
        }

        $orderRef = (int) ($data['order_reference_id'] ?? 0);
        $order = $this->resolveOrder($orderRef, $tamaraOrderId);
        if ($order) {
            $amount = (float) ($data['total_amount']['amount'] ?? $this->resolveOrderChargeAmount($order));
            $this->markOrderPaid($order, $tamaraOrderId, $amount, $status);
        }

        return true;
    }

    public function authoriseOrder(string $tamaraOrderId): bool
    {
        $config = $this->getConfig();
        if (empty($config['secret_key']) || empty($config['base_url'])) {
            return false;
        }

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->post($config['base_url'] . '/orders/' . urlencode($tamaraOrderId) . '/authorise');

        return $response->successful();
    }

    public function refund(string $tamaraOrderId, float $amount): bool
    {
        $tamaraOrderId = trim($tamaraOrderId);
        if ($tamaraOrderId === '' || $amount <= 0) {
            return false;
        }

        $config = $this->getConfig();
        if (empty($config['secret_key']) || empty($config['base_url'])) {
            return false;
        }

        $order = Order::where('gateway_payment_id', $tamaraOrderId)->first();
        $currency = strtoupper((string) ($order?->order_payment_currency_code ?: $config['currency']));

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->post($config['base_url'] . '/payments/simplified-refund/' . urlencode($tamaraOrderId), [
                'total_amount' => [
                    'amount' => round($amount, 2),
                    'currency' => $currency,
                ],
                'comment' => 'Refund via MUQTARIN Store',
            ]);

        if (!$response->successful()) {
            Log::warning('[Tamara] Refund request failed', [
                'tamara_order_id' => $this->maskId($tamaraOrderId),
                'status' => $response->status(),
            ]);
            return false;
        }

        return true;
    }

    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader, ?string $bearerOrQueryToken = null): bool
    {
        $config = $this->getConfig();
        $secret = $config['notification_token'] !== '' ? $config['notification_token'] : $config['secret_key'];
        if ($secret === '') {
            return false;
        }

        $signatureHeader = trim((string) $signatureHeader);
        if ($signatureHeader !== '') {
            $cleanSig = preg_replace('/^sha256=/i', '', $signatureHeader) ?? $signatureHeader;
            $expectedHex = hash_hmac('sha256', $rawPayload, $secret);
            $expectedB64 = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));
            if (hash_equals($expectedHex, $cleanSig) || hash_equals($expectedB64, $cleanSig)) {
                return true;
            }
        }

        $jwt = trim((string) $bearerOrQueryToken);
        $jwt = preg_replace('/^Bearer\s+/i', '', $jwt) ?? $jwt;
        if ($jwt !== '' && substr_count($jwt, '.') === 2) {
            return $this->verifyJwtHs256($jwt, $secret);
        }

        return false;
    }

    public function handleWebhook(
        array $payload,
        string $rawPayload,
        ?string $signatureHeader,
        ?string $bearerOrQueryToken = null
    ): array {
        if (!$this->verifyWebhookSignature($rawPayload, $signatureHeader, $bearerOrQueryToken)) {
            return [
                'verified' => false,
                'duplicate' => false,
                'status' => 401,
                'message' => 'Invalid Tamara webhook signature.',
            ];
        }

        $tamaraOrderId = (string) ($payload['order_id'] ?? ($payload['data']['order_id'] ?? ''));
        $eventType = strtolower((string) ($payload['event_type'] ?? ($payload['order_status'] ?? 'order.updated')));
        $eventId = (string) ($payload['event_id'] ?? ($tamaraOrderId . ':' . $eventType));
        $orderRef = (int) ($payload['order_reference_id'] ?? ($payload['data']['order_reference_id'] ?? 0));

        return DB::transaction(function () use ($eventId, $eventType, $orderRef, $tamaraOrderId, $payload) {
            $existing = PaymentWebhookEvent::where('gateway', 'tamara')
                ->where('event_id', $eventId)
                ->first();

            if ($existing) {
                return [
                    'verified' => true,
                    'duplicate' => true,
                    'status' => 200,
                    'message' => 'Webhook event already processed.',
                ];
            }

            $order = $this->resolveOrder($orderRef, $tamaraOrderId);

            if ($tamaraOrderId !== '' && in_array($eventType, ['approved', 'order_approved', 'authorised', 'order_authorised', 'captured', 'fully_captured'], true)) {
                if ($order) {
                    $amount = (float) ($payload['data']['total_amount']['amount']
                        ?? $payload['total_amount']['amount']
                        ?? $this->resolveOrderChargeAmount($order));
                    $this->markOrderPaid($order, $tamaraOrderId, $amount, $eventType);
                }
            }

            PaymentWebhookEvent::create([
                'gateway' => 'tamara',
                'event_id' => $eventId,
                'event_type' => $eventType,
                'order_id' => $order?->id,
                'status' => 'processed',
                'payload' => [
                    'tamara_order_id' => $this->maskId($tamaraOrderId),
                    'event_type' => $eventType,
                    'order_id' => $order?->id ?? $orderRef,
                ],
                'processed_at' => now(),
            ]);

            return [
                'verified' => true,
                'duplicate' => false,
                'status' => 200,
                'order_id' => $order?->id,
                'message' => 'Tamara webhook processed.',
            ];
        });
    }

    public function markOrderPaid(Order $order, string $tamaraOrderId, float $amount, string $remoteStatus = 'authorised'): void
    {
        DB::transaction(function () use ($order, $tamaraOrderId, $amount, $remoteStatus) {
            $isDeposit = $order->deposit_amount > 0 && strtolower((string) $order->payment_method) === 'cod';

            $updates = [
                'gateway_payment_id' => $tamaraOrderId,
            ];
            if ($isDeposit || $order->deposit_amount > 0) {
                $updates['deposit_paid'] = true;
            }
            $order->update($updates);

            OrderItems::where('order_id', $order->id)
                ->whereIn('active_status', ['awaiting', 'Awaiting'])
                ->update([
                    'active_status' => 'received',
                    'status' => json_encode([['received', date('d-m-Y h:i:sa')]]),
                ]);

            if (!Transaction::where('txn_id', $tamaraOrderId)->exists()) {
                Transaction::create([
                    'transaction_type' => 'transaction',
                    'user_id' => $order->user_id,
                    'order_id' => (string) $order->id,
                    'type' => 'tamara',
                    'txn_id' => $tamaraOrderId,
                    'amount' => $amount,
                    'status' => 'success',
                    'currency_code' => $order->order_payment_currency_code ?: 'SAR',
                    'message' => 'Tamara payment ' . strtolower($remoteStatus),
                ]);
            }
        });
    }

    protected function verifyJwtHs256(string $jwt, string $secret): bool
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return false;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            return false;
        }

        $expected = $this->base64UrlEncode(hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $secret, true));
        return hash_equals($expected, $sigB64);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }

    protected function resolveOrderChargeAmount(Order $order): float
    {
        if ($order->deposit_amount > 0 && !$order->deposit_paid && strtolower((string) $order->payment_method) === 'cod') {
            return round((float) $order->deposit_amount, 2);
        }

        $payable = (float) ($order->total_payable ?: $order->final_total ?: $order->total);
        return round(max(0.01, $payable), 2);
    }

    protected function resolveOrder(int $orderRef, string $tamaraOrderId): ?Order
    {
        if ($orderRef > 0) {
            $order = Order::find($orderRef);
            if ($order) {
                return $order;
            }
        }

        if ($tamaraOrderId !== '') {
            return Order::where('gateway_payment_id', $tamaraOrderId)
                ->orWhere('gateway_session_id', $tamaraOrderId)
                ->first();
        }

        return null;
    }

    protected function readDbPaymentSettings(): array
    {
        try {
            $raw = Setting::where('variable', 'payment_method')->value('value');
            if (!$raw) {
                return [];
            }
            $decoded = json_decode((string) $raw, true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    protected function maskId(string $value): string
    {
        if (strlen($value) <= 8) {
            return str_repeat('*', strlen($value));
        }

        return substr($value, 0, 4) . '***' . substr($value, -4);
    }
}
