<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bosta_shipments')) {
            Schema::create('bosta_shipments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('bosta_shipment_id', 128)->nullable()->index();
                $table->string('tracking_number', 128)->nullable()->unique();
                $table->string('status', 64)->default('pending')->index();
                $table->string('current_city', 128)->nullable();
                $table->date('estimated_delivery_date')->nullable();
                $table->string('waybill_url', 512)->nullable();
                $table->decimal('cod_amount', 12, 2)->default(0);
                $table->timestamp('cod_collected_at')->nullable();
                $table->json('webhook_events')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bosta_shipments')) {
            Schema::dropIfExists('bosta_shipments');
        }
    }
};
