<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add cost_price to product_variants (needed for profitability – PRD §12, §17.5)
        if (!Schema::hasColumn('product_variants', 'cost_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->decimal('cost_price', 10, 2)->default(0)->nullable();
            });
        }

        // 2. Add sku column to products table (if missing)
        if (!Schema::hasColumn('products', 'sku')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('sku')->nullable();
            });
        }

        // 3. Add auto_return_at to orders for 4-day auto-return rule (PRD §7.5)
        if (!Schema::hasColumn('orders', 'auto_return_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('auto_return_at')->nullable();
            });
        }

        // 4. Add preparation_deadline to orders for 3PM rule (PRD §7.8)
        if (!Schema::hasColumn('orders', 'preparation_deadline')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('preparation_deadline')->nullable();
            });
        }

        if (!Schema::hasColumn('orders', 'preparation_alert_sent')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('preparation_alert_sent')->default(false)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['auto_return_at', 'preparation_deadline', 'preparation_alert_sent']);
        });
    }
};
