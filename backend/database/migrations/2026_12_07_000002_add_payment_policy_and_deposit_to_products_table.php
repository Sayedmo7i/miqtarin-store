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

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'allowed_payment_methods')) {
                $table->json('allowed_payment_methods')->nullable();
            }
            if (!Schema::hasColumn('products', 'requires_deposit')) {
                $table->boolean('requires_deposit')->default(false);
            }
            if (!Schema::hasColumn('products', 'deposit_type')) {
                $table->string('deposit_type', 20)->default('fixed');
            }
            if (!Schema::hasColumn('products', 'deposit_amount')) {
                $table->decimal('deposit_amount', 12, 2)->default(0);
            }
            if (!Schema::hasColumn('products', 'deposit_note_ar')) {
                $table->text('deposit_note_ar')->nullable();
            }
            if (!Schema::hasColumn('products', 'deposit_note_en')) {
                $table->text('deposit_note_en')->nullable();
            }
            if (!Schema::hasColumn('products', 'online_only')) {
                $table->boolean('online_only')->default(false);
            }
            if (!Schema::hasColumn('products', 'cod_allowed')) {
                $table->boolean('cod_allowed')->default(true);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $columns = [
            'allowed_payment_methods',
            'requires_deposit',
            'deposit_type',
            'deposit_amount',
            'deposit_note_ar',
            'deposit_note_en',
            'online_only',
        ];

        $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('products', $col)));
        if (!empty($existing)) {
            Schema::table('products', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
