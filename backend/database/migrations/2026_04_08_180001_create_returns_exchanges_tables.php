<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Returns ──
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('type', ['partial', 'full']);
            $table->string('reason', 500);
            $table->string('reason_category', 50); // quality, size, color, damaged, wrong_product, customer_changed_mind, other
            $table->text('notes')->nullable();
            $table->decimal('total_refund_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('pending'); // pending, approved, rejected, completed
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('status');
            $table->index('reason_category');
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('order_returns')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->integer('qty');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('returned_to_stock')->default(false);
            $table->string('condition', 30)->default('good'); // good, damaged, defective
            $table->timestamps();
        });

        // ── Exchanges ──
        Schema::create('order_exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('new_order_id')->nullable();
            $table->string('reason', 500);
            $table->string('reason_category', 50);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->decimal('price_difference', 12, 2)->default(0);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('status');
        });

        Schema::create('order_exchange_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_id')->constrained('order_exchanges')->cascadeOnDelete();
            $table->string('direction', 20); // returned, replacement
            $table->foreignId('variant_id')->constrained('product_variants');
            $table->integer('qty');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->boolean('returned_to_stock')->default(false);
            $table->string('condition', 30)->default('good');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_exchange_items');
        Schema::dropIfExists('order_exchanges');
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
    }
};
