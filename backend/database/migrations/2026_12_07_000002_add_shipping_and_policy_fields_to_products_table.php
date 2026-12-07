<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            if (!Schema::hasColumn('products', 'shipping_class')) {
                $table->string('shipping_class', 50)->nullable();
            }
            if (!Schema::hasColumn('products', 'return_window_days')) {
                $table->unsignedSmallInteger('return_window_days')->nullable();
            }
            if (!Schema::hasColumn('products', 'return_conditions')) {
                $table->text('return_conditions')->nullable();
            }
            if (!Schema::hasColumn('products', 'cancellation_policy')) {
                $table->text('cancellation_policy')->nullable();
            }
            if (!Schema::hasColumn('products', 'allow_deposit')) {
                $table->boolean('allow_deposit')->default(false);
            }
            if (!Schema::hasColumn('products', 'deposit_percentage')) {
                $table->decimal('deposit_percentage', 5, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $columns = [
            'shipping_class',
            'return_window_days',
            'return_conditions',
            'cancellation_policy',
            'allow_deposit',
            'deposit_percentage',
        ];

        $existing = array_values(array_filter(
            $columns,
            fn (string $col): bool => Schema::hasColumn('products', $col)
        ));

        if (!empty($existing)) {
            Schema::table('products', function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
