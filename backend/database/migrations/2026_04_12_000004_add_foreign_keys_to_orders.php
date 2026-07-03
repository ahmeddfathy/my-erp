<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add foreign keys to orders table for shipping relationships
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                // Add foreign key for shipping_company_id if it doesn't exist
                if (!Schema::hasColumn('orders', 'shipping_company_id')) {
                    $table->unsignedBigInteger('shipping_company_id')->nullable()->change();
                }


                // Add foreign key for shipment_id if it doesn't exist
                if (!Schema::hasColumn('orders', 'shipment_id')) {
                    $table->unsignedBigInteger('shipment_id')->nullable()->change();
                }
            });

            // Add the actual foreign key constraints
            try {
                Schema::table('orders', function (Blueprint $table) {
                    $table->foreign('shipping_company_id')
                        ->references('id')
                        ->on('shipping_companies')
                        ->onDelete('set null');
                });
            } catch (\Exception $e) {
                // Foreign key might already exist
            }

            try {
                Schema::table('orders', function (Blueprint $table) {
                    $table->foreign('shipment_id')
                        ->references('id')
                        ->on('shipments')
                        ->onDelete('set null');
                });
            } catch (\Exception $e) {
                // Foreign key might already exist
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                try {
                    $table->dropForeign(['shipping_company_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist
                }
                
                try {
                    $table->dropForeign(['shipment_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist
                }
            });
        }
    }
};
