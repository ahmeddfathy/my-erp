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
        // Add deleted_at to customer_followups if table exists
        if (Schema::hasTable('customer_followups') && !Schema::hasColumn('customer_followups', 'deleted_at')) {
            Schema::table('customer_followups', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Add deleted_at to expense_categories
        if (Schema::hasTable('expense_categories') && !Schema::hasColumn('expense_categories', 'deleted_at')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Add deleted_at to courier_settlements if table exists
        if (Schema::hasTable('courier_settlements') && !Schema::hasColumn('courier_settlements', 'deleted_at')) {
            Schema::table('courier_settlements', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Add deleted_at to order_exchanges
        if (Schema::hasTable('order_exchanges') && !Schema::hasColumn('order_exchanges', 'deleted_at')) {
            Schema::table('order_exchanges', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Add deleted_at to order_returns
        if (Schema::hasTable('order_returns') && !Schema::hasColumn('order_returns', 'deleted_at')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('customer_followups', 'deleted_at')) {
            Schema::table('customer_followups', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('expense_categories', 'deleted_at')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('courier_settlements') && Schema::hasColumn('courier_settlements', 'deleted_at')) {
            Schema::table('courier_settlements', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('order_exchanges', 'deleted_at')) {
            Schema::table('order_exchanges', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('order_returns', 'deleted_at')) {
            Schema::table('order_returns', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
