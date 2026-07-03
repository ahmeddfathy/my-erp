<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('shipping_cost_diffs');
        Schema::dropIfExists('shipping_company_rates');

        Schema::table('shipments', function (Blueprint $table) {
            foreach (['shipping_cost', 'actual_cost', 'cost_diff_alerted'] as $column) {
                if (Schema::hasColumn('shipments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('shipment_batches', function (Blueprint $table) {
            if (Schema::hasColumn('shipment_batches', 'total_shipping_cost')) {
                $table->dropColumn('total_shipping_cost');
            }
        });
    }

    public function down(): void
    {
        Schema::create('shipping_company_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_company_id')->constrained('shipping_companies')->cascadeOnDelete();
            $table->string('governorate');
            $table->decimal('rate', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['shipping_company_id', 'governorate']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'shipping_cost')) {
                $table->decimal('shipping_cost', 10, 2)->default(0)->after('governorate');
            }
            if (!Schema::hasColumn('shipments', 'actual_cost')) {
                $table->decimal('actual_cost', 10, 2)->nullable()->after('shipping_cost');
            }
            if (!Schema::hasColumn('shipments', 'cost_diff_alerted')) {
                $table->boolean('cost_diff_alerted')->default(false)->after('actual_cost');
            }
        });

        Schema::table('shipment_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('shipment_batches', 'total_shipping_cost')) {
                $table->decimal('total_shipping_cost', 12, 2)->default(0)->after('total_cod');
            }
        });
    }
};
