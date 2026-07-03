<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add refund-related columns to exchanges table
        Schema::table('exchanges', function (Blueprint $table) {
            if (!Schema::hasColumn('exchanges', 'refund_amount')) {
                $table->decimal('refund_amount', 12, 2)->default(0)->after('price_difference');
            }
            if (!Schema::hasColumn('exchanges', 'refund_status')) {
                $table->string('refund_status', 30)->default('pending')->after('refund_amount');
                // pending, warehouse_received, accountant_approved, refund_approved, paid
            }
            if (!Schema::hasColumn('exchanges', 'warehouse_received_at')) {
                $table->timestamp('warehouse_received_at')->nullable()->after('refund_status');
            }
            if (!Schema::hasColumn('exchanges', 'accountant_approved_at')) {
                $table->timestamp('accountant_approved_at')->nullable()->after('warehouse_received_at');
            }
            if (!Schema::hasColumn('exchanges', 'accountant_approved_by')) {
                $table->unsignedBigInteger('accountant_approved_by')->nullable()->after('accountant_approved_at');
                $table->foreign('accountant_approved_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('exchanges', 'refund_approved_at')) {
                $table->timestamp('refund_approved_at')->nullable()->after('accountant_approved_by');
            }
            if (!Schema::hasColumn('exchanges', 'refund_approved_by')) {
                $table->unsignedBigInteger('refund_approved_by')->nullable()->after('refund_approved_at');
                $table->foreign('refund_approved_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('exchanges', 'cash_account_id')) {
                $table->unsignedBigInteger('cash_account_id')->nullable()->after('refund_approved_by');
                $table->foreign('cash_account_id')->references('id')->on('cash_accounts')->nullOnDelete();
            }
            if (!Schema::hasColumn('exchanges', 'refund_paid_at')) {
                $table->timestamp('refund_paid_at')->nullable()->after('cash_account_id');
            }
        });

        // Add exchange_id to customer_refunds table to support both returns and exchanges
        Schema::table('customer_refunds', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_refunds', 'exchange_id')) {
                $table->unsignedBigInteger('exchange_id')->nullable()->after('order_return_id');
                $table->foreign('exchange_id')->references('id')->on('exchanges')->cascadeOnDelete();
            }
            // Make order_return_id nullable since refund can be for either return or exchange
            if (Schema::hasColumn('customer_refunds', 'order_return_id')) {
                $table->unsignedBigInteger('order_return_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_refunds', function (Blueprint $table) {
            if (Schema::hasColumn('customer_refunds', 'exchange_id')) {
                $table->dropForeign(['exchange_id']);
                $table->dropColumn('exchange_id');
            }
        });

        Schema::table('exchanges', function (Blueprint $table) {
            $columns = [
                'refund_amount',
                'refund_status',
                'warehouse_received_at',
                'accountant_approved_at',
                'accountant_approved_by',
                'refund_approved_at',
                'refund_approved_by',
                'cash_account_id',
                'refund_paid_at',
            ];
            
            // Drop foreign keys first
            if (Schema::hasColumn('exchanges', 'accountant_approved_by')) {
                $table->dropForeign(['accountant_approved_by']);
            }
            if (Schema::hasColumn('exchanges', 'refund_approved_by')) {
                $table->dropForeign(['refund_approved_by']);
            }
            if (Schema::hasColumn('exchanges', 'cash_account_id')) {
                $table->dropForeign(['cash_account_id']);
            }
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('exchanges', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
