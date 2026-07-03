<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add available_quantity and reserved_quantity columns to stocks table
        if (!Schema::hasColumn('stocks', 'available_quantity')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->integer('available_quantity')->default(0)->after('qty');
            });
        }

        if (!Schema::hasColumn('stocks', 'reserved_quantity')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->integer('reserved_quantity')->default(0)->after('available_quantity');
            });
        }

        // Migrate existing qty data to available_quantity
        DB::statement('UPDATE stocks SET available_quantity = qty WHERE available_quantity = 0');
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['available_quantity', 'reserved_quantity']);
        });
    }
};
