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
            if (!Schema::hasColumn('products', 'fulfilled_by_flextock')) {
                $table->boolean('fulfilled_by_flextock')->default(false)->after('cod_allowed');
            }
            if (!Schema::hasColumn('products', 'flextock_warehouse_stock')) {
                $table->integer('flextock_warehouse_stock')->nullable()->after('fulfilled_by_flextock');
            }
            if (!Schema::hasColumn('products', 'flextock_last_synced_at')) {
                $table->timestamp('flextock_last_synced_at')->nullable()->after('flextock_warehouse_stock');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['fulfilled_by_flextock', 'flextock_warehouse_stock', 'flextock_last_synced_at'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
