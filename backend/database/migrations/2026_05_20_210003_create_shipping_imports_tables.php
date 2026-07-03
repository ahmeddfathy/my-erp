<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_imports', function (Blueprint $table) {
            $table->id();
            $table->string('original_filename');
            $table->string('file_path');
            $table->string('shipping_company')->nullable();
            $table->foreignId('batch_id')->nullable()->constrained('shipment_batches')->nullOnDelete();
            $table->json('column_mapping');
            $table->json('status_mapping')->nullable();
            $table->string('tracking_column_type')->default('bosta_tracking');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->enum('status', ['pending','processing','completed','reverted','failed'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('reverted_at')->nullable();
            $table->foreignId('reverted_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('shipping_import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('shipping_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('tracking_number');
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->json('old_data');
            $table->json('new_data');
            $table->enum('result', ['success','skipped','failed']);
            $table->string('failure_reason')->nullable();
            $table->boolean('reverted')->default(false);
            $table->timestamp('reverted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_import_logs');
        Schema::dropIfExists('shipping_imports');
    }
};
