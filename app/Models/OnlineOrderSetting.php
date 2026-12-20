<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrderSetting extends Model
{
    protected $fillable = [
        'scope',
        'enabled',
        'center_name',
        'center_address',
        'center_latitude',
        'center_longitude',
        'service_radius_km',
        'minimum_order_amount',
        'pickup_available',
        'delivery_available',
        'delivery_charge',
        'free_delivery_threshold',
        'order_days',
        'opens_at',
        'closes_at',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'pickup_available' => 'boolean',
        'delivery_available' => 'boolean',
        'order_days' => 'array',
    ];

    public static function current()
    {
        return static::query()->where('scope', 'main')->first();
    }
}
