<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductRegionSetting extends Model
{
    use HasFactory;

    protected $table = 'product_region_settings';

    protected $fillable = [
        'product_id',
        'store_region_id',
        'is_visible',
        'price_override',
        'special_price_override',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'store_region_id' => 'integer',
        'is_visible' => 'boolean',
        'price_override' => 'float',
        'special_price_override' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(StoreRegion::class, 'store_region_id');
    }
}
