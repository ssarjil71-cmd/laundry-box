<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Order extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_number',
        'customer_id',
        'customer_name',
        'phone_number',
        'order_date',
        'delivery_date',
        'sub_total',
        'addon_total',
        'discount',
        'tax_percentage',
        'tax_amount',
        'total',
        'note',
        'status',
        'order_type',
        'created_by',
        'financial_year_id',
        'order_source',
        'online_order_token',
        'online_review_status',
        'payment_status',
        'payment_method',
        'delivery_status',
        'delivery_charge',
        'customer_address_snapshot',
        'customer_area',
        'customer_landmark',
        'customer_address_type',
        'customer_latitude',
        'customer_longitude',
        'service_center_latitude',
        'service_center_longitude',
        'service_distance_km',
        'pickup_location',
        'delivery_location',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function deliveryAssignments()
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function currentDeliveryAssignment()
    {
        return $this->hasOne(DeliveryAssignment::class)->where('is_current', true);
    }
}