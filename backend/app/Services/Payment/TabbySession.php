<?php

namespace App\Services\Payment;

class TabbySession
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $paymentId,
        public readonly string $checkoutUrl,
        public readonly string $status,
        public readonly float $amount,
        public readonly string $currency,
        public readonly int $orderId,
        public readonly array $raw = [],
    ) {
    }

    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'payment_id' => $this->paymentId,
            'checkout_url' => $this->checkoutUrl,
            'status' => $this->status,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'order_id' => $this->orderId,
        ];
    }
}
