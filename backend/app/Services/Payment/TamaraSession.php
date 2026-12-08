<?php

namespace App\Services\Payment;

class TamaraSession
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $tamaraOrderId,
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
            'tamara_order_id' => $this->tamaraOrderId,
            'checkout_url' => $this->checkoutUrl,
            'status' => $this->status,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'order_id' => $this->orderId,
        ];
    }
}
