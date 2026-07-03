<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ ADD INDEXES — wrapped in try/catch to handle already-existing indexes
        // (safe for both fresh installs and existing databases)

        $this->safeAddIndex('orders', fn($t) => $t->index('current_status', 'orders_current_status_idx'));
        $this->safeAddIndex('orders', fn($t) => $t->index('current_owner_id', 'orders_current_owner_id_idx'));
        $this->safeAddIndex('orders', fn($t) => $t->index('store_id', 'orders_store_id_idx'));
        $this->safeAddIndex('orders', fn($t) => $t->index('created_at', 'orders_created_at_idx'));
        $this->safeAddIndex('orders', fn($t) => $t->index(['store_id', 'current_status'], 'orders_store_status_idx'));

        $this->safeAddIndex('shipments', fn($t) => $t->index('order_id', 'shipments_order_id_idx'));
        $this->safeAddIndex('shipments', fn($t) => $t->index('status', 'shipments_status_idx'));
        $this->safeAddIndex('shipments', fn($t) => $t->index('created_at', 'shipments_created_at_idx'));

        $this->safeAddIndex('stocks', fn($t) => $t->index('warehouse_id', 'stocks_warehouse_id_idx'));
        $this->safeAddIndex('stocks', fn($t) => $t->index('variant_id', 'stocks_variant_id_idx'));
        $this->safeAddIndex('stocks', fn($t) => $t->index(['warehouse_id', 'variant_id'], 'stocks_wh_variant_idx'));

        $this->safeAddIndex('order_items', fn($t) => $t->index('order_id', 'order_items_order_id_idx'));
        $this->safeAddIndex('order_items', fn($t) => $t->index('variant_id', 'order_items_variant_id_idx'));

        $this->safeAddIndex('stock_movements', fn($t) => $t->index('stock_id', 'stock_movements_stock_id_idx'));
        $this->safeAddIndex('stock_movements', fn($t) => $t->index('created_at', 'stock_movements_created_at_idx'));
    }

    public function down(): void
    {
        $this->safeDropIndex('orders', 'orders_current_status_idx');
        $this->safeDropIndex('orders', 'orders_current_owner_id_idx');
        $this->safeDropIndex('orders', 'orders_store_id_idx');
        $this->safeDropIndex('orders', 'orders_created_at_idx');
        $this->safeDropIndex('orders', 'orders_store_status_idx');

        $this->safeDropIndex('shipments', 'shipments_order_id_idx');
        $this->safeDropIndex('shipments', 'shipments_status_idx');
        $this->safeDropIndex('shipments', 'shipments_created_at_idx');

        $this->safeDropIndex('stocks', 'stocks_warehouse_id_idx');
        $this->safeDropIndex('stocks', 'stocks_variant_id_idx');
        $this->safeDropIndex('stocks', 'stocks_wh_variant_idx');

        $this->safeDropIndex('order_items', 'order_items_order_id_idx');
        $this->safeDropIndex('order_items', 'order_items_variant_id_idx');

        $this->safeDropIndex('stock_movements', 'stock_movements_stock_id_idx');
        $this->safeDropIndex('stock_movements', 'stock_movements_created_at_idx');
    }

    private function safeAddIndex(string $table, callable $callback): void
    {
        try {
            Schema::table($table, $callback);
        } catch (\Exception $e) {
            // Index already exists — skip silently
        }
    }

    private function safeDropIndex(string $table, string $indexName): void
    {
        try {
            Schema::table($table, fn($t) => $t->dropIndex($indexName));
        } catch (\Exception $e) {
            // Index doesn't exist — skip silently
        }
    }
};
