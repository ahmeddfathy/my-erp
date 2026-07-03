<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\Request;

class StockAlertController extends Controller
{
    /**
     * GET /inventory/alerts/low-stock
     * Returns stocks at or below their per-variant threshold (PRD §13.3).
     */
    public function lowStock(Request $request)
    {
        $lowStockItems = Stock::with(['variant.product', 'variant.color', 'variant.size', 'warehouse'])
            ->get()
            ->groupBy('variant_id')
            ->map(function ($stocks) {
                $first = $stocks->first();
                $threshold = $stocks
                    ->pluck('low_stock_threshold')
                    ->filter(fn($value) => $value !== null)
                    ->max() ?? 5;
                $availableQty = $stocks->sum(fn($stock) => (int) ($stock->available_quantity ?? $stock->qty ?? 0));

                if ($availableQty > $threshold) {
                    return null;
                }

                return [
                    'stock_id'        => $first->id,
                    'variant_id'      => $first->variant_id,
                    'product_name'    => $first->variant->product->name ?? 'N/A',
                    'color'           => $first->variant->color->name ?? null,
                    'size'            => $first->variant->size->name ?? null,
                    'sku'             => $first->variant->sku,
                    'warehouse'       => $stocks
                        ->map(fn($stock) => $stock->warehouse->name ?? 'Default')
                        ->unique()
                        ->implode('، '),
                    'current_qty'     => $availableQty,
                    'threshold'       => $threshold,
                    'is_out_of_stock' => $availableQty === 0,
                ];
            })
            ->filter()
            ->sortBy('current_qty')
            ->values()
            ->all();

        return response()->json([
            'count'  => count($lowStockItems),
            'alerts' => $lowStockItems,
        ]);
    }

    /**
     * PUT /inventory/alerts/threshold/{stock}
     * Set a custom low-stock threshold for a specific stock record.
     * Sends low_stock notification if stock is now at or below the new threshold.
     */
    public function setThreshold(Request $request, Stock $stock)
    {
        $request->validate(['threshold' => 'required|integer|min:0']);

        $stock->update(['low_stock_threshold' => $request->threshold]);
        $stock->refresh();

        $notified = false;
        if ($stock->isLowStock()) {
            $stock->load(['variant.product', 'variant.color', 'variant.size']);
            $productName = $stock->variant->product->name ?? 'N/A';
            $sku         = $stock->variant->sku ?? 'N/A';

            app(NotificationService::class)->lowStockAlert(
                $productName,
                $sku,
                $stock->qty,
                $stock->low_stock_threshold
            );
            $notified = true;
        }

        return response()->json([
            'message'   => 'Threshold updated',
            'stock_id'  => $stock->id,
            'threshold' => $stock->low_stock_threshold,
            'notified'  => $notified,
        ]);
    }
}
