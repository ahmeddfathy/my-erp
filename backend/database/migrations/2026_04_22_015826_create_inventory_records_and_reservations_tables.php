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
        // Inventory records table for tracking all inventory operations
        Schema::create('inventory_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->onDelete('cascade');
            $table->enum('type', ['inbound', 'outbound', 'reserved', 'unreserved', 'inventory'])->comment('Operation type');
            $table->integer('quantity')->comment('Quantity (positive or negative)');
            $table->string('reference_type')->nullable()->comment('Polymorphic reference type');
            $table->unsignedBigInteger('reference_id')->nullable()->comment('Polymorphic reference ID');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            // Indexes
            $table->index('product_id', 'idx_inventory_product_id');
            $table->index('product_variant_id', 'idx_inventory_variant_id');
            $table->index('type', 'idx_inventory_type');
            $table->index(['reference_type', 'reference_id'], 'idx_inventory_reference');
        });
        
        // Reservations table
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->integer('quantity');
            $table->enum('status', ['active', 'released', 'converted'])->default('active');
            $table->timestamp('reserved_at')->useCurrent();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index('variant_id', 'idx_reservations_variant_id');
            $table->index('order_id', 'idx_reservations_order_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('inventory_records');
    }
};
