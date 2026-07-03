<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add deleted_at to order_exchanges
        if (Schema::hasTable('order_exchanges') && !Schema::hasColumn('order_exchanges', 'deleted_at')) {
            Schema::table('order_exchanges', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Add deleted_at to order_returns
        if (Schema::hasTable('order_returns') && !Schema::hasColumn('order_returns', 'deleted_at')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('order_exchanges', 'deleted_at')) {
            Schema::table('order_exchanges', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('order_returns', 'deleted_at')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
