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
        // Add store_id, cost_price, selling_price, images, and soft deletes to products
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'store_id')) {
                // Make it nullable first to allow existing data
                $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 10, 2)->default(0)->after('description');
            }
            
            if (!Schema::hasColumn('products', 'selling_price')) {
                $table->decimal('selling_price', 10, 2)->default(0)->after('cost_price');
            }
            
            if (!Schema::hasColumn('products', 'images')) {
                $table->json('images')->nullable()->after('selling_price');
            }
            
            if (!Schema::hasColumn('products', 'deleted_at')) {
                $table->softDeletes();
            }
        });
        
        // Add indexes
        Schema::table('products', function (Blueprint $table) {
            $table->index('store_id', 'idx_products_store_id');
            $table->index('sku', 'idx_products_sku');
            $table->index('is_active', 'idx_products_is_active');
        });
        
        // Add indexes to product_variants
        Schema::table('product_variants', function (Blueprint $table) {
            $table->index('product_id', 'idx_variants_product_id');
            $table->index('sku', 'idx_variants_sku');
            $table->index('barcode', 'idx_variants_barcode');
        });
        
        // Add sort_order to sizes table
        if (!Schema::hasColumn('sizes', 'sort_order')) {
            Schema::table('sizes', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('name');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_store_id');
            $table->dropIndex('idx_products_sku');
            $table->dropIndex('idx_products_is_active');
            $table->dropForeign(['store_id']);
            $table->dropColumn(['store_id', 'cost_price', 'selling_price', 'images', 'deleted_at']);
        });
        
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex('idx_variants_product_id');
            $table->dropIndex('idx_variants_sku');
            $table->dropIndex('idx_variants_barcode');
        });
        
        Schema::table('sizes', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
