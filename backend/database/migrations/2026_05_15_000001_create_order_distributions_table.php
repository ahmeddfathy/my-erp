<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('assigned_at')->nullable()->after('current_owner_id');
        });

        Schema::create('order_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assigned_by')->constrained('users');
            $table->integer('total_orders')->default(0);
            $table->json('distribution_data')->nullable();
            $table->timestamps();
        });

        Schema::create('order_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')->constrained('order_distributions')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users');
            $table->string('method')->nullable();
            $table->decimal('value', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_distribution_items');
        Schema::dropIfExists('order_distributions');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('assigned_at');
        });
    }
};
