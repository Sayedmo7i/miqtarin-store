<?php

namespace App\Services\Shipping\DTOs;

use Carbon\CarbonInterface;

class ShipmentStatus
{
    public function __construct(
        public readonly string $trackingNumber,
        public readonly string $status,
        public readonly ?string $statusLabel = null,
        public readonly ?int $statusCode = null,
        public readonly ?string $currentCity = null,
        public readonly ?string $estimatedDeliveryDate = null,
        public readonly bool $codCollected = false,
        public readonly float $codAmount = 0.0,
        public readonly ?string $waybillUrl = null,
        public readonly array $events = [],
        public readonly array $raw = [],
    ) {}

    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'status' => $this->status,
            'status_label' => $this->statusLabel ?? ucwords(str_replace('_', ' ', $this->status)),
            'status_code' => $this->statusCode,
            'current_city' => $this->currentCity,
            'estimated_delivery_date' => $this->estimatedDeliveryDate,
            'cod_collected' => $this->codCollected,
            'cod_amount' => $this->codAmount,
            'waybill_url' => $this->waybillUrl,
            'events' => $this->events,
        ];
    }
}
