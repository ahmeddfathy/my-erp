<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Events\StockUpdatedEvent;
use App\Http\Controllers\Controller;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /** GET /inventory/balances — Req 6.2, 23.4 */
    public function balances(Request $request)
    {
        $query = Stock::with(['variant.product', 'variant.color', 'variant.size', 'warehouse'])
            ->orderBy('qty', 'desc');

        if ($request->filled('store_id')) {
            $warehouseIds = \App\Modules\InventoryWarehouse\Models\Warehouse::where('store_id', $request->store_id)->pluck('id');
            $query->whereIn('warehouse_id', $warehouseIds);
        }
        if ($request->warehouse_id) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->variant_id) {
            $query->where('variant_id', $request->variant_id);
        }
        if ($request->product_id) {
            $query->whereHas('variant', fn($q) => $q->where('product_id', $request->product_id));
        }

        return response()->json($query->paginate(50));
    }

    /** GET /inventory/movements — Req 23.4 */
    public function movements(Request $request)
    {
        $query = StockMovement::with(['stock.variant.product', 'stock.variant.color', 'stock.variant.size'])
            ->latest();

        if ($request->filled('store_id')) {
            $warehouseIds = \App\Modules\InventoryWarehouse\Models\Warehouse::where('store_id', $request->store_id)->pluck('id');
            $query->whereHas('stock', fn($q) => $q->whereIn('warehouse_id', $warehouseIds));
        }
        if ($request->stock_id) {
            $query->where('stock_id', $request->stock_id);
        }
        if ($request->movement_type) {
            $query->where('movement_type', $request->movement_type);
        }
        if ($request->variant_id) {
            $query->whereHas('stock', fn($q) => $q->where('variant_id', $request->variant_id));
        }

        return response()->json($query->paginate(50));
    }

    /** GET /inventory/warehouses — Req 6.1 (scoped store sees own + legacy rows with null store_id) */
    public function warehouses(Request $request)
    {
        $query = Warehouse::withCount('stocks');

        if ($request->filled('store_id')) {
            $sid = $request->store_id;
            $query->where(function ($q) use ($sid) {
                $q->where('store_id', $sid)->orWhereNull('store_id');
            });
        }

        return response()->json($query->paginate(50));
    }

    /** GET /inventory/warehouses/{warehouse} — Req 6.1 */
    public function showWarehouse(Warehouse $warehouse)
    {
        return response()->json($warehouse->loadCount('stocks'));
    }

    /** POST /inventory/warehouses — Req 6.1 */
    public function storeWarehouse(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'location'  => 'nullable|string|max:255',
            'store_id'  => 'nullable|exists:stores,id',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouse = Warehouse::create(array_merge($validated, ['created_by' => auth()->id()]));
        return response()->json(['message' => 'Warehouse created', 'warehouse' => $warehouse], 201);
    }

    /** PUT /inventory/warehouses/{warehouse} — Req 6.1 */
    public function updateWarehouse(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'location'  => 'nullable|string|max:255',
            'store_id'  => 'nullable|exists:stores,id',
            'is_active' => 'sometimes|boolean',
        ]);

        $warehouse->update(array_merge($validated, ['updated_by' => auth()->id()]));
        return response()->json(['message' => 'Warehouse updated', 'warehouse' => $warehouse]);
    }

    /** DELETE /inventory/warehouses/{warehouse} — Req 6.1 */
    public function destroyWarehouse(Warehouse $warehouse)
    {
        if ($warehouse->stocks()->exists()) {
            return response()->json(['message' => 'Cannot delete warehouse with existing stock'], 422);
        }
        $warehouse->delete();
        return response()->json(['message' => 'Warehouse deleted']);
    }

    /**
     * POST /inventory/adjust — Req 6.3
     * Manual stock adjustment with movement log.
     */
    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'variant_id'    => 'required|exists:product_variants,id',
            'warehouse_id'  => 'required|exists:warehouses,id',
            'qty_change'    => 'required|integer|not_in:0',
            'unit_cost'     => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string|max:1000',
            'movement_type' => 'nullable|string|max:50',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            // PHASE 2 FIX: Use lockForUpdate to prevent race conditions on concurrent adjustments
            $stock = Stock::where('variant_id', $validated['variant_id'])
                ->where('warehouse_id', $validated['warehouse_id'])
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                // Create with lock — use updateOrCreate inside transaction to stay safe
                $stock = Stock::firstOrCreate(
                    [
                        'variant_id'   => $validated['variant_id'],
                        'warehouse_id' => $validated['warehouse_id'],
                    ],
                    [
                        'qty'        => 0,
                        'available_quantity' => 0,
                        'reserved_quantity'  => 0,
                        'unit_cost'  => 0,
                        'created_by' => auth()->id(),
                    ]
                );
                // Re-acquire lock after creation
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
            }

            $newQty = $stock->qty + $validated['qty_change'];
            $newAvailable = $stock->available_quantity + $validated['qty_change'];

            if ($newQty < 0 || $newAvailable < 0) {
                return response()->json(['message' => 'التعديل سيؤدي إلى رصيد سالب'], 422);
            }

            $stock->qty = $newQty;
            $stock->available_quantity = $newAvailable;

            if ($request->filled('unit_cost')) {
                $stock->unit_cost = $validated['unit_cost'];
            }

            $stock->updated_by = auth()->id();
            $stock->save();

            $movementType = $validated['movement_type'] ?? ($validated['qty_change'] > 0 ? 'intake' : 'adjustment');

            $movement = StockMovement::create([
                'stock_id'      => $stock->id,
                'movement_type' => $movementType,
                'qty_change'    => $validated['qty_change'],
                'notes'         => $validated['notes'] ?? null,
                'created_by'    => auth()->id(),
            ]);

            try {
                broadcast(new StockUpdatedEvent(
                    variantId:       $validated['variant_id'],
                    warehouseId:     $validated['warehouse_id'],
                    movementType:    $movementType,
                    qtyChange:       $validated['qty_change'],
                    newAvailableQty: $stock->available_quantity,
                    newReservedQty:  $stock->reserved_quantity,
                ));
            } catch (\Exception $e) {
                \Log::warning('Failed to broadcast StockUpdatedEvent', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'message'   => 'تم تحديث المخزون بنجاح',
                'stock'     => $stock,
                'movement'  => $movement,
            ]);
        });
    }
}
