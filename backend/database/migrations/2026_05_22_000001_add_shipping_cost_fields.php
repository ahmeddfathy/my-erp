<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'shipping_cost')) {
                $table->decimal('shipping_cost', 12, 2)->default(0)->after('deposit_amount');
            }
        });

        Schema::table('order_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('order_returns', 'actual_shipping_cost')) {
                $table->decimal('actual_shipping_cost', 12, 2)->default(0)->after('shipping_fee');
            }
        });

        Schema::table('exchanges', function (Blueprint $table) {
            if (!Schema::hasColumn('exchanges', 'actual_shipping_cost')) {
                $table->decimal('actual_shipping_cost', 12, 2)->default(0)->after('shipping_fee');
            }
            if (!Schema::hasColumn('exchanges', 'loss_amount')) {
                $table->decimal('loss_amount', 12, 2)->default(0)->after('actual_shipping_cost');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_cost');
        });
        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropColumn('actual_shipping_cost');
        });
        Schema::table('exchanges', function (Blueprint $table) {
            $table->dropColumn('actual_shipping_cost');
            $table->dropColumn('loss_amount');
        });
    }
};
