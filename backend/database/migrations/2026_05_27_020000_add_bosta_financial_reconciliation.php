<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'financial_settlement_status')) {
                $table->string('financial_settlement_status', 30)->default('pending')->after('governorate');
            }
            if (!Schema::hasColumn('shipments', 'settled_cod_amount')) {
                $table->decimal('settled_cod_amount', 12, 2)->default(0)->after('financial_settlement_status');
            }
            if (!Schema::hasColumn('shipments', 'settled_shipping_fee')) {
                $table->decimal('settled_shipping_fee', 12, 2)->default(0)->after('settled_cod_amount');
            }
            if (!Schema::hasColumn('shipments', 'settled_return_amount')) {
                $table->decimal('settled_return_amount', 12, 2)->default(0)->after('settled_shipping_fee');
            }
            if (!Schema::hasColumn('shipments', 'settled_exchange_amount')) {
                $table->decimal('settled_exchange_amount', 12, 2)->default(0)->after('settled_return_amount');
            }
            if (!Schema::hasColumn('shipments', 'settled_company_due')) {
                $table->decimal('settled_company_due', 12, 2)->default(0)->after('settled_exchange_amount');
            }
            if (!Schema::hasColumn('shipments', 'settlement_adjustment_amount')) {
                $table->decimal('settlement_adjustment_amount', 12, 2)->default(0)->after('settled_company_due');
            }
            if (!Schema::hasColumn('shipments', 'settlement_difference_amount')) {
                $table->decimal('settlement_difference_amount', 12, 2)->default(0)->after('settlement_adjustment_amount');
            }
            if (!Schema::hasColumn('shipments', 'settlement_last_import_id')) {
                $table->foreignId('settlement_last_import_id')->nullable()->after('settlement_difference_amount')->constrained('shipping_imports')->nullOnDelete();
            }
            if (!Schema::hasColumn('shipments', 'settlement_last_row_id')) {
                $table->unsignedBigInteger('settlement_last_row_id')->nullable()->after('settlement_last_import_id');
            }
            if (!Schema::hasColumn('shipments', 'settlement_last_reconciled_at')) {
                $table->timestamp('settlement_last_reconciled_at')->nullable()->after('settlement_last_row_id');
            }

            $table->index('financial_settlement_status', 'idx_shipments_financial_settlement_status');
        });
    }

    public function down(): void
    {

        Schema::table('shipments', function (Blueprint $table) {
            try { $table->dropIndex('idx_shipments_financial_settlement_status'); } catch (Throwable) {}

            $columns = [
                'financial_settlement_status',
                'settled_cod_amount',
                'settled_shipping_fee',
                'settled_return_amount',
                'settled_exchange_amount',
                'settled_company_due',
                'settlement_adjustment_amount',
                'settlement_difference_amount',
                'settlement_last_import_id',
                'settlement_last_row_id',
                'settlement_last_reconciled_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('shipments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
