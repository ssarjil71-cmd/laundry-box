<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOnlineOrderFields extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_source')->default('pos')->index();
            $table->string('online_order_token')->nullable()->unique();
            $table->string('online_review_status')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('delivery_status')->nullable();
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->longText('customer_address_snapshot')->nullable();
            $table->string('customer_area')->nullable();
            $table->string('customer_landmark')->nullable();
            $table->string('customer_address_type')->nullable();
            $table->decimal('customer_latitude', 10, 7)->nullable();
            $table->decimal('customer_longitude', 10, 7)->nullable();
            $table->decimal('service_center_latitude', 10, 7)->nullable();
            $table->decimal('service_center_longitude', 10, 7)->nullable();
            $table->decimal('service_distance_km', 8, 3)->nullable();
            $table->longText('pickup_location')->nullable();
            $table->longText('delivery_location')->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['order_source']);
            $table->dropUnique(['online_order_token']);
            $table->dropColumn([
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
            ]);
        });
    }
}
