<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'user_id',
        'store_id',
        'address_id',
        'mobile',
        'total',
        'delivery_charge',
        'is_delivery_charge_returnable',
        'wallet_balance',
        'promo_code_id',
        'promo_discount',
        'discount',
        'total_payable',
        'final_total',
        'payment_method',
        'latitude',
        'longitude',
        'address',
        'delivery_time',
        'delivery_date',
        'otp',
        'email',
        'notes',
        'is_pos_order',
        'is_shiprocket_order',
        'is_cod_collected',
        'type',
        'order_payment_currency_id',
        'order_payment_currency_code',
        'base_currency_code',
        'order_payment_currency_conversion_rate',
        'shipping_option_id',
        'shipping_option_name',
        'shipping_carrier',
        'shipping_estimated_days',
        'manual_payment_method_id',
        'payment_reference_number',
        'payment_receipt_path',
        'deposit_amount',
        'deposit_paid',
        'remaining_cod_amount',
        'split_group_id',
        'is_split_order',
        'split_reason',
        'gateway_session_id',
        'gateway_payment_id',
    ];

    protected $casts = [
        'deposit_amount' => 'float',
        'deposit_paid' => 'boolean',
        'remaining_cod_amount' => 'float',
        'is_split_order' => 'boolean',
    ];

    public function manualPaymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'manual_payment_method_id');
    }

    public function splitSiblings()
    {
        return $this->hasMany(self::class, 'split_group_id', 'split_group_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItems::class);
    }
    public function orderCharges()
    {
        return $this->hasMany(OrderCharges::class);
    }
    public function orderBankTransfers()
    {
        return $this->hasMany(OrderBankTransfers::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItems::class);
    }

    public function promoCode()
    {
        return $this->belongsTo(Promocode::class);
    }
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }
    public function shippingAddress()
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function bostaShipments()
    {
        return $this->hasMany(BostaShipment::class);
    }

    public function bostaShipment()
    {
        return $this->hasOne(BostaShipment::class)->latestOfMany();
    }

    public function flextockOrders()
    {
        return $this->hasMany(FlextockOrder::class);
    }

    public function flextockOrder()
    {
        return $this->hasOne(FlextockOrder::class)->latestOfMany();
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s'); 
    }
}
