<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ WAYBILL NUMBER — already unique in original migration, skip if exists
        if (! $this->indexExists('shipments', 'shipments_waybill_number_unique')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->unique('waybill_number');
            });
        }

        // ✅ ORDER NUMBER PER STORE
        if (! $this->indexExists('orders', 'orders_store_id_order_number_unique')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unique(['store_id', 'order_number']);
            });
        }

        // ✅ STOCK (VARIANT + WAREHOUSE)
        if (! $this->indexExists('stocks', 'stocks_variant_id_warehouse_id_unique')) {
            Schema::table('stocks', function (Blueprint $table) {
                $table->unique(['variant_id', 'warehouse_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropUnique(['waybill_number']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['store_id', 'order_number']);
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropUnique(['variant_id', 'warehouse_id']);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        try {
            $driver = DB::getDriverName();

            if ($driver === 'sqlite') {
                $indexes = DB::select("PRAGMA index_list(`{$table}`)");
                foreach ($indexes as $index) {
                    if ($index->name === $indexName) {
                        return true;
                    }
                }
                return false;
            }

            // MySQL / MariaDB
            $indexes = DB::select(
                "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
                [$indexName]
            );
            return ! empty($indexes);
        } catch (\Exception $e) {
            return false;
        }
    }
};
