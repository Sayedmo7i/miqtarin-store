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

class TabbyPaymentService
{
    public function getConfig(): array
    {
        $base = config('payments.tabby', []);
        $dbSettings = $this->readDbPaymentSettings();

        $mode = $dbSettings['tabby_mode'] ?? ($base['mode'] ?? 'sandbox');
        if (!in_array($mode, ['sandbox', 'production'], true)) {
            $mode = 'sandbox';
        }

        $endpoints = $base['endpoints'] ?? [];
        $baseUrl = $endpoints[$mode] ?? ($endpoints['sandbox'] ?? '');

        return [
            'enabled' => isset($dbSettings['tabby_method'])
                ? ((string) $dbSettings['tabby_method'] === '1')
                : (bool) ($base['enabled'] ?? false),
            'mode' => $mode,
            'base_url' => rtrim((string) $baseUrl, '/'),
            'merchant_code' => (string) ($dbSettings['tabby_merchant_code'] ?? ($base['merchant_code'] ?? '')),
            'public_key' => (string) ($dbSettings['tabby_public_key'] ?? ($base['public_key'] ?? '')),
            'secret_key' => (string) ($dbSettings['tabby_secret_key'] ?? ($base['secret_key'] ?? '')),
            'webhook_secret' => (string) ($dbSettings['tabby_webhook_secret'] ?? ($base['webhook_secret'] ?? '')),
            'currency' => (string) ($dbSettings['tabby_currency'] ?? ($base['currency'] ?? 'SAR')),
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

    public function initiate(Order $order, ?float $chargeAmount = null, array $urls = []): TabbySession
    {
        $config = $this->getConfig();

        if (empty($config['secret_key']) || empty($config['merchant_code']) || empty($config['base_url'])) {
            throw new RuntimeException('Tabby gateway credentials are not configured.');
        }

        $order->loadMissing(['user', 'orderItems']);

        $amountToCharge = $chargeAmount !== null
            ? round($chargeAmount, 2)
            : $this->resolveOrderChargeAmount($order);

        $currency = strtoupper((string) ($order->order_payment_currency_code ?: $config['currency']));

        $items = $order->orderItems->map(function ($item) {
            return [
                'title' => (string) ($item->product_name ?: 'Product #' . $item->product_variant_id),
                'quantity' => max(1, (int) $item->quantity),
                'unit_price' => number_format((float) ($item->discounted_price > 0 ? $item->discounted_price : $item->price), 2, '.', ''),
                'reference_id' => (string) $item->product_variant_id,
            ];
        })->values()->all();

        $user = $order->user;
        $payload = [
            'payment' => [
                'amount' => number_format($amountToCharge, 2, '.', ''),
                'currency' => $currency,
                'description' => 'Order #' . $order->id,
                'buyer' => [
                    'phone' => (string) ($order->mobile ?: ($user?->mobile ?? '')),
                    'email' => (string) ($order->email ?: ($user?->email ?? '')),
                    'name' => (string) ($user?->username ?? ('Customer #' . $order->user_id)),
                ],
                'shipping_address' => [
                    'city' => 'Riyadh',
                    'address' => (string) ($order->address ?: 'N/A'),
                    'zip' => '00000',
                ],
                'order' => [
                    'reference_id' => (string) $order->id,
                    'items' => $items,
                ],
                'meta' => [
                    'order_id' => (string) $order->id,
                    'is_deposit' => ($order->deposit_amount > 0 && strtolower((string) $order->payment_method) === 'cod'),
                ],
            ],
            'lang' => str_starts_with((string) app()->getLocale(), 'ar') ? 'ar' : 'en',
            'merchant_code' => $config['merchant_code'],
            'merchant_urls' => [
                'success' => $urls['success'] ?? route('payment.tabby.success', ['order_id' => $order->id]),
                'cancel' => $urls['cancel'] ?? route('payment.tabby.cancel', ['order_id' => $order->id]),
                'failure' => $urls['failure'] ?? route('payment.tabby.failure', ['order_id' => $order->id]),
            ],
        ];

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->post($config['base_url'] . '/checkout', $payload);

        if (!$response->successful()) {
            Log::warning('[Tabby] Checkout session creation failed', [
                'order_id' => $order->id,
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Tabby session creation failed (HTTP ' . $response->status() . ').');
        }

        $body = $response->json() ?? [];
        $sessionId = (string) ($body['id'] ?? '');
        $paymentId = (string) ($body['payment']['id'] ?? $sessionId);
        $checkoutUrl = (string) ($body['configuration']['available_products']['installments'][0]['web_url']
            ?? $body['checkout_url']
            ?? '');
        $status = (string) ($body['status'] ?? 'created');

        if ($checkoutUrl === '') {
            throw new RuntimeException('Tabby did not return a valid checkout URL.');
        }

        $order->update([
            'gateway_session_id' => $sessionId !== '' ? $sessionId : $paymentId,
            'gateway_payment_id' => $paymentId,
        ]);

        return new TabbySession(
            sessionId: $sessionId !== '' ? $sessionId : $paymentId,
            paymentId: $paymentId,
            checkoutUrl: $checkoutUrl,
            status: $status,
            amount: $amountToCharge,
            currency: $currency,
            orderId: (int) $order->id,
            raw: $body,
        );
    }

    public function verify(string $paymentId): bool
    {
        $paymentId = trim($paymentId);
        if ($paymentId === '') {
            return false;
        }

        $config = $this->getConfig();
        if (empty($config['secret_key']) || empty($config['base_url'])) {
            return false;
        }

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->get($config['base_url'] . '/payments/' . urlencode($paymentId));

        if (!$response->successful()) {
            Log::warning('[Tabby] Payment verification HTTP error', [
                'payment_id' => $this->maskId($paymentId),
                'status' => $response->status(),
            ]);
            return false;
        }

        $data = $response->json() ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));

        if (!in_array($status, ['AUTHORIZED', 'CLOSED', 'CAPTURED'], true)) {
            return false;
        }

        $orderId = (int) ($data['order']['reference_id'] ?? ($data['meta']['order_id'] ?? 0));
        $order = $this->resolveOrder($orderId, $paymentId);

        if ($order) {
            $amount = (float) ($data['amount'] ?? $this->resolveOrderChargeAmount($order));
            $this->markOrderPaid($order, $paymentId, $amount, $status);
        }

        return true;
    }

    public function refund(string $paymentId, float $amount): bool
    {
        $paymentId = trim($paymentId);
        if ($paymentId === '' || $amount <= 0) {
            return false;
        }

        $config = $this->getConfig();
        if (empty($config['secret_key']) || empty($config['base_url'])) {
            return false;
        }

        $response = Http::withToken($config['secret_key'])
            ->acceptJson()
            ->timeout($config['timeout'])
            ->post($config['base_url'] . '/payments/' . urlencode($paymentId) . '/refunds', [
                'amount' => number_format($amount, 2, '.', ''),
            ]);

        if (!$response->successful()) {
            Log::warning('[Tabby] Refund request failed', [
                'payment_id' => $this->maskId($paymentId),
                'status' => $response->status(),
            ]);
            return false;
        }

        return true;
    }

    public function verifyWebhookSignature(string $rawPayload, ?string $signatureHeader): bool
    {
        $signatureHeader = trim((string) $signatureHeader);
        if ($signatureHeader === '') {
            return false;
        }

        $config = $this->getConfig();
        $secret = $config['webhook_secret'] !== '' ? $config['webhook_secret'] : $config['secret_key'];
        if ($secret === '') {
            return false;
        }

        $cleanSig = preg_replace('/^sha256=/i', '', $signatureHeader) ?? $signatureHeader;
        $expectedHex = hash_hmac('sha256', $rawPayload, $secret);
        $expectedB64 = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));

        return hash_equals($expectedHex, $cleanSig) || hash_equals($expectedB64, $cleanSig);
    }

