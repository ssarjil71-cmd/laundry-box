<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOnlineOrderSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('online_order_settings', function (Blueprint $table) {
            $table->id();
            $table->string('scope')->default('main')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('center_name')->nullable();
            $table->text('center_address')->nullable();
            $table->decimal('center_latitude', 10, 7)->nullable();
            $table->decimal('center_longitude', 10, 7)->nullable();
            $table->decimal('service_radius_km', 8, 2)->nullable();
            $table->decimal('minimum_order_amount', 12, 2)->default(0);
            $table->boolean('pickup_available')->default(false);
            $table->boolean('delivery_available')->default(false);
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('free_delivery_threshold', 12, 2)->nullable();
            $table->json('order_days')->nullable();
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('online_order_settings');
    }
}
