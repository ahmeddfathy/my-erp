<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('bosta_brand_name')->nullable()->after('bosta_type');
            $table->decimal('bosta_shipping_fees', 12, 2)->nullable()->after('bosta_cod');
            $table->decimal('bosta_vat', 12, 2)->nullable()->after('bosta_shipping_fees');
            $table->decimal('bosta_opening_package_fees', 12, 2)->nullable()->after('bosta_vat');
            $table->decimal('bosta_total_fees', 12, 2)->nullable()->after('bosta_opening_package_fees');
            $table->decimal('bosta_net_value', 12, 2)->nullable()->after('bosta_total_fees');
            $table->string('bosta_cashout_id', 100)->nullable()->after('bosta_net_value');
            $table->string('bosta_financial_status', 50)->nullable()->after('bosta_cashout_id');
            $table->json('bosta_financial_payload')->nullable()->after('bosta_financial_status');
            $table->timestamp('bosta_financial_reconciled_at')->nullable()->after('bosta_financial_payload');

            $table->index('bosta_cashout_id', 'idx_shipments_bosta_cashout');
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->string('source', 40)->nullable()->after('financial_status');
            $table->string('external_reference', 120)->nullable()->after('source');
            $table->decimal('gross_cod_amount', 12, 2)->nullable()->after('collected_amount');
            $table->decimal('net_collected_amount', 12, 2)->nullable()->after('gross_cod_amount');
            $table->decimal('provider_total_fees', 12, 2)->nullable()->after('shipping_cost_diff');
            $table->json('provider_payload')->nullable()->after('provider_total_fees');
            $table->timestamp('reconciled_at')->nullable()->after('provider_payload');

            $table->index(['source', 'external_reference'], 'idx_collections_source_reference');
        });

        Schema::table('shipping_imports', function (Blueprint $table) {
            $table->string('import_type', 40)->default('status_update')->after('provider_key');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE shipping_import_logs MODIFY result ENUM('success','warning','skipped','failed') NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::table('shipping_imports', function (Blueprint $table) {
            $table->dropColumn('import_type');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE shipping_import_logs MODIFY result ENUM('success','skipped','failed') NOT NULL");
        }

        Schema::table('collections', function (Blueprint $table) {
            $table->dropIndex('idx_collections_source_reference');
            $table->dropColumn([
                'source',
                'external_reference',
                'gross_cod_amount',
                'net_collected_amount',
                'provider_total_fees',
                'provider_payload',
                'reconciled_at',
            ]);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex('idx_shipments_bosta_cashout');
            $table->dropColumn([
                'bosta_brand_name',
                'bosta_shipping_fees',
                'bosta_vat',
                'bosta_opening_package_fees',
                'bosta_total_fees',
                'bosta_net_value',
                'bosta_cashout_id',
                'bosta_financial_status',
                'bosta_financial_payload',
                'bosta_financial_reconciled_at',
            ]);
        });
    }
};
