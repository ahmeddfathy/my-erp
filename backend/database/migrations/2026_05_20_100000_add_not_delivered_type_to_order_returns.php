<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add 'not_delivered' type to order_returns and make reason/reason_category nullable.
     */
    public function up(): void
    {
        // Change enum to include 'not_delivered'
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE order_returns MODIFY COLUMN `type` VARCHAR(30) NOT NULL DEFAULT 'full'");
        }

        // Make reason and reason_category nullable (for not_delivered type)
        Schema::table('order_returns', function (Blueprint $table) {
            $table->string('reason', 500)->nullable()->change();
            $table->string('reason_category', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert type column
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE order_returns MODIFY COLUMN `type` ENUM('partial', 'full') NOT NULL");
        }

        // Revert nullable
        Schema::table('order_returns', function (Blueprint $table) {
            $table->string('reason', 500)->nullable(false)->change();
            $table->string('reason_category', 50)->nullable(false)->change();
        });
    }
};
