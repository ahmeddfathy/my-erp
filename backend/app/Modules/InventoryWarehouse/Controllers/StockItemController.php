<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InventoryWarehouse\Models\StockItem;
use App\Modules\InventoryWarehouse\Models\StockItemMovement;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StockItemController extends Controller
{
    /**
     * GET /inventory/stock-items
     */
    public function index(Request $request)
    {
        $query = StockItem::with(['variant.product', 'variant.color', 'variant.size', 'warehouse'])
            ->latest();

        if ($request->filled('store_id')) {
            $warehouseIds = \App\Modules\InventoryWarehouse\Models\Warehouse::where('store_id', $request->store_id)->pluck('id');
            $query->whereIn('warehouse_id', $warehouseIds);
        }
        if ($request->variant_id)  $query->where('variant_id', $request->variant_id);
        if ($request->status)      $query->where('status', $request->status);
        if ($request->warehouse_id) $query->where('warehouse_id', $request->warehouse_id);

        if ($request->has('is_printed')) {
            $query->where('is_printed', $request->boolean('is_printed'));
        }

        if ($request->search) {
            $query->where('qr_code', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->paginate($request->per_page ?? 50));
    }

    /**
     * POST /inventory/stock-items/generate
     * Generate QR codes for a batch of items
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'variant_id'          => 'required|exists:product_variants,id',
            'warehouse_id'        => 'nullable|exists:warehouses,id',
            'unit_cost'           => 'nullable|numeric|min:0',
            'quantity'            => 'required|integer|min:1|max:500',
        ]);

        // Build QR prefix
        $variantCode = 'V' . $validated['variant_id'];

        $items = [];
        $lastSeq = StockItem::where('variant_id', $validated['variant_id'])
            ->count();

        for ($i = 1; $i <= $validated['quantity']; $i++) {
            $seq = str_pad($lastSeq + $i, 5, '0', STR_PAD_LEFT);
            $qrCode = "MFS-{$variantCode}-{$seq}";

            // Ensure uniqueness
            while (StockItem::where('qr_code', $qrCode)->exists()) {
                $seq = str_pad(++$lastSeq + $i, 5, '0', STR_PAD_LEFT);
                $qrCode = "MFS-{$variantCode}-{$seq}";
            }

            $item = StockItem::create([
                'qr_code'             => $qrCode,
                'variant_id'          => $validated['variant_id'],
                'warehouse_id'        => $validated['warehouse_id'] ?? null,
                'unit_cost'           => $validated['unit_cost'] ?? null,
                'status'              => 'in_stock',
                'created_by'          => auth()->id(),
            ]);

            // Log movement
            StockItemMovement::create([
                'stock_item_id'  => $item->id,
                'action'         => 'received',
                'reference_type' => 'manual_entry',
                'reference_id'   => null,
                'notes'          => 'استلام قطعة جديدة في المخزون',
                'created_by'     => auth()->id(),
                'created_at'     => now(),
            ]);

            $items[] = $item;
        }

        return response()->json([
            'message' => "تم توليد {$validated['quantity']} كود QR بنجاح",
            'items'   => StockItem::with(['variant.product', 'variant.color', 'variant.size'])
                ->whereIn('id', collect($items)->pluck('id'))
                ->get(),
            'count'   => count($items),
        ], 201);
    }

    /**
     * GET /inventory/stock-items/{stockItem}
     */
    public function show(StockItem $stockItem)
    {
        return response()->json(
            $stockItem->load(['variant.product', 'variant.color', 'variant.size', 'warehouse', 'movements.creator'])
        );
    }

    /**
     * GET /inventory/stock-items/by-qr/{qrCode}
     */
    public function showByQr($qrCode)
    {
        $item = StockItem::with(['variant.product', 'variant.color', 'variant.size', 'warehouse', 'movements.creator'])
            ->where('qr_code', $qrCode)
            ->first();

        if (!$item) {
            return response()->json(['message' => 'كود QR غير موجود'], 404);
        }

        return response()->json($item);
    }

    /**
     * POST /inventory/stock-items/mark-printed
     */
    public function markPrinted(Request $request)
    {
        $validated = $request->validate([
            'item_ids'   => 'required|array|min:1',
            'item_ids.*' => 'exists:stock_items,id',
        ]);

        $now = now();
        StockItem::whereIn('id', $validated['item_ids'])->each(function ($item) use ($now) {
            $item->update([
                'is_printed'  => true,
                'printed_at'  => $now,
                'print_count' => $item->print_count + 1,
            ]);

            StockItemMovement::create([
                'stock_item_id' => $item->id,
                'action'        => 'printed',
                'notes'         => 'تم طباعة QR Code',
                'created_by'    => auth()->id(),
                'created_at'    => $now,
            ]);
        });

        return response()->json([
            'message' => 'تم تسجيل الطباعة بنجاح',
            'count'   => count($validated['item_ids']),
        ]);
    }

    /**
     * GET /inventory/stock-items/print
     * Returns printable data for QR codes
     */
    public function printItems(Request $request)
    {
        $query = StockItem::with(['variant.product', 'variant.color', 'variant.size']);

        if ($request->filled('store_id')) {
            $warehouseIds = \App\Modules\InventoryWarehouse\Models\Warehouse::where('store_id', $request->store_id)->pluck('id');
            $query->whereIn('warehouse_id', $warehouseIds);
        }
        if ($request->ids) {
            $query->whereIn('id', explode(',', $request->ids));
        } elseif ($request->variant_id) {
            $query->where('variant_id', $request->variant_id);
            if ($request->boolean('unprinted_only')) {
                $query->where('is_printed', false);
            }
        }

        $items = $query->limit(200)->get();

        return response()->json([
            'items' => $items->map(function ($item) {
                return [
                    'id'      => $item->id,
                    'qr_code' => $item->qr_code,
                    'product' => $item->variant?->product?->name ?? '—',
                    'color'   => $item->variant?->color?->name ?? '—',
                    'size'    => $item->variant?->size?->name ?? '—',
                    'cost'    => $item->unit_cost,
                ];
            }),
            'count' => $items->count(),
        ]);
    }

    /**
     * POST /inventory/stock-items/scan
     */
    public function scan(Request $request)
    {
        $validated = $request->validate([
            'qr_code' => 'required|string',
        ]);

        $item = StockItem::with(['variant.product', 'variant.color', 'variant.size', 'warehouse', 'movements'])
            ->where('qr_code', $validated['qr_code'])
            ->first();

        if (!$item) {
            return response()->json(['message' => 'كود QR غير موجود في النظام'], 404);
        }

        return response()->json([
            'item'      => $item,
            'movements' => $item->movements->take(10),
        ]);
    }

    /**
     * GET /inventory/stock-items/stats
     */
    public function stats(Request $request)
    {
        $query = StockItem::query();

        if ($request->filled('store_id')) {
            $warehouseIds = \App\Modules\InventoryWarehouse\Models\Warehouse::where('store_id', $request->store_id)->pluck('id');
            $query->whereIn('warehouse_id', $warehouseIds);
        }
        if ($request->variant_id)  $query->where('variant_id', $request->variant_id);

        return response()->json([
            'total'         => (clone $query)->count(),
            'in_stock'      => (clone $query)->where('status', 'in_stock')->count(),
            'reserved'      => (clone $query)->where('status', 'reserved')->count(),
            'shipped'       => (clone $query)->where('status', 'shipped')->count(),
            'returned'      => (clone $query)->where('status', 'returned')->count(),
            'damaged'       => (clone $query)->where('status', 'damaged')->count(),
            'printed'       => (clone $query)->where('is_printed', true)->count(),
            'not_printed'   => (clone $query)->where('is_printed', false)->count(),
        ]);
    }
}
