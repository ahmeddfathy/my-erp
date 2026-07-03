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
        Schema::table('collections', function (Blueprint $table) {
            // Drop unique constraint on order_id
            $table->dropForeign(['order_id']);
            $table->dropUnique('collections_order_id_unique');
            
            // Re-add order_id as non-unique index
            $table->index('order_id');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            
            // Add new columns
            $table->string('collection_type', 50)->default('order_collection')->after('order_id');
            $table->string('reference_type', 50)->nullable()->after('collection_type');
            $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
            
            // Add shipment_id column
            $table->foreignId('shipment_id')->nullable()->after('reference_id')->constrained('shipments')->nullOnDelete();
            
            // Composite unique index
            $table->unique(['reference_type', 'reference_id'], 'collections_ref_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->dropUnique('collections_ref_unique');
            $table->dropForeign(['shipment_id']);
            $table->dropColumn(['collection_type', 'reference_type', 'reference_id', 'shipment_id']);
            
            $table->dropForeign(['order_id']);
            $table->dropIndex(['order_id']);
            
            $table->unique('order_id', 'collections_order_id_unique');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
        });
    }
};
