<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expense_category_items')) {
            return;
        }

        Schema::create('expense_category_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->cascadeOnDelete();
            $table->string('name', 120);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['expense_category_id', 'is_active']);
            $table->unique(['expense_category_id', 'name'], 'expense_category_items_unique_name_per_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_category_items');
    }
};