    public function handleWebhook(array $payload, string $rawPayload, ?string $signatureHeader): array
    {
        if (!$this->verifyWebhookSignature($rawPayload, $signatureHeader)) {
            return [
                'verified' => false,
                'duplicate' => false,
                'status' => 401,
                'message' => 'Invalid Tabby webhook signature.',
            ];
        }

        $paymentId = (string) ($payload['id'] ?? ($payload['payment']['id'] ?? ''));
        $eventId = (string) ($payload['event_id'] ?? ($paymentId . ':' . ($payload['status'] ?? 'unknown')));
        $eventType = (string) ($payload['status'] ?? ($payload['event'] ?? 'payment.update'));
        $orderId = (int) ($payload['order']['reference_id'] ?? ($payload['meta']['order_id'] ?? 0));

        return DB::transaction(function () use ($eventId, $eventType, $orderId, $paymentId, $payload) {
            $existing = PaymentWebhookEvent::where('gateway', 'tabby')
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

            $order = $this->resolveOrder($orderId, $paymentId);
            $remoteStatus = strtoupper((string) ($payload['status'] ?? ''));

            if ($paymentId !== '' && in_array($remoteStatus, ['AUTHORIZED', 'CLOSED', 'CAPTURED'], true)) {
                if ($order) {
                    $amount = (float) ($payload['amount'] ?? $this->resolveOrderChargeAmount($order));
                    $this->markOrderPaid($order, $paymentId, $amount, $remoteStatus);
                }
            }

            PaymentWebhookEvent::create([
                'gateway' => 'tabby',
                'event_id' => $eventId,
                'event_type' => $eventType,
                'order_id' => $order?->id,
                'status' => 'processed',
                'payload' => [
                    'payment_id' => $this->maskId($paymentId),
                    'status' => $remoteStatus,
                    'order_id' => $order?->id ?? $orderId,
                ],
                'processed_at' => now(),
            ]);

            return [
                'verified' => true,
                'duplicate' => false,
                'status' => 200,
                'order_id' => $order?->id,
                'message' => 'Tabby webhook processed.',
            ];
        });
    }

