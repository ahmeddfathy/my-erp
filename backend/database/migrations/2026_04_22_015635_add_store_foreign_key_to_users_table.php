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
        Schema::table('users', function (Blueprint $table) {
            // Add foreign key constraint to stores
            $table->foreign('assigned_store_id')
                  ->references('id')
                  ->on('stores')
                  ->nullOnDelete();
            
            // Add index for assigned_store_id
            $table->index('assigned_store_id', 'idx_users_assigned_store');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop foreign key and index
            $table->dropForeign(['assigned_store_id']);
            $table->dropIndex('idx_users_assigned_store');
        });
    }
};
