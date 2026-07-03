<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Revenues ──
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('type', 30); // order_payment, deposit, collection, other
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30)->nullable(); // cash, visa, vodafone_cash, instapay, bank_transfer
            $table->text('notes')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('type');
            $table->index('collected_at');
        });

        // ── Expenses ──
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50); // shipping, marketing, salaries, operations, supplies, rent, other
            $table->string('sub_category', 100)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('description', 500);
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->date('expense_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->index('store_id');
            $table->index('expense_date');
        });

        // ── Campaigns ──
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('platform', 30); // facebook, instagram, google, tiktok, other
            $table->decimal('budget', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('duration_days')->default(1);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('product_id');
            $table->index('store_id');
            $table->index('platform');
        });

        // ── Collections (post-delivery financial approval) ──
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('financial_status', 30); // collected, returned, exchanged
            $table->decimal('collected_amount', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('shipping_cost_diff', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('order_id'); // one collection per order
            $table->index('financial_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('revenues');
    }
};
