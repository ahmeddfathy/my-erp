<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->string('action'); // created, updated, status_changed, item_added, item_removed, assigned, note_added
            $table->foreignId('changed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->json('old_values')->nullable(); // Previous values
            $table->json('new_values')->nullable(); // New values
            $table->text('description')->nullable(); // Human-readable description
            $table->timestamps();
            
            // Indexes for fast queries
            $table->index('order_id');
            $table->index('action');
            $table->index('changed_by');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_audit_logs');
    }
};
