<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bosta_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->string('bosta_id')->nullable();
            $table->string('tracking_number')->nullable();
            $table->integer('state')->nullable();
            $table->string('type')->nullable();
            $table->string('business_reference')->nullable();
            $table->json('payload')->nullable();
            $table->string('processing_status')->nullable();
            $table->text('processing_error')->nullable();
            $table->datetime('event_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bosta_webhook_events');
    }
};
