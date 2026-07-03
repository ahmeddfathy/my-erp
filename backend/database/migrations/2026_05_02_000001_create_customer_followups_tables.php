<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Followup Types ──
        Schema::create('followup_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained('stores')->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->text('default_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            $table->index(['store_id', 'is_active']);
        });

        // ── 2. Customer Followups ──
        Schema::create('customer_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('followup_type_id')->constrained('followup_types')->cascadeOnDelete();
            $table->timestamp('scheduled_date');
            $table->timestamp('completed_date')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled', 'missed'])->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamp('next_followup_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['store_id', 'status', 'scheduled_date']);
            $table->index(['customer_id', 'status']);
            $table->index(['order_id']);
            $table->index('scheduled_date');
        });

        // ── 3. Followup Logs ──
        Schema::create('followup_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_followup_id')->constrained('customer_followups')->cascadeOnDelete();
            $table->enum('action_type', ['call', 'sms', 'whatsapp', 'email', 'note'])->default('note');
            $table->json('contact_details')->nullable();
            $table->text('message_content')->nullable();
            $table->text('response')->nullable();
            $table->enum('status', ['successful', 'failed', 'pending'])->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            $table->index('customer_followup_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('followup_logs');
        Schema::dropIfExists('customer_followups');
        Schema::dropIfExists('followup_types');
    }
};
