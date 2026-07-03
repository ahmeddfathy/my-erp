<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\Catalog\Models\ProductVariant;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        // ── Warehouses ────────────────────────────────────────────────────────
        $adminId = \App\Models\User::where('email', 'admin@mutfasla.com')->value('id') ?? 
                   \App\Models\User::first()?->id;

        $storeId = Store::query()->orderBy('id')->value('id');

        $mainWarehouse = Warehouse::firstOrCreate(
            ['name' => 'المخزن الرئيسي'],
            [
                'location' => 'القاهرة - المعادي',
                'is_active' => true,
                'created_by' => $adminId,
                'store_id' => $storeId,
            ]
        );

        Warehouse::firstOrCreate(
            ['name' => 'مخزن الإسكندرية'],
            [
                'location' => 'الإسكندرية - سيدي جابر',
                'is_active' => true,
                'created_by' => $adminId,
                'store_id' => $storeId,
            ]
        );

        if ($storeId) {
            Warehouse::query()
                ->whereIn('name', ['المخزن الرئيسي', 'مخزن الإسكندرية'])
                ->whereNull('store_id')
                ->update(['store_id' => $storeId]);
        }

        // ── Stock per variant ─────────────────────────────────────────────────
        // Realistic quantities: some high, some low (to trigger alerts), some zero
        $variants = ProductVariant::all();

        $qtyMap = []; // track index for variety
        $i = 0;

        foreach ($variants as $variant) {
            // Vary quantities to make data interesting
            $qty = match ($i % 5) {
                0 => rand(15, 40),  // healthy stock
                1 => rand(8, 14),   // moderate
                2 => rand(3, 5),    // low stock (will trigger alert)
                3 => rand(1, 2),    // critical
                4 => 0,             // out of stock
            };

            $stock = Stock::firstOrCreate(
                ['variant_id' => $variant->id, 'warehouse_id' => $mainWarehouse->id],
                [
                    'qty'                 => $qty,
                    'unit_cost'           => $variant->cost_price,
                    'low_stock_threshold' => 5,
                    'created_by'          => $adminId,
                ]
            );

            // Log initial intake movement
            if ($stock->wasRecentlyCreated && $qty > 0) {
                StockMovement::create([
                    'stock_id'       => $stock->id,
                    'movement_type'  => 'intake',
                    'qty_change'     => $qty,
                    'reference_type' => 'initial_seed',
                    'reference_id'   => null,
                    'created_by'     => $adminId,
                ]);
            }

            $i++;
        }
    }
}
