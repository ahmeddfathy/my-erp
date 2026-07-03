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
        // Add missing columns to shipping_companies table
        Schema::table('shipping_companies', function (Blueprint $table) {
            if (!Schema::hasColumn('shipping_companies', 'api_endpoint')) {
                $table->string('api_endpoint')->nullable()->after('phone');
            }
            
            if (!Schema::hasColumn('shipping_companies', 'api_key')) {
                $table->string('api_key')->nullable()->after('api_endpoint');
            }
        });
        
        // Add indexes to shipments table
        Schema::table('shipments', function (Blueprint $table) {
            $table->index('waybill_number', 'idx_shipments_waybill');
            $table->index('order_id', 'idx_shipments_order_id');
            $table->index('status', 'idx_shipments_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            try { $table->dropIndex('idx_shipments_waybill'); } catch (\Throwable) {}
            try { $table->dropIndex('idx_shipments_order_id'); } catch (\Throwable) {}
            try { $table->dropIndex('idx_shipments_status'); } catch (\Throwable) {}
            $table->dropColumn(['bosta_id', 'bosta_tracking_number', 'external_waybill']);
        });
        
        Schema::table('shipping_companies', function (Blueprint $table) {
            $table->dropColumn(['api_endpoint', 'api_key']);
        });
    }
};
