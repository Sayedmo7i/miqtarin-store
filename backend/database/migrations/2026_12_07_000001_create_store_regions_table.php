<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('store_regions')) {
            Schema::create('store_regions', function (Blueprint $table): void {
                $table->id();
                $table->string('name_ar', 120);
                $table->string('name_en', 120);
                $table->string('country_code', 16)->unique();
                $table->string('flag_emoji', 16)->default('🌍');
                $table->string('currency_code', 10)->default('EGP');
                $table->string('currency_symbol_ar', 20)->default('ج.م');
                $table->string('currency_symbol_en', 20)->default('EGP');
                $table->decimal('exchange_rate', 12, 6)->default(1.000000);
                $table->string('default_language', 10)->default('ar');
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_digital_only')->default(false)->index();
                $table->string('description_ar', 255)->nullable();
                $table->string('description_en', 255)->nullable();
                $table->integer('sort_order')->default(0)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('product_region_settings')) {
            Schema::create('product_region_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->foreignId('store_region_id')
                    ->constrained('store_regions')
                    ->cascadeOnDelete();
                $table->boolean('is_visible')->default(true)->index();
                $table->decimal('price_override', 12, 2)->nullable();
                $table->decimal('special_price_override', 12, 2)->nullable();
                $table->timestamps();

                $table->unique(['product_id', 'store_region_id'], 'product_region_unique');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'preferred_region_code')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('preferred_region_code', 16)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'preferred_region_code')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('preferred_region_code');
            });
        }

        Schema::dropIfExists('product_region_settings');
        Schema::dropIfExists('store_regions');
    }
};
