<?php

namespace App\Services\Fulfillment\DTOs;

class FulfillmentStatus
{
    public function __construct(
        public readonly string $flextockOrderId,
        public readonly string $status,
        public readonly ?string $trackingNumber = null,
        public readonly ?string $warehouseLocation = null,
        public readonly ?string $packedAt = null,
        public readonly ?string $shippedAt = null,
        public readonly array $events = [],
        public readonly array $raw = [],
    ) {}

    public function toArray(): array
    {
        return [
            'flextock_order_id' => $this->flextockOrderId,
            'status' => $this->status,
            'tracking_number' => $this->trackingNumber,
            'warehouse_location' => $this->warehouseLocation,
            'packed_at' => $this->packedAt,
            'shipped_at' => $this->shippedAt,
            'events' => $this->events,
        ];
    }
}
