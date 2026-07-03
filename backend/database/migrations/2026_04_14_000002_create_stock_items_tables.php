<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Individual Stock Items (QR-tracked pieces) ──
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code', 100)->unique();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->enum('status', ['in_stock', 'reserved', 'shipped', 'returned', 'damaged'])->default('in_stock');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->boolean('is_printed')->default(false);
            $table->timestamp('printed_at')->nullable();
            $table->integer('print_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('qr_code');
            $table->index('variant_id');
            $table->index('status');
            $table->index('is_printed');
        });

        // ── Stock Item Movement Log ──
        Schema::create('stock_item_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $table->enum('action', ['received', 'reserved', 'shipped', 'returned', 'damaged', 'unreserved', 'printed']);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_item_movements');
        Schema::dropIfExists('stock_items');
    }
};
