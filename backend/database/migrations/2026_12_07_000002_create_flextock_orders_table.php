<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('flextock_orders')) {
            Schema::create('flextock_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('flextock_order_id', 128)->nullable()->index();
                $table->string('status', 64)->default('pending')->index();
                $table->string('tracking_number', 128)->nullable()->index();
                $table->string('warehouse_location', 191)->nullable();
                $table->timestamp('packed_at')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->json('events')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('flextock_orders')) {
            Schema::dropIfExists('flextock_orders');
        }
    }
};
