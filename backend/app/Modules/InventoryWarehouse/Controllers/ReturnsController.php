<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\ReturnsExchanges\Models\OrderExchange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ReturnsController extends Controller
{
    /**
     * GET /returns/order-info?identifier={waybill_number_or_order_number}
     * Fetch order details including items for returns processing.
     */
    public function getOrderInfo(Request $request)
    {
        $identifier = trim($request->query('identifier'));

        if (!$identifier) {
            return response()->json(['message' => 'يرجى إدخال رقم البوليصة أو رقم الطلب.'], 400);
        }

        // Try to find by Shipment Waybill Number
        $shipment = Shipment::where('waybill_number', $identifier)
            ->orWhere('external_waybill', $identifier)
            ->first();

        if ($shipment && $shipment->order_id) {
            $order = Order::with(['items.variant.product', 'items.variant.color', 'items.variant.size'])
                ->find($shipment->order_id);
        } else {
            // Try to find by Order Number directly
            $order = Order::with(['items.variant.product', 'items.variant.color', 'items.variant.size'])
                ->where('order_number', $identifier)
                ->first();
        }

        if (!$order) {
            return response()->json(['message' => 'لم يتم العثور على أي طلب أو شحنة بهذا الرقم.'], 404);
        }

        // Check if there is an active Return or Exchange request for this order
        $activeReturn = OrderReturn::with('items.variant.product', 'items.variant.color', 'items.variant.size')
            ->where('order_id', $order->id)
            ->whereIn('status', ['pending', 'approved', 'completed'])
            ->latest()
            ->first();

        if ($activeReturn) {
            // Format items from OrderReturnItem
            $returnItems = $activeReturn->items->map(function ($item) {
                return [
                    'variant_id'   => $item->variant_id,
                    'qty'          => $item->quantity ?? $item->qty ?? 1,
                    'variant'      => $item->variant,
                    'product_name' => $item->variant->product->name ?? 'منتج غير معروف',
                ];
            });

            return response()->json([
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'items' => $returnItems,
                    'suggested_return_type' => 'customer_return',
                    'return_request_id' => $activeReturn->id,
                ]
            ]);
        }

        $activeExchange = OrderExchange::with(['items' => function($q) {
                $q->where('direction', 'returned')->with('variant.product', 'variant.color', 'variant.size');
            }])
            ->where('order_id', $order->id)
            ->whereIn('status', ['pending', 'approved', 'completed'])
            ->latest()
            ->first();

        if ($activeExchange) {
            // Format items from OrderExchangeItem where direction = returned
            $exchangeItems = $activeExchange->items->map(function ($item) {
                return [
                    'variant_id'   => $item->variant_id,
                    'qty'          => $item->qty,
                    'variant'      => $item->variant,
                    'product_name' => $item->variant->product->name ?? 'منتج غير معروف',
                ];
            });

            return response()->json([
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'items' => $exchangeItems,
                    'suggested_return_type' => 'exchange',
                    'exchange_request_id' => $activeExchange->id,
                ]
            ]);
        }

        // Default: Shipping Return (Failed Delivery)
        // Expected to return all items that were shipped
        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'items' => $order->items,
                'suggested_return_type' => 'shipping_return',
            ]
        ]);
    }

    /**
     * POST /returns/process
     * Process the returned items into inventory.
     */
    public function processReturn(Request $request)
    {
        $validated = $request->validate([
            'order_id'      => 'required|exists:orders,id',
            'return_type'   => 'required|string', // e.g., shipping_return, customer_return, exchange
            'return_request_id' => 'nullable|exists:order_returns,id',
            'exchange_request_id' => 'nullable|exists:order_exchanges,id',
            'items'         => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty'   => 'required|integer|min:0',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $warehouse = Warehouse::where('is_active', true)->first();
        if (!$warehouse) {
            return response()->json(['message' => 'لم يتم العثور على أي مستودع نشط لاستلام المرتجعات.'], 422);
        }
        $warehouseId = $warehouse->id;

        return DB::transaction(function () use ($validated, $warehouseId, $request) {
            $order = Order::find($validated['order_id']);

            $totalReturned = 0;

            foreach ($validated['items'] as $item) {
                if ($item['qty'] <= 0) continue;

                $stock = Stock::where('variant_id', $item['variant_id'])
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    $stock = Stock::create([
                        'variant_id'   => $item['variant_id'],
                        'warehouse_id' => $warehouseId,
                        'qty'          => 0,
                        'available_quantity' => 0,
                        'reserved_quantity'  => 0,
                        'unit_cost'    => 0,
                        'created_by'   => Auth::id(),
                    ]);
                }

                $stock->qty += $item['qty'];
                $stock->available_quantity += $item['qty'];
                $stock->updated_by = Auth::id();
                $stock->save();

                StockMovement::create([
                    'stock_id'      => $stock->id,
                    'movement_type' => 'return',
                    'qty_change'    => $item['qty'],
                    'notes'         => 'استلام مرتجع لطلب #' . $order->order_number . ' - ' . ($validated['notes'] ?? $validated['return_type']),
                    'created_by'    => Auth::id(),
                ]);

                $totalReturned += $item['qty'];
            }

            if ($totalReturned > 0) {
                // If it was a shipping return, we might close the order cycle
                if ($validated['return_type'] === 'shipping_return') {
                    $order->current_status = 'return_completed';
                    $order->updated_by = Auth::id();
                    $order->save();
                }

                // If it is linked to a customer return request
                if (!empty($validated['return_request_id'])) {
                    $ret = OrderReturn::find($validated['return_request_id']);
                    if ($ret) {
                        $ret->warehouse_received_at = now();
                        // If it's just 'approved' waiting for warehouse
                        if ($ret->status === 'approved') {
                            $ret->status = 'completed'; // or whatever the flow requires
                        }
                        $ret->save();
                    }
                }

                // If it is linked to an exchange request
                if (!empty($validated['exchange_request_id'])) {
                    $exc = OrderExchange::find($validated['exchange_request_id']);
                    if ($exc) {
                        $exc->warehouse_received_at = now();
                        // Assuming exchange is done when received (or goes to shipping the new item)
                        $exc->save();
                    }
                }
            }

            return response()->json([
                'message' => 'تم استلام المرتجع وتحديث المخزون بنجاح.',
                'total_returned' => $totalReturned,
            ]);
        });
    }
}
