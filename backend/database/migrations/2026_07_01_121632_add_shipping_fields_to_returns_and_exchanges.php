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
        if (Schema::hasTable('order_returns')) {
            Schema::table('order_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('order_returns', 'return_waybill')) {
                    $table->string('return_waybill')->nullable()->after('shipping_fee');
                }
                if (!Schema::hasColumn('order_returns', 'shipping_company_id')) {
                    $table->foreignId('shipping_company_id')->nullable()->after('return_waybill')->constrained('shipping_companies')->nullOnDelete();
                }
                if (!Schema::hasColumn('order_returns', 'delegate_id')) {
                    $table->foreignId('delegate_id')->nullable()->after('shipping_company_id')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('exchanges')) {
            Schema::table('exchanges', function (Blueprint $table) {
                if (!Schema::hasColumn('exchanges', 'return_waybill')) {
                    $table->string('return_waybill')->nullable()->after('shipping_fee');
                }
                if (!Schema::hasColumn('exchanges', 'shipping_company_id')) {
                    $table->foreignId('shipping_company_id')->nullable()->after('return_waybill')->constrained('shipping_companies')->nullOnDelete();
                }
                if (!Schema::hasColumn('exchanges', 'delegate_id')) {
                    $table->foreignId('delegate_id')->nullable()->after('shipping_company_id')->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('order_returns')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->dropForeign(['shipping_company_id']);
                $table->dropForeign(['delegate_id']);
                $table->dropColumn(['return_waybill', 'shipping_company_id', 'delegate_id']);
            });
        }

        if (Schema::hasTable('exchanges')) {
            Schema::table('exchanges', function (Blueprint $table) {
                $table->dropForeign(['shipping_company_id']);
                $table->dropForeign(['delegate_id']);
                $table->dropColumn(['return_waybill', 'shipping_company_id', 'delegate_id']);
            });
        }
    }
};

