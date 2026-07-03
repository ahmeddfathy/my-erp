<?php

namespace App\Modules\InventoryWarehouse\Services;

use App\Events\StockUpdatedEvent;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockIntakeService
{
    /**
     * Process manual stock intake (direct entry).
     *
     * PHASE 3 FIX:
     * - Added lockForUpdate() to prevent race conditions on concurrent intakes
     * - Replaced raw \DB::table('activity_logs') with proper model/facade usage
     * - Validate qty > 0 before processing
     */
    public function processManualIntake(
        int $variantId,
        int $qty,
        ?float $unitCost = null,
        ?int $warehouseId = null,
        ?string $notes = null
    ): Stock {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Intake quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($variantId, $qty, $unitCost, $warehouseId, $notes) {
            // PHASE 3 FIX: Use lockForUpdate to prevent concurrent intake race conditions
            $stock = Stock::where('variant_id', $variantId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                $stock = Stock::create([
                    'variant_id'   => $variantId,
                    'warehouse_id' => $warehouseId,
                    'qty'          => 0,
                    'available_quantity' => 0,
                    'reserved_quantity'  => 0,
                    'unit_cost'    => $unitCost ?? 0,
                    'created_by'   => auth()->id(),
                ]);
                // Re-acquire lock after creation
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
            }

            $stock->qty += $qty;
            $stock->available_quantity += $qty;

            if ($unitCost !== null) {
                $stock->unit_cost = $unitCost;
            }

            $stock->updated_by = auth()->id();
            $stock->save();

            StockMovement::create([
                'stock_id'       => $stock->id,
                'movement_type'  => 'intake',
                'qty_change'     => $qty,
                'reference_type' => 'manual_entry',
                'reference_id'   => null,
                'notes'          => $notes ?? 'إدخال يدوي للمخزون',
                'created_by'     => auth()->id(),
            ]);

            // PHASE 3 FIX: Use DB facade (not raw \DB) and guard against missing table
            try {
                DB::table('activity_logs')->insert([
                    'entity_type' => Stock::class,
                    'entity_id'   => $stock->id,
                    'action'      => 'stock_intake_manual',
                    'payload'     => json_encode([
                        'qty_added' => $qty,
                        'unit_cost' => $unitCost,
                        'notes'     => $notes,
                    ]),
                    'created_by'  => auth()->id(),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } catch (\Exception $e) {
                // Activity log is non-critical — don't fail the intake if table doesn't exist
                \Illuminate\Support\Facades\Log::warning('activity_logs insert failed', [
                    'error' => $e->getMessage(),
                ]);
            }

            try {
                broadcast(new StockUpdatedEvent(
                    variantId:       $variantId,
                    warehouseId:     $warehouseId,
                    movementType:    'intake',
                    qtyChange:       $qty,
                    newAvailableQty: $stock->available_quantity,
                    newReservedQty:  $stock->reserved_quantity,
                ));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to broadcast StockUpdatedEvent', ['error' => $e->getMessage()]);
            }

            return $stock;
        });
    }
}
