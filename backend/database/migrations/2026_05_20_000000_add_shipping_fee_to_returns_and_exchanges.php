<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_returns') && !Schema::hasColumn('order_returns', 'shipping_fee')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->decimal('shipping_fee', 12, 2)->default(0)->after('notes');
            });
        }

        if (Schema::hasTable('exchanges') && !Schema::hasColumn('exchanges', 'shipping_fee')) {
            Schema::table('exchanges', function (Blueprint $table) {
                $table->decimal('shipping_fee', 12, 2)->default(0)->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_returns') && Schema::hasColumn('order_returns', 'shipping_fee')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->dropColumn('shipping_fee');
            });
        }

        if (Schema::hasTable('exchanges') && Schema::hasColumn('exchanges', 'shipping_fee')) {
            Schema::table('exchanges', function (Blueprint $table) {
                $table->dropColumn('shipping_fee');
            });
        }
    }
};
