<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add UNIQUE INDEX on (variant_id, warehouse_id) — Req 6.2
        Schema::table('stocks', function (Blueprint $table) {
            $table->unique(['variant_id', 'warehouse_id'], 'stocks_variant_warehouse_unique');
        });

        // Add notes field to stock_movements — Req 6.3
        if (!Schema::hasColumn('stock_movements', 'notes')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('reference_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropUnique('stocks_variant_warehouse_unique');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
