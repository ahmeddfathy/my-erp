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
        // Add missing columns to customers table
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('customers', 'phone_number') && Schema::hasColumn('customers', 'phone')) {
                $table->renameColumn('phone', 'phone_number');
            }
            
            if (!Schema::hasColumn('customers', 'city')) {
                $table->string('city')->nullable()->after('address');
            }
            
            if (!Schema::hasColumn('customers', 'follow_up_status')) {
                $table->string('follow_up_status')->nullable()->after('governorate');
            }
            
            if (!Schema::hasColumn('customers', 'last_order_date')) {
                $table->timestamp('last_order_date')->nullable()->after('follow_up_status');
            }
            
            if (!Schema::hasColumn('customers', 'total_purchases')) {
                $table->decimal('total_purchases', 12, 2)->default(0)->after('last_order_date');
            }
            
            if (!Schema::hasColumn('customers', 'orders_count')) {
                $table->integer('orders_count')->default(0)->after('total_purchases');
            }
        });
        
        // Add indexes to customers table
        Schema::table('customers', function (Blueprint $table) {
            $table->index('store_id', 'idx_customers_store_id');
            $table->index('phone_number', 'idx_customers_phone');
            $table->index('governorate', 'idx_customers_governorate');
        });
        
        // Create follow_up_messages table
        Schema::create('follow_up_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follow_up_id')->constrained('order_follow_ups')->onDelete('cascade');
            $table->text('message_content');
            $table->timestamp('sent_at')->nullable();
            $table->string('delivery_status')->nullable();
            $table->timestamp('response_received_at')->nullable();
            $table->timestamps();
            
            // Index
            $table->index('follow_up_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_up_messages');
        
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_store_id');
            $table->dropIndex('idx_customers_phone');
            $table->dropIndex('idx_customers_governorate');
            $table->dropForeign(['store_id']);
            $table->dropColumn(['store_id', 'city', 'follow_up_status', 'last_order_date', 'total_purchases', 'orders_count']);
        });
    }
};
