<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Add indexes to frequently queried foreign keys
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasIndex('orders', 'orders_store_id_index')) {
                    $table->index('store_id');
                }
                if (!Schema::hasIndex('orders', 'orders_current_owner_id_index')) {
                    $table->index('current_owner_id');
                }
                if (!Schema::hasIndex('orders', 'orders_current_status_index')) {
                    $table->index('current_status');
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasIndex('order_items', 'order_items_variant_id_index')) {
                    $table->index('variant_id');
                }
            });
        }

        if (Schema::hasTable('shipments')) {
            Schema::table('shipments', function (Blueprint $table) {
                if (!Schema::hasIndex('shipments', 'shipments_order_id_index')) {
                    $table->index('order_id');
                }
                if (!Schema::hasIndex('shipments', 'shipments_status_index')) {
                    $table->index('status');
                }
            });
        }

        if (Schema::hasTable('product_variants')) {
            Schema::table('product_variants', function (Blueprint $table) {
                if (!Schema::hasIndex('product_variants', 'product_variants_barcode_index')) {
                    $table->index('barcode');
                }
                if (!Schema::hasIndex('product_variants', 'product_variants_qr_code_index')) {
                    $table->index('qr_code');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('orders_store_id_index');
                $table->dropIndex('orders_current_owner_id_index');
                $table->dropIndex('orders_current_status_index');
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropIndex('order_items_variant_id_index');
            });
        }

        if (Schema::hasTable('shipments')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropIndex('shipments_order_id_index');
                $table->dropIndex('shipments_status_index');
            });
        }

        if (Schema::hasTable('product_variants')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropIndex('product_variants_barcode_index');
                $table->dropIndex('product_variants_qr_code_index');
            });
        }
    }
};
