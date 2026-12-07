<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'manual_payment_method_id')) {
                    $table->unsignedBigInteger('manual_payment_method_id')->nullable()->index();
                }
                if (!Schema::hasColumn('orders', 'payment_reference_number')) {
                    $table->string('payment_reference_number', 191)->nullable();
                }
                if (!Schema::hasColumn('orders', 'payment_receipt_path')) {
                    $table->string('payment_receipt_path', 512)->nullable();
                }
                if (!Schema::hasColumn('orders', 'deposit_amount')) {
                    $table->decimal('deposit_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'deposit_paid')) {
                    $table->boolean('deposit_paid')->default(false);
                }
                if (!Schema::hasColumn('orders', 'remaining_cod_amount')) {
                    $table->decimal('remaining_cod_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'split_group_id')) {
                    $table->string('split_group_id', 64)->nullable()->index();
                }
                if (!Schema::hasColumn('orders', 'is_split_order')) {
                    $table->boolean('is_split_order')->default(false);
                }
                if (!Schema::hasColumn('orders', 'split_reason')) {
                    $table->string('split_reason', 255)->nullable();
                }
                if (!Schema::hasColumn('orders', 'gateway_session_id')) {
                    $table->string('gateway_session_id', 191)->nullable()->index();
                }
                if (!Schema::hasColumn('orders', 'gateway_payment_id')) {
                    $table->string('gateway_payment_id', 191)->nullable()->index();
                }
            });
        }

        if (!Schema::hasTable('payment_webhook_events')) {
            Schema::create('payment_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('gateway', 40);
                $table->string('event_id', 191);
                $table->string('event_type', 100)->nullable();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('status', 40)->default('processed');
                $table->json('payload')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->unique(['gateway', 'event_id'], 'payment_webhook_gateway_event_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');

        if (!Schema::hasTable('orders')) {
            return;
        }

        $columns = [
            'manual_payment_method_id',
            'payment_reference_number',
            'payment_receipt_path',
            'deposit_amount',
            'deposit_paid',
            'remaining_cod_amount',
            'split_group_id',
            'is_split_order',
            'split_reason',
            'gateway_session_id',
            'gateway_payment_id',
        ];

        $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('orders', $col)));
        if (!empty($existing)) {
            Schema::table('orders', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
