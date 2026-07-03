<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-variant low stock threshold (PRD §13.3)
        if (!Schema::hasColumn('stocks', 'low_stock_threshold')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->unsignedInteger('low_stock_threshold')->default(5)->nullable()
                    ->after('unit_cost')
                    ->comment('Alert when qty drops to or below this value');
            });
        }

        // Add location/description to warehouses
        if (!Schema::hasColumn('warehouses', 'location')) {
            Schema::table('warehouses', function (Blueprint $table) {
                $table->string('location')->nullable()->after('name');
                $table->unsignedBigInteger('created_by')->nullable()->after('is_active');
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            });
        }
    }

    public function down(): void
    {
        Schema::table('stocks', fn($t) => $t->dropColumn('low_stock_threshold'));
        Schema::table('warehouses', fn($t) => $t->dropColumn(['location', 'created_by', 'updated_by']));
    }
};
