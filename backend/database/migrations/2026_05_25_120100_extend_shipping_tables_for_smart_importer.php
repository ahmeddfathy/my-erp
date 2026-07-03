<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend shipments table with provider agnostic tracking fields
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'provider_name')) {
                $table->string('provider_name', 50)->nullable()->after('external_waybill');
            }
            if (!Schema::hasColumn('shipments', 'provider_status_code')) {
                $table->string('provider_status_code', 50)->nullable()->after('provider_name');
            }
            if (!Schema::hasColumn('shipments', 'provider_status_label')) {
                $table->string('provider_status_label', 200)->nullable()->after('provider_status_code');
            }
            if (!Schema::hasColumn('shipments', 'provider_event_at')) {
                $table->timestamp('provider_event_at')->nullable()->after('provider_status_label');
            }
            if (!Schema::hasColumn('shipments', 'provider_last_payload')) {
                $table->json('provider_last_payload')->nullable()->after('provider_event_at');
            }

            // Indexes for faster provider reporting/analytics
            $table->index(['provider_name', 'provider_event_at'], 'idx_shipments_provider_event');
        });

        // 2. Extend shipping_imports table with provider_key and force_unsafe flag
        Schema::table('shipping_imports', function (Blueprint $table) {
            if (!Schema::hasColumn('shipping_imports', 'provider_key')) {
                $table->string('provider_key', 50)->nullable()->after('shipping_company');
            }
            if (!Schema::hasColumn('shipping_imports', 'force_unsafe')) {
                $table->boolean('force_unsafe')->default(false)->after('tracking_column_type');
            }
        });

        // 3. Extend shipping_import_logs table with warnings and confidence level
        Schema::table('shipping_import_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('shipping_import_logs', 'warnings')) {
                $table->json('warnings')->nullable()->after('new_data');
            }
            if (!Schema::hasColumn('shipping_import_logs', 'confidence')) {
                $table->string('confidence', 20)->nullable()->after('warnings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipping_import_logs', function (Blueprint $table) {
            $cols = ['warnings', 'confidence'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('shipping_import_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('shipping_imports', function (Blueprint $table) {
            $cols = ['provider_key', 'force_unsafe'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('shipping_imports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasTable('shipments')) {
                $table->dropIndex('idx_shipments_provider_event');
            }
            $cols = ['provider_name', 'provider_status_code', 'provider_status_label', 'provider_event_at', 'provider_last_payload'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('shipments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
