<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BostaShipment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PICKED_UP = 'picked_up';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'bosta_shipments';

    protected $fillable = [
        'order_id',
        'bosta_shipment_id',
        'tracking_number',
        'status',
        'current_city',
        'estimated_delivery_date',
        'waybill_url',
        'cod_amount',
        'cod_collected_at',
        'webhook_events',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'cod_amount' => 'float',
        'estimated_delivery_date' => 'date',
        'cod_collected_at' => 'datetime',
        'webhook_events' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_DELIVERED,
            self::STATUS_RETURNED,
            self::STATUS_CANCELLED,
        ], true);
    }

    public static function statusMeta(string $status): array
    {
        return match ($status) {
            self::STATUS_PICKED_UP => [
                'label' => 'Picked Up',
                'tone' => 'picked-up',
                'badge_class' => 'bosta-badge--picked-up',
                'icon' => 'bx bx-package',
            ],
            self::STATUS_IN_TRANSIT => [
                'label' => 'In Transit',
                'tone' => 'in-transit',
                'badge_class' => 'bosta-badge--in-transit',
                'icon' => 'bx bxs-truck',
            ],
            self::STATUS_DELIVERED => [
                'label' => 'Delivered',
                'tone' => 'delivered',
                'badge_class' => 'bosta-badge--delivered',
                'icon' => 'bx bx-check-circle',
            ],
            self::STATUS_RETURNED, self::STATUS_CANCELLED => [
                'label' => $status === self::STATUS_CANCELLED ? 'Cancelled' : 'Returned',
                'tone' => 'returned',
                'badge_class' => 'bosta-badge--returned',
                'icon' => 'bx bx-undo',
            ],
            default => [
                'label' => 'Pending',
                'tone' => 'pending',
                'badge_class' => 'bosta-badge--pending',
                'icon' => 'bx bx-time-five',
            ],
        };
    }
}
