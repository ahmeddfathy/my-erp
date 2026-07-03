<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            // Speeds up idempotency lookups and common shipping screen filters.
            $table->index(['shipping_company_id', 'external_waybill'], 'idx_shipments_company_external_awb');
            $table->index(['order_id', 'type', 'status'], 'idx_shipments_order_type_status');
            $table->index(['bosta_tracking_number'], 'idx_shipments_bosta_tracking');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex('idx_shipments_company_external_awb');
            $table->dropIndex('idx_shipments_order_type_status');
            $table->dropIndex('idx_shipments_bosta_tracking');
        });
    }
};

