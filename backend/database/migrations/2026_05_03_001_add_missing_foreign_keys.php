<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ ADD FK: orders.shipment_id → shipments.id
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'shipment_id')) {
                $table->foreignId('shipment_id')->nullable()->constrained('shipments')->onDelete('set null');
            }
        });

        // ✅ ADD FK: shipments.order_id → orders.id
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'order_id')) {
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            }
        });

        // ✅ ADD FK: stocks.warehouse_id → warehouses.id
        Schema::table('stocks', function (Blueprint $table) {
            if (!Schema::hasColumn('stocks', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
            }
        });

        // ✅ ADD FK: order_items.order_id → orders.id
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'order_id')) {
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            }
        });

        // ✅ ADD FK: order_items.variant_id → product_variants.id
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'variant_id')) {
                $table->foreignId('variant_id')->constrained('product_variants')->onDelete('restrict');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['shipment_id']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['order_id']);
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['warehouse_id']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['order_id', 'variant_id']);
        });
    }
};
