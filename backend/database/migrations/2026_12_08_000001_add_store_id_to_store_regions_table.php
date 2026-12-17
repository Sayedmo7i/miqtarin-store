<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_regions')) {
            return;
        }

        if (! Schema::hasColumn('store_regions', 'store_id')) {
            Schema::table('store_regions', function (Blueprint $table): void {
                $table->unsignedBigInteger('store_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_regions') && Schema::hasColumn('store_regions', 'store_id')) {
            Schema::table('store_regions', function (Blueprint $table): void {
                $table->dropIndex(['store_id']);
                $table->dropColumn('store_id');
            });
        }
    }
};
