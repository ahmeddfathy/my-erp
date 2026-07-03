<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    /**
     * POST /inventory/scan
     * Scan a QR Code or Barcode — returns Variant data + current stock balance.
     * Records the scan in stock_movements (qty_change = 0, type = scan).
     * PRD §7.1, §7.2, §7.3, §7.4
     */
    public function scan(Request $request)
    {
        $validated = $request->validate([
            'code'           => 'required|string',
            'reference_type' => 'nullable|string',
            'reference_id'   => 'nullable|integer',
        ]);

        $code = $validated['code'];

        // Search by qr_code OR barcode OR sku — PRD §7.1
        $variant = ProductVariant::with(['product', 'color', 'size'])
            ->where('qr_code', $code)
            ->orWhere('barcode', $code)
            ->orWhere('sku', $code)
            ->first();

        if (! $variant) {
            return response()->json(['message' => 'Code not found in system'], 404);
        }

        // Get stock balance — PRD §7.2
        $stock = Stock::where('variant_id', $variant->id)->first();

        // Record scan in movements — PRD §7.3 (qty_change = 0, no stock modification)
        if ($stock) {
            StockMovement::create([
                'stock_id'       => $stock->id,
                'movement_type'  => 'scan',
                'qty_change'     => 0,
                'reference_type' => $validated['reference_type'] ?? null,
                'reference_id'   => $validated['reference_id'] ?? null,
                'notes'          => 'QR/Barcode scan',
                'created_by'     => auth()->id(),
            ]);
        }

        return response()->json([
            'variant' => [
                'id'            => $variant->id,
                'sku'           => $variant->sku,
                'barcode'       => $variant->barcode,
                'qr_code'       => $variant->qr_code,
                'selling_price' => $variant->selling_price,
                'cost_price'    => $variant->cost_price,
                'is_active'     => $variant->is_active,
                'product'       => $variant->product ? [
                    'id'   => $variant->product->id,
                    'name' => $variant->product->name,
                ] : null,
                'color' => $variant->color ? [
                    'id'       => $variant->color->id,
                    'name'     => $variant->color->name,
                    'hex_code' => $variant->color->hex_code,
                ] : null,
                'size' => $variant->size ? [
                    'id'   => $variant->size->id,
                    'name' => $variant->size->name,
                ] : null,
            ],
            'stock' => $stock ? [
                'qty'          => $stock->qty,
                'warehouse_id' => $stock->warehouse_id,
                'unit_cost'    => $stock->unit_cost,
            ] : null,
        ]);
    }
}
