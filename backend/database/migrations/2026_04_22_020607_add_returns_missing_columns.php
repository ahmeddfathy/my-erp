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
        // Add missing columns to order_returns table
        Schema::table('order_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('order_returns', 'total_amount')) {
                // Rename total_refund_amount to total_amount
                if (Schema::hasColumn('order_returns', 'total_refund_amount')) {
                    $table->renameColumn('total_refund_amount', 'total_amount');
                }
            }
            
            if (!Schema::hasColumn('order_returns', 'loss_amount')) {
                $table->decimal('loss_amount', 12, 2)->default(0)->after('total_amount');
            }
            
            if (!Schema::hasColumn('order_returns', 'processed_at')) {
                $table->timestamp('processed_at')->nullable()->after('approved_at');
            }
        });
        
        // Rename order_return_items to return_items
        if (Schema::hasTable('order_return_items') && !Schema::hasTable('return_items')) {
            Schema::rename('order_return_items', 'return_items');
        }
        
        // Add missing columns to return_items table
        Schema::table('return_items', function (Blueprint $table) {
            if (!Schema::hasColumn('return_items', 'order_return_id')) {
                // Rename return_id to order_return_id
                if (Schema::hasColumn('return_items', 'return_id')) {
                    $table->renameColumn('return_id', 'order_return_id');
                }
            }
            
            if (!Schema::hasColumn('return_items', 'quantity')) {
                // Rename qty to quantity
                if (Schema::hasColumn('return_items', 'qty')) {
                    $table->renameColumn('qty', 'quantity');
                }
            }
            
            if (!Schema::hasColumn('return_items', 'refund_amount')) {
                $table->decimal('refund_amount', 12, 2)->default(0)->after('unit_price');
            }
        });
        
        // Rename order_exchanges to exchanges
        if (Schema::hasTable('order_exchanges') && !Schema::hasTable('exchanges')) {
            Schema::rename('order_exchanges', 'exchanges');
        }
        
        // Add missing columns to exchanges table
        Schema::table('exchanges', function (Blueprint $table) {
            if (!Schema::hasColumn('exchanges', 'new_variant_id')) {
                $table->foreignId('new_variant_id')->nullable()->after('new_order_id')->constrained('product_variants')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('exchanges', 'quantity')) {
                $table->integer('quantity')->default(1)->after('new_variant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->dropForeign(['new_variant_id']);
            $table->dropColumn(['new_variant_id', 'quantity']);
        });
        
        if (Schema::hasTable('exchanges')) {
            Schema::rename('exchanges', 'order_exchanges');
        }
        
        Schema::table('return_items', function (Blueprint $table) {
            $table->dropColumn('refund_amount');
        });
        
        if (Schema::hasTable('return_items')) {
            Schema::rename('return_items', 'order_return_items');
        }
        
        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropColumn(['loss_amount', 'processed_at']);
        });
    }
};
