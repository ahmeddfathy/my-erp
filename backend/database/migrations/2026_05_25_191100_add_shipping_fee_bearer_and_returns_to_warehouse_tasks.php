<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('order_returns', 'shipping_fee_bearer')) {
                $table->string('shipping_fee_bearer', 30)->default('customer')->after('actual_shipping_cost');
            }
        });

        Schema::table('exchanges', function (Blueprint $table) {
            if (!Schema::hasColumn('exchanges', 'shipping_fee_bearer')) {
                $table->string('shipping_fee_bearer', 30)->default('customer')->after('loss_amount');
            }
        });

        Schema::table('warehouse_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('warehouse_tasks', 'return_id')) {
                $table->foreignId('return_id')->nullable()->after('order_id')->constrained('order_returns')->onDelete('cascade');
            }
            if (!Schema::hasColumn('warehouse_tasks', 'exchange_id')) {
                $table->foreignId('exchange_id')->nullable()->after('return_id')->constrained('exchanges')->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_tasks', function (Blueprint $table) {
            $table->dropColumn('return_id');
            $table->dropColumn('exchange_id');
        });

        Schema::table('exchanges', function (Blueprint $table) {
            $table->dropColumn('shipping_fee_bearer');
        });

        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropColumn('shipping_fee_bearer');
        });
    }
};
