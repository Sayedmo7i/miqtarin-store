<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlextockOrder extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PACKED = 'packed';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'flextock_orders';

    protected $fillable = [
        'order_id',
        'flextock_order_id',
        'status',
        'tracking_number',
        'warehouse_location',
        'packed_at',
        'shipped_at',
        'events',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'packed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'events' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function statusMeta(string $status): array
    {
        return match ($status) {
            self::STATUS_PROCESSING => [
                'label' => 'Processing',
                'badge_class' => 'bosta-badge--picked-up',
                'icon' => 'bx bx-loader-circle',
            ],
            self::STATUS_PACKED => [
                'label' => 'Packed',
                'badge_class' => 'bosta-badge--in-transit',
                'icon' => 'bx bx-box',
            ],
            self::STATUS_SHIPPED => [
                'label' => 'Shipped',
                'badge_class' => 'bosta-badge--in-transit',
                'icon' => 'bx bxs-truck',
            ],
            self::STATUS_DELIVERED => [
                'label' => 'Delivered',
                'badge_class' => 'bosta-badge--delivered',
                'icon' => 'bx bx-check-circle',
            ],
            self::STATUS_CANCELLED => [
                'label' => 'Cancelled',
                'badge_class' => 'bosta-badge--returned',
                'icon' => 'bx bx-x-circle',
            ],
            default => [
                'label' => 'Pending',
                'badge_class' => 'bosta-badge--pending',
                'icon' => 'bx bx-time-five',
            ],
        };
    }
}