    public function markOrderPaid(Order $order, string $paymentId, float $amount, string $remoteStatus = 'CAPTURED'): void
    {
        DB::transaction(function () use ($order, $paymentId, $amount, $remoteStatus) {
            $isDeposit = $order->deposit_amount > 0 && strtolower((string) $order->payment_method) === 'cod';

            $updates = [
                'gateway_payment_id' => $paymentId,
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

            if (!Transaction::where('txn_id', $paymentId)->exists()) {
                Transaction::create([
                    'transaction_type' => 'transaction',
                    'user_id' => $order->user_id,
                    'order_id' => (string) $order->id,
                    'type' => 'tabby',
                    'txn_id' => $paymentId,
                    'amount' => $amount,
                    'status' => 'success',
                    'currency_code' => $order->order_payment_currency_code ?: 'SAR',
                    'message' => 'Tabby payment ' . strtolower($remoteStatus),
                ]);
            }
        });
    }

    protected function resolveOrderChargeAmount(Order $order): float
    {
        if ($order->deposit_amount > 0 && !$order->deposit_paid && strtolower((string) $order->payment_method) === 'cod') {
            return round((float) $order->deposit_amount, 2);
        }

        $payable = (float) ($order->total_payable ?: $order->final_total ?: $order->total);
        return round(max(0.01, $payable), 2);
    }

    protected function resolveOrder(int $orderId, string $paymentId): ?Order
    {
        if ($orderId > 0) {
            $order = Order::find($orderId);
            if ($order) {
                return $order;
            }
        }

        if ($paymentId !== '') {
            return Order::where('gateway_payment_id', $paymentId)
                ->orWhere('gateway_session_id', $paymentId)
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
