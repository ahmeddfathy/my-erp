<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Shipping Companies ────────────────────────────────────────────────
        Schema::create('shipping_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // ── Shipments ─────────────────────────────────────────────────────────
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('waybill_number')->unique(); // رقم البوليصة
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('shipping_company_id')->nullable()->constrained('shipping_companies')->nullOnDelete();
            $table->string('type')->default('manual'); // manual | integrated
            $table->string('status')->default('created'); // created | out_for_delivery | delivered | returned | failed
            $table->string('governorate')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // ── Add proper FKs to orders table ────────────────────────────────────
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('shipping_company_id')->references('id')->on('shipping_companies')->nullOnDelete();
            $table->foreign('shipment_id')->references('id')->on('shipments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['shipping_company_id']);
            $table->dropForeign(['shipment_id']);
        });
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('shipping_companies');
    }
};
