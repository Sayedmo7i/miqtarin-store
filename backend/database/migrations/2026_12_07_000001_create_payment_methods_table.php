<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $table) {
                $table->id();
                $table->string('name_ar');
                $table->string('name_en');
                $table->text('description_ar')->nullable();
                $table->text('description_en')->nullable();
                $table->string('type', 20)->default('manual');
                $table->string('icon')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('instructions_ar')->nullable();
                $table->text('instructions_en')->nullable();
                $table->string('qr_code_image')->nullable();
                $table->boolean('requires_reference_number')->default(false);
                $table->boolean('requires_receipt_upload')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'payment_methods_active_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
