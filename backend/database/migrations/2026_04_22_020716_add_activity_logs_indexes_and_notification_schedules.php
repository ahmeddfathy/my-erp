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
        // Add indexes to activity_logs table
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['entity_type', 'entity_id'], 'idx_activity_logs_entity');
            $table->index('action', 'idx_activity_logs_action');
            $table->index('created_by', 'idx_activity_logs_created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('idx_activity_logs_entity');
            $table->dropIndex('idx_activity_logs_action');
            $table->dropIndex('idx_activity_logs_created_by');
        });
    }
};
