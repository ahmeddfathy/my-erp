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
        // Add missing columns to orders table
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('current_owner_id')->constrained('customers')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('orders', 'customer_phones')) {
                $table->json('customer_phones')->nullable()->after('customer_phone');
            }
        });
        
        // Add indexes to orders table
        Schema::table('orders', function (Blueprint $table) {
            $table->index('store_id', 'idx_orders_store_id');
            $table->index('order_number', 'idx_orders_order_number');
            $table->index('current_status', 'idx_orders_status');
            $table->index('customer_phone', 'idx_orders_customer_phone');
            $table->index('current_owner_id', 'idx_orders_current_owner');
        });
        
        // Add indexes to order_items table
        Schema::table('order_items', function (Blueprint $table) {
            $table->index('order_id', 'idx_order_items_order_id');
            $table->index('variant_id', 'idx_order_items_variant_id');
        });
        
        // Add missing columns to order_follow_ups table
        Schema::table('order_follow_ups', function (Blueprint $table) {
            if (!Schema::hasColumn('order_follow_ups', 'type')) {
                $table->enum('type', ['pre_confirmation', 'post_delivery'])->after('follow_up_at');
            }
            
            if (!Schema::hasColumn('order_follow_ups', 'status')) {
                $table->string('status')->default('pending')->after('type');
            }
            
            if (!Schema::hasColumn('order_follow_ups', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
            
            // Rename is_completed to status if exists
            if (Schema::hasColumn('order_follow_ups', 'is_completed')) {
                $table->dropColumn('is_completed');
            }
        });
        
        // Add missing columns to order_notes table - skip renaming for now
        // The 'body' column will be used as 'note'
        
        // Add notes column to order_status_logs
        if (!Schema::hasColumn('order_status_logs', 'notes')) {
            Schema::table('order_status_logs', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('to_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_store_id');
            $table->dropIndex('idx_orders_order_number');
            $table->dropIndex('idx_orders_status');
            $table->dropIndex('idx_orders_customer_phone');
            $table->dropIndex('idx_orders_current_owner');
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'customer_phones']);
        });
        
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_order_id');
            $table->dropIndex('idx_order_items_variant_id');
        });
        
        Schema::table('order_follow_ups', function (Blueprint $table) {
            $table->dropColumn(['type', 'status', 'notes']);
        });
        
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
