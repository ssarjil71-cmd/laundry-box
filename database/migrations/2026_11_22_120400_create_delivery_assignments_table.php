<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryAssignmentsTable extends Migration
{
    public function up()
    {
        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('delivery_user_id');
            $table->unsignedBigInteger('assigned_by');
            $table->timestamp('assigned_at');
            $table->timestamp('released_at')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();
            $table->foreign('order_id')->references('id')->on('orders');
            $table->foreign('delivery_user_id')->references('id')->on('users');
            $table->foreign('assigned_by')->references('id')->on('users');
            $table->index(['delivery_user_id', 'is_current']);
            $table->index(['order_id', 'is_current']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('delivery_assignments');
    }
}
