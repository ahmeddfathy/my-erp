<?php

namespace App\Modules\ReturnsExchanges\Controllers;

use App\Events\ExpenseCreatedEvent;
use App\Events\ReturnStatusChangedEvent;
use App\Events\StockUpdatedEvent;
use App\Http\Controllers\Controller;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\ReturnsExchanges\Models\OrderExchange;
use App\Modules\ReturnsExchanges\Models\OrderExchangeItem;
use App\Modules\ReturnsExchanges\Models\CustomerRefund;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\InventoryWarehouse\Services\ReservationService;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Accounting\Models\Expense;
use App\Modules\InventoryWarehouse\Exceptions\InsufficientStockException;
use App\Modules\InventoryWarehouse\Models\WarehouseTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnExchangeController extends Controller
{
    public function __construct(
        protected ReservationService $reservationService,
        protected NotificationService $notificationService,
    ) {}

    // ── Returns ──────────────────────────────────────────────────────────────

    /** GET /returns */
    public function indexReturns(Request $request)
    {
        $query = OrderReturn::with(['order.store', 'items.variant.product', 'items.variant.color', 'items.variant.size', 'creator'])
            ->latest();

        if ($request->status)   $query->where('status', $request->status);
        if ($request->type)     $query->where('type', $request->type);
        if ($request->order_id) $query->where('order_id', $request->order_id);

        if ($request->date_from) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to)   $query->whereDate('created_at', '<=', $request->date_to);

        return response()->json($query->paginate(20));
    }

    /** GET /returns/{return} */
    public function showReturn(OrderReturn $return)
    {
        return response()->json($return->load([
            'order.items.variant.product',
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'creator',
            'approver',
        ]));
    }

    /**
     * POST /returns — Create a return (partial or full)
     * PRD §16 — تسجيل المرتجع الجزئي / الكلي مع السبب
     *
     * PHASE 2 FIX: Added authorization check — only order owner or admin can create return.
     */
    public function storeReturn(Request $request)
    {
        if ($request->input('reason_category') === 'other' && $request->filled('custom_reason') && !$request->filled('reason')) {
            $request->merge(['reason' => $request->input('custom_reason')]);
        }

        $validated = $request->validate([
            'order_id'               => 'required|exists:orders,id',
            'type'                   => 'required|in:partial,full,not_delivered',
            'reason'                 => 'required_unless:type,not_delivered|nullable|string|max:500',
            'reason_category'        => 'required_unless:type,not_delivered|nullable|in:quality,size,color,damaged,wrong_product,customer_changed_mind,late_delivery,other',
            'custom_reason'          => 'nullable|string|max:500',
            'notes'                  => 'nullable|string',
            'shipping_fee'           => 'nullable|numeric|min:0',
            'actual_shipping_cost'   => 'nullable|numeric|min:0',
            'shipping_fee_bearer'    => 'nullable|in:customer,store',
            'items'                  => 'required|array|min:1',
            'items.*.variant_id'     => 'required|exists:product_variants,id',
            'items.*.qty'            => 'required|integer|min:1',
            'items.*.unit_price'     => 'nullable|numeric|min:0',
            'items.*.returned_to_stock' => 'nullable|boolean',
            'items.*.condition'      => 'nullable|in:good,damaged,defective',
        ]);

        $shippingBearer = $validated['shipping_fee_bearer'] ?? 'customer';

        $order = Order::findOrFail($validated['order_id']);

        if ($validated['type'] !== 'not_delivered' && $order->current_status !== 'delivered') {
            return response()->json([
                'message' => 'لا يمكن إنشاء طلب استرجاع (كلي أو جزئي) إلا إذا كانت حالة الطلب متسلم (delivered).'
            ], 422);
        }

        // Flexible permission check — any user with view permission or owning the order can submit
        $user = auth()->user();
        if (! $user->can('orders.view') && ! $user->can('orders.view_all') && (int) $order->current_owner_id !== (int) $user->id) {
            return response()->json(['message' => 'غير مصرح لك بإنشاء مرتجع لهذا الأوردر.'], 403);
        }

        $hasActiveRequest = OrderReturn::where('order_id', $order->id)
            ->whereIn('status', [OrderReturn::STATUS_PENDING, OrderReturn::STATUS_APPROVED, OrderReturn::STATUS_WAREHOUSE_RECEIVED])
            ->exists()
            || OrderExchange::where('order_id', $order->id)
            ->whereIn('status', [OrderExchange::STATUS_PENDING, OrderExchange::STATUS_APPROVED, OrderExchange::STATUS_WAREHOUSE_RECEIVED])
            ->exists();

        if ($hasActiveRequest) {
            return response()->json([
                'message' => 'يوجد بالفعل طلب استرجاع أو استبدال قيد المعالجة لهذا الأوردر.'
            ], 422);
        }

        $orderItemsMap = $order->items()->get()->keyBy('variant_id');
        foreach ($validated['items'] as $item) {
            if (! $orderItemsMap->has($item['variant_id'])) {
                return response()->json([
                    'message' => "المنتج (variant_id: {$item['variant_id']}) غير موجود في هذا الطلب.",
                ], 422);
            }
            $orderedQty = $orderItemsMap[$item['variant_id']]->qty;
            if ($item['qty'] > $orderedQty) {
                return response()->json([
                    'message' => "الكمية المطلوب استرجاعها ({$item['qty']}) تتجاوز الكمية المشتراة ({$orderedQty}).",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $shippingFee = $validated['shipping_fee'] ?? 0;

            $return = OrderReturn::create([
                'order_id'             => $order->id,
                'type'                 => $validated['type'],
                'reason'               => $validated['reason'] ?? null,
                'reason_category'      => $validated['reason_category'] ?? null,
                'notes'                => $validated['notes'] ?? null,
                'shipping_fee'         => $validated['type'] === 'not_delivered' ? 0 : $shippingFee,
                'actual_shipping_cost' => $validated['actual_shipping_cost'] ?? 0,
                'shipping_fee_bearer'  => $shippingBearer,
                'status'               => 'pending',
                'created_by'           => auth()->id(),
            ]);

            $totalRefund = 0;

            foreach ($validated['items'] as $itemData) {
                $unitPrice = $itemData['unit_price']
                    ?? $order->items()->where('variant_id', $itemData['variant_id'])->value('unit_price')
                    ?? 0;

                $refundAmount = $validated['type'] === 'not_delivered' ? 0 : ($unitPrice * $itemData['qty']);

                $condition = $itemData['condition'] ?? 'good';
                $returnedToStock = $itemData['returned_to_stock'] ?? ($condition === 'good');

                $return->items()->create([
                    'variant_id'        => $itemData['variant_id'],
                    'quantity'          => $itemData['qty'],
                    'unit_price'        => $unitPrice,
                    'refund_amount'     => $refundAmount,
                    'returned_to_stock' => $returnedToStock,
                    'condition'         => $condition,
                ]);

                $totalRefund += $refundAmount;
            }

            // If store bears the shipping fee, do NOT deduct shipping fee from customer refund!
            $totalRefundAmount = $validated['type'] === 'not_delivered' ? 0 : ($shippingBearer === 'store' ? $totalRefund : max(0, $totalRefund - $shippingFee));
            $return->update(['total_amount' => $totalRefundAmount]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $return->id,
                kind:        'return',
                action:      'created',
                orderId:     $order->id,
                orderNumber: $order->order_number ?? '',
                newStatus:   'pending',
            ));

            return response()->json([
                'message' => $validated['type'] === 'not_delivered' ? 'تم تسجيل المرتجع بنجاح (لم يستلم)' : 'Return created successfully',
                'return'  => $return->load('items.variant.product', 'items.variant.color', 'items.variant.size'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء تسجيل المرتجع، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    public function approveReturn(Request $request, OrderReturn $return)
    {
        if (!auth()->user()->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بالموافقة على هذا المرتجع.'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'notes'  => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $return->update([
                'status'      => $validated['status'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'notes'       => $validated['notes'] ?? $return->notes,
                'updated_by'  => auth()->id(),
            ]);

            // Transition parent order status
            if ($validated['status'] === 'approved') {
                $return->order->update([
                    'current_status' => 'return_approved',
                    'updated_by'     => auth()->id(),
                ]);

                // 1. Create Warehouse Receiving Task for return items (Bypassed per user request)
                /*
                WarehouseTask::create([
                    'order_id'   => $return->order_id,
                    'return_id'  => $return->id,
                    'status'     => 'pending',
                    'created_by' => auth()->id(),
                    'notes'      => 'استلام بضاعة مرتجعة للطلب #' . ($return->order->order_number ?? $return->order_id),
                ]);
                */

                // 2. Immediately record Expense if the store bears the shipping fee
                if ($return->shipping_fee_bearer === 'store' && $return->shipping_fee > 0) {
                    Expense::create([
                        'category'       => 'خسائر شحن مرتجعات',
                        'sub_category'   => 'شحن استرجاع #' . $return->id,
                        'amount'         => $return->shipping_fee,
                        'description'    => 'مصاريف شحن مرتجع يتحملها المتجر للطلب #' . ($return->order->order_number ?? $return->order_id),
                        'store_id'       => $return->order->store_id,
                        'reference_type' => 'order_return',
                        'reference_id'   => $return->id,
                        'expense_scope'  => Expense::SCOPE_BUSINESS,
                        'expense_date'   => now()->toDateString(),
                        'created_by'     => auth()->id(),
                    ]);
                }

            }

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $return->id,
                kind:        'return',
                action:      $validated['status'],
                orderId:     $return->order_id,
                orderNumber: $return->order->order_number ?? '',
                newStatus:   $validated['status'],
            ));

            return response()->json([
                'message' => "Return {$validated['status']}",
                'return'  => $return->fresh()->load('items', 'approver'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء معالجة طلب المرتجع، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    public function resetReturn(Request $request, OrderReturn $return)
    {
        if (!auth()->user()->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بإعادة تعيين هذا المرتجع.'], 403);
        }

        if ($return->status !== 'approved') {
            return response()->json(['message' => 'يمكن فقط إعادة تعيين الطلبات المعتمدة (approved).'], 422);
        }

        $task = WarehouseTask::where('return_id', $return->id)->first();
        if ($task && $task->status !== 'pending') {
            return response()->json(['message' => 'لا يمكن إعادة التعيين لأن مهمة المخزن بدأت بالفعل أو اكتملت.'], 422);
        }

        DB::beginTransaction();
        try {
            if ($task) {
                $task->delete();
            }

            Expense::where('reference_type', 'order_return')
                ->where('reference_id', $return->id)
                ->delete();

            $newStatus = $return->type === 'not_delivered' ? 'not_delivered_return' : 'returned';
            $return->order->update([
                'current_status' => $newStatus,
                'updated_by'     => auth()->id(),
            ]);

            $return->update([
                'status'      => 'pending',
                'approved_by' => null,
                'approved_at' => null,
                'updated_by'  => auth()->id(),
            ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $return->id,
                kind:        'return',
                action:      'reset',
                orderId:     $return->order_id,
                orderNumber: $return->order->order_number ?? '',
                newStatus:   'pending',
            ));

            return response()->json([
                'message' => 'تم إعادة تعيين المرتجع بنجاح إلى قيد المراجعة.',
                'return'  => $return->fresh()->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء إعادة تعيين المرتجع، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    // ── Exchanges ────────────────────────────────────────────────────────────

    /** GET /exchanges */
    public function indexExchanges(Request $request)
    {
        $query = OrderExchange::with([
            'order.store', 
            'items.variant.product', 
            'items.variant.color', 
            'items.variant.size', 
            'creator',
            'accountantApprover',
            'refundApprover',
            'cashAccount',
        ])->latest();

        // Support both refund_status and legacy status filters
        if ($request->refund_status) {
            $query->where('refund_status', $request->refund_status);
        } elseif ($request->status === 'warehouse_received') {
            $query->where('refund_status', 'warehouse_received')
                  ->where('refund_amount', '>', 0);
        } elseif ($request->status === 'accountant_approved') {
            $query->where(function($q) {
                $q->where('refund_status', 'accountant_approved')
                  ->orWhere('refund_status', 'paid');
            })->where('refund_amount', '>', 0);
        } elseif ($request->status) {
            $query->where('status', $request->status);
        }
        
        if ($request->order_id) {
            $query->where('order_id', $request->order_id);
        }

        $result = $query->paginate(20);
        
        // Add refundApprover alias for frontend compatibility
        $result->getCollection()->transform(function ($exchange) {
            if ($exchange->refundApprover) {
                $exchange->refund_approver = $exchange->refundApprover;
            }
            return $exchange;
        });

        return response()->json($result);
    }

    /** GET /exchanges/{exchange} */
    public function showExchange(OrderExchange $exchange)
    {
        return response()->json($exchange->load([
            'order.items.variant.product',
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'newOrder',
            'creator',
            'approver',
        ]));
    }

    public function storeExchange(Request $request)
    {
        if ($request->input('reason_category') === 'other' && $request->filled('custom_reason') && !$request->filled('reason')) {
            $request->merge(['reason' => $request->input('custom_reason')]);
        }

        $validated = $request->validate([
            'order_id'                     => 'required|exists:orders,id',
            'reason'                       => 'required|string|max:500',
            'reason_category'              => 'required|in:quality,size,color,damaged,wrong_product,customer_changed_mind,late_delivery,other',
            'custom_reason'                => 'nullable|string|max:500',
            'notes'                        => 'nullable|string',
            'shipping_fee'                 => 'nullable|numeric|min:0',
            'actual_shipping_cost'         => 'nullable|numeric|min:0',
            'shipping_fee_bearer'          => 'nullable|in:customer,store',
            'returned_items'               => 'required|array|min:1',
            'returned_items.*.variant_id'  => 'required|exists:product_variants,id',
            'returned_items.*.qty'         => 'required|integer|min:1',
            'returned_items.*.returned_to_stock' => 'required|boolean',
            'returned_items.*.condition'   => 'nullable|in:good,damaged,defective',
            'replacement_items'            => 'required|array|min:1',
            'replacement_items.*.variant_id' => 'required|exists:product_variants,id',
            'replacement_items.*.qty'      => 'required|integer|min:1',
            'replacement_items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $shippingBearer = $validated['shipping_fee_bearer'] ?? 'customer';

        $order = Order::findOrFail($validated['order_id']);

        if ($order->current_status !== 'delivered') {
            return response()->json([
                'message' => 'لا يمكن إنشاء طلب استبدال إلا إذا كانت حالة الطلب متسلم (delivered).'
            ], 422);
        }

        // Flexible permission check — any user with view permission or owning the order can submit
        $user = auth()->user();
        if (! $user->can('orders.view') && ! $user->can('orders.view_all') && (int) $order->current_owner_id !== (int) $user->id) {
            return response()->json(['message' => 'غير مصرح لك بإنشاء استبدال لهذا الأوردر.'], 403);
        }

        $hasActiveRequest = OrderReturn::where('order_id', $order->id)
            ->whereIn('status', [OrderReturn::STATUS_PENDING, OrderReturn::STATUS_APPROVED, OrderReturn::STATUS_WAREHOUSE_RECEIVED])
            ->exists()
            || OrderExchange::where('order_id', $order->id)
            ->whereIn('status', [OrderExchange::STATUS_PENDING, OrderExchange::STATUS_APPROVED, OrderExchange::STATUS_WAREHOUSE_RECEIVED])
            ->exists();

        if ($hasActiveRequest) {
            return response()->json([
                'message' => 'يوجد بالفعل طلب استرجاع أو استبدال قيد المعالجة لهذا الأوردر.'
            ], 422);
        }

        // تحقق من أن المنتجات المرتجعة موجودة في الأوردر والكميات صحيحة
        $orderItemsMap = $order->items()->get()->keyBy('variant_id');
        foreach ($validated['returned_items'] as $item) {
            if (! $orderItemsMap->has($item['variant_id'])) {
                return response()->json([
                    'message' => "المنتج (variant_id: {$item['variant_id']}) غير موجود في هذا الطلب.",
                ], 422);
            }
            $orderedQty = $orderItemsMap[$item['variant_id']]->qty;
            if ($item['qty'] > $orderedQty) {
                return response()->json([
                    'message' => "الكمية المطلوب استبدالها ({$item['qty']}) تتجاوز الكمية المشتراة ({$orderedQty}).",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $shippingFee = $validated['shipping_fee'] ?? 0;

            $exchange = OrderExchange::create([
                'order_id'             => $order->id,
                'reason'               => $validated['reason'],
                'reason_category'      => $validated['reason_category'],
                'notes'                => $validated['notes'] ?? null,
                'shipping_fee'         => $shippingFee,
                'actual_shipping_cost' => $validated['actual_shipping_cost'] ?? 0,
                'shipping_fee_bearer'  => $shippingBearer,
                'status'               => 'pending',
                'created_by'           => auth()->id(),
            ]);

            $returnedTotal = 0;
            $replacementTotal = 0;
            $itemsForReservation = [];

            // Returned items
            foreach ($validated['returned_items'] as $item) {
                $unitPrice = $order->items()->where('variant_id', $item['variant_id'])->value('unit_price') ?? 0;
                $returnedTotal += ($unitPrice * $item['qty']);

                $exchange->items()->create([
                    'direction'         => 'returned',
                    'variant_id'        => $item['variant_id'],
                    'qty'               => $item['qty'],
                    'unit_price'        => $unitPrice,
                    'returned_to_stock' => $item['returned_to_stock'],
                    'condition'         => $item['condition'] ?? 'good',
                ]);
            }

            // Replacement items
            foreach ($validated['replacement_items'] as $item) {
                $variant = \App\Modules\Catalog\Models\ProductVariant::findOrFail($item['variant_id']);
                $unitPrice = $item['unit_price'] ?? $variant->selling_price;
                $replacementTotal += ($unitPrice * $item['qty']);

                $exchange->items()->create([
                    'direction'         => 'replacement',
                    'variant_id'        => $item['variant_id'],
                    'qty'               => $item['qty'],
                    'unit_price'        => $unitPrice,
                    'returned_to_stock' => false,
                    'condition'         => 'good',
                ]);

                $itemsForReservation[] = [
                    'variant_id' => $item['variant_id'],
                    'qty'        => $item['qty'],
                ];
            }

            $exchange->update([
                'price_difference' => $replacementTotal - $returnedTotal,
            ]);

            // Reserve replacement stock immediately so it can't be taken by other orders
            $this->reservationService->reserveForExchange($exchange->id, $itemsForReservation);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $exchange->id,
                kind:        'exchange',
                action:      'created',
                orderId:     $order->id,
                orderNumber: $order->order_number ?? '',
                newStatus:   'pending',
            ));

            return response()->json([
                'message'  => 'Exchange created successfully',
                'exchange' => $exchange->load('items.variant.product'),
            ], 201);
        } catch (InsufficientStockException $e) {
            DB::rollBack();
            preg_match('/variant_id: (\d+).*Available: (\d+).*Requested: (\d+)/i', $e->getMessage(), $m);
            $variantId = $m[1] ?? '؟';
            $available = $m[2] ?? '0';
            $requested = $m[3] ?? '؟';
            $sku = \DB::table('product_variants')->where('id', $variantId)->value('sku') ?? "variant #{$variantId}";
            return response()->json([
                'message' => "المخزون غير كافٍ للمنتج البديل ({$sku}). المتاح: {$available}، المطلوب: {$requested}.",
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء تسجيل الاستبدال، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    public function approveExchange(Request $request, OrderExchange $exchange)
    {
        if (!auth()->user()->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بالموافقة على هذا الاستبدال.'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        DB::beginTransaction();
        try {
            $exchange->update([
                'status'      => $validated['status'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'updated_by'  => auth()->id(),
            ]);

            if ($validated['status'] === 'approved') {
                $order = $exchange->order;

                // Calculate replacement order financials based on shipping fee bearer
                $isStoreBearer = $exchange->shipping_fee_bearer === 'store';
                $orderInvoiceAmount = $isStoreBearer ? $exchange->price_difference : ($exchange->price_difference + $exchange->shipping_fee);

                // Create replacement order
                $newOrder = Order::create([
                    'order_number'    => Order::generateExchangeOrderNumber($order),
                    'store_id'         => $order->store_id,
                    'source'           => $order->source,
                    'current_owner_id' => $order->current_owner_id,
                    'customer_name'    => $order->customer_name,
                    'customer_phone'   => $order->customer_phone,
                    'customer_address' => $order->customer_address,
                    'governorate'      => $order->governorate,
                    'region'           => $order->region,
                    'total_amount'     => $orderInvoiceAmount,
                    'discount_amount'  => 0,
                    'deposit_amount'   => 0,
                    'remaining_amount' => $orderInvoiceAmount,
                    'current_status'   => 'confirmed',
                    'created_by'       => auth()->id(),
                ]);

                $itemsForReservation = [];
                // Add replacement items to new order
                foreach ($exchange->items()->where('direction', 'replacement')->get() as $repItem) {
                    $newOrder->items()->create([
                        'variant_id' => $repItem->variant_id,
                        'qty'        => $repItem->qty,
                        'unit_price' => $repItem->unit_price,
                    ]);

                    $itemsForReservation[] = [
                        'variant_id' => $repItem->variant_id,
                        'qty'        => $repItem->qty,
                    ];
                }

                // Release the exchange-level reservation then re-reserve under the new order
                $this->reservationService->releaseForExchange($exchange->id);
                $this->reservationService->reserve($newOrder->id, $itemsForReservation);

                // Update exchange with the new order reference
                $exchange->update(['new_order_id' => $newOrder->id]);

                // 1. Create Warehouse Receiving Task for exchange items (Bypassed per user request)
                /*
                WarehouseTask::create([
                    'order_id'    => $exchange->order_id,
                    'exchange_id' => $exchange->id,
                    'status'      => 'pending',
                    'created_by'  => auth()->id(),
                    'notes'       => 'استلام قطع مرتجعة للاستبدال #' . ($exchange->order->order_number ?? $exchange->order_id),
                ]);
                */

                // 2. Immediately record Expense if the store bears the shipping fee
                if ($isStoreBearer && $exchange->shipping_fee > 0) {
                    Expense::create([
                        'category'       => 'خسائر شحن مرتجعات',
                        'sub_category'   => 'شحن استبدال #' . $exchange->id,
                        'amount'         => $exchange->shipping_fee,
                        'description'    => 'مصاريف شحن استبدال يتحملها المتجر للطلب #' . ($exchange->order->order_number ?? $exchange->order_id),
                        'store_id'       => $exchange->order->store_id,
                        'reference_type' => 'exchange',
                        'reference_id'   => $exchange->id,
                        'expense_scope'  => Expense::SCOPE_BUSINESS,
                        'expense_date'   => now()->toDateString(),
                        'created_by'     => auth()->id(),
                    ]);
                }

            } else {
                // Release stock reserved when the exchange was created
                $this->reservationService->releaseForExchange($exchange->id);
            }

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $exchange->id,
                kind:        'exchange',
                action:      $validated['status'],
                orderId:     $exchange->order_id,
                orderNumber: $exchange->order->order_number ?? '',
                newStatus:   $validated['status'],
            ));

            return response()->json([
                'message'  => "Exchange {$validated['status']}",
                'exchange' => $exchange->fresh()->load('items', 'approver'),
            ]);
        } catch (InsufficientStockException $e) {
            DB::rollBack();
            preg_match('/variant_id: (\d+).*Available: (\d+).*Requested: (\d+)/i', $e->getMessage(), $m);
            $variantId  = $m[1] ?? '؟';
            $available  = $m[2] ?? '0';
            $requested  = $m[3] ?? '؟';
            $sku = \DB::table('product_variants')->where('id', $variantId)->value('sku') ?? "variant #{$variantId}";
            return response()->json([
                'message' => "لا يوجد مخزون كافٍ للمنتج البديل ({$sku}). المتاح: {$available}، المطلوب: {$requested}.",
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء الموافقة على الاستبدال، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    public function resetExchange(Request $request, OrderExchange $exchange)
    {
        if (!auth()->user()->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بإعادة تعيين هذا الاستبدال.'], 403);
        }

        if ($exchange->status !== 'approved') {
            return response()->json(['message' => 'يمكن فقط إعادة تعيين طلبات الاستبدال المعتمدة (approved).'], 422);
        }

        $task = WarehouseTask::where('exchange_id', $exchange->id)->first();
        if ($task && $task->status !== 'pending') {
            return response()->json(['message' => 'لا يمكن إعادة التعيين لأن مهمة المخزن بدأت بالفعل أو اكتملت.'], 422);
        }

        $newOrder = $exchange->newOrder;
        if ($newOrder) {
            if (!in_array($newOrder->current_status, ['confirmed', 'new'])) {
                return response()->json(['message' => 'لا يمكن إعادة التعيين لأن الأوردر الجديد البديل تم شحنه أو بدأ تجهيزه بالفعل.'], 422);
            }
            if ($newOrder->shipment_id) {
                return response()->json(['message' => 'لا يمكن إعادة التعيين لأن بوليصة الشحن للأوردر البديل قد تم إنشاؤها بالفعل.'], 422);
            }
        }

        DB::beginTransaction();
        try {
            if ($task) {
                $task->delete();
            }

            Expense::where('reference_type', 'exchange')
                ->where('reference_id', $exchange->id)
                ->delete();

            if ($newOrder) {
                $this->reservationService->release($newOrder->id);
                $newOrder->items()->delete();
                $newOrder->delete();
            }

            $itemsForReservation = [];
            foreach ($exchange->items()->where('direction', 'replacement')->get() as $repItem) {
                $itemsForReservation[] = [
                    'variant_id' => $repItem->variant_id,
                    'qty'        => $repItem->qty,
                ];
            }
            $this->reservationService->reserveForExchange($exchange->id, $itemsForReservation);

            $exchange->order->update([
                'current_status' => 'exchanged',
                'updated_by'     => auth()->id(),
            ]);

            $exchange->update([
                'status'       => 'pending',
                'approved_by'  => null,
                'approved_at'  => null,
                'new_order_id' => null,
                'updated_by'   => auth()->id(),
            ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $exchange->id,
                kind:        'exchange',
                action:      'reset',
                orderId:     $exchange->order_id,
                orderNumber: $exchange->order->order_number ?? '',
                newStatus:   'pending',
            ));

            return response()->json([
                'message'  => 'تم إعادة تعيين الاستبدال بنجاح إلى قيد المراجعة.',
                'exchange' => $exchange->fresh()->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء إعادة تعيين الاستبدال، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    // ── Customer Refunds ──────────────────────────────────────────────────

    /** GET /customer-refunds */
    public function indexCustomerRefunds(Request $request)
    {
        $query = CustomerRefund::with(['order:id,order_number,customer_name,governorate', 'orderReturn:id,type,created_at'])
            ->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }

        return response()->json($query->paginate(20));
    }

    /** PUT /customer-refunds/{id}/mark-paid */
    public function markCustomerRefundPaid(int $id)
    {
        $refund = CustomerRefund::findOrFail($id);

        if ($refund->status !== CustomerRefund::STATUS_PENDING) {
            return response()->json(['message' => 'تم رد المبلغ مسبقاً.'], 422);
        }

        $refund->update([
            'status'  => CustomerRefund::STATUS_PAID,
            'paid_by' => auth()->id(),
            'paid_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم تأكيد رد المبلغ للعميل.',
            'refund'  => $refund->fresh(),
        ]);
    }

    /** GET /returns/stats/reasons — Return reasons breakdown */
    public function reasonsStats()
    {
        $stats = OrderReturn::select('reason_category', DB::raw('COUNT(*) as count'))
            ->groupBy('reason_category')
            ->orderByDesc('count')
            ->get();

        return response()->json($stats);
    }

    // ── Exchange Refund Management ──────────────────────────────────────────

    /**
     * PUT /exchanges/{exchange}/confirm-warehouse-receipt
     * Warehouse confirms receipt of returned items for exchange
     */
    public function confirmExchangeWarehouseReceipt(OrderExchange $exchange)
    {
        $user = auth()->user();
        if (!$user->hasRole('warehouse_manager', 'web') && !$user->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بتأكيد استلام الاستبدال.'], 403);
        }

        if ($exchange->status !== 'approved' && $exchange->status !== 'completed') {
            return response()->json(['message' => 'يجب الموافقة على طلب الاستبدال أولاً.'], 422);
        }

        if ($exchange->refund_status !== 'pending') {
            return response()->json(['message' => 'تم تأكيد الاستلام مسبقاً.'], 422);
        }

        $exchange->update([
            'refund_status' => 'warehouse_received',
            'warehouse_received_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم تأكيد استلام المخزن للمنتجات المرتجعة.',
            'exchange' => $exchange->fresh(),
        ]);
    }

    /**
     * PUT /exchanges/{exchange}/approve-refund
     * Accountant approves the refund amount for exchange
     */
    public function approveExchangeRefund(Request $request, OrderExchange $exchange)
    {
        $user = auth()->user();
        if (!$user->can('accounting.manage')) {
            return response()->json(['message' => 'غير مصرح لك باعتماد المبالغ المستردة.'], 403);
        }

        $validated = $request->validate([
            'refund_amount' => 'required|numeric|min:0',
        ]);

        if ($exchange->refund_status !== 'warehouse_received') {
            return response()->json(['message' => 'يجب تأكيد استلام المخزن أولاً.'], 422);
        }

        DB::beginTransaction();
        try {
            $exchange->update([
                'refund_amount' => $validated['refund_amount'],
                'refund_status' => 'accountant_approved',
                'accountant_approved_at' => now(),
                'accountant_approved_by' => auth()->id(),
            ]);

            // Create customer refund record if refund amount > 0
            if ($validated['refund_amount'] > 0) {
                CustomerRefund::create([
                    'order_id' => $exchange->order_id,
                    'exchange_id' => $exchange->id,
                    'amount' => $validated['refund_amount'],
                    'status' => CustomerRefund::STATUS_PENDING,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'تم اعتماد المبلغ المسترد بنجاح.',
                'exchange' => $exchange->fresh(['order', 'accountantApprover']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء اعتماد المبلغ المسترد.'], 500);
        }
    }

    /**
     * PUT /exchanges/{exchange}/mark-refund-paid
     * Mark exchange refund as paid to customer
     */
    public function markExchangeRefundPaid(Request $request, OrderExchange $exchange)
    {
        $user = auth()->user();
        if (!$user->can('accounting.manage')) {
            return response()->json(['message' => 'غير مصرح لك بتسجيل صرف المبالغ.'], 403);
        }

        $validated = $request->validate([
            'cash_account_id' => 'required|exists:cash_accounts,id',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($exchange->refund_status !== 'accountant_approved') {
            return response()->json(['message' => 'يجب اعتماد المبلغ المسترد أولاً.'], 422);
        }

        if ($exchange->refund_amount <= 0) {
            return response()->json(['message' => 'لا يوجد مبلغ مسترد لهذا الاستبدال.'], 422);
        }

        DB::beginTransaction();
        try {
            $exchange->update([
                'refund_status' => 'paid',
                'refund_approved_at' => now(),
                'refund_approved_by' => auth()->id(),
                'cash_account_id' => $validated['cash_account_id'],
                'refund_paid_at' => now(),
            ]);

            // Update customer refund record
            $customerRefund = $exchange->customerRefund;
            if ($customerRefund) {
                $customerRefund->update([
                    'status' => CustomerRefund::STATUS_PAID,
                    'paid_by' => auth()->id(),
                    'paid_at' => now(),
                ]);
            }

            // Record cash account transaction
            $cashAccount = \App\Modules\Accounting\Models\CashAccount::find($validated['cash_account_id']);
            if ($cashAccount) {
                \App\Modules\Accounting\Models\CashAccountTransaction::create([
                    'cash_account_id' => $cashAccount->id,
                    'type' => 'debit',
                    'amount' => $exchange->refund_amount,
                    'reference_type' => 'exchange_refund',
                    'reference_id' => $exchange->id,
                    'description' => "رد مبلغ استبدال - أوردر #{$exchange->order->order_number}",
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $cashAccount->decrement('balance', $exchange->refund_amount);
            }

            DB::commit();

            return response()->json([
                'message' => 'تم تسجيل صرف المبلغ المسترد بنجاح.',
                'exchange' => $exchange->fresh(['order', 'cashAccount', 'refundApprover']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error marking exchange refund as paid: ' . $e->getMessage());
            return response()->json(['message' => 'حدث خطأ أثناء تسجيل صرف المبلغ.'], 500);
        }
    }

    // ── Warehouse Confirm Receipt Endpoints ─────────────────────────────────

    /**
     * PUT /returns/{return}/confirm-receipt — Confirm warehouse physical receipt of return
     */
    public function confirmReturnReceipt(Request $request, OrderReturn $return)
    {
        $user = auth()->user();
        if (!$user->hasRole('warehouse_manager', 'web') && !$user->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بتأكيد استلام المرتجع.'], 403);
        }

        if ($return->status !== 'approved') {
            return response()->json(['message' => 'يجب الموافقة على طلب المرتجع أولاً.'], 422);
        }
        DB::beginTransaction();
        try {
            // Restore stock for items flagged returned_to_stock
            foreach ($return->items as $item) {
                if ($item->returned_to_stock) {
                    $this->restoreStock($item->variant_id, $item->quantity, $return->order_id, 'return');
                }
            }

            $return->update([
                'status'       => OrderReturn::STATUS_WAREHOUSE_RECEIVED,
                'processed_at' => now(),
                'updated_by'   => auth()->id(),
            ]);

            // Complete associated warehouse task if active
            WarehouseTask::where('return_id', $return->id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->update([
                    'status'       => 'completed',
                    'completed_by' => auth()->id(),
                    'notes'        => 'تم تأكيد الاستلام من صفحة المرتجعات',
                    'completed_at' => now(),
                ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $return->id,
                kind:        'return',
                action:      'warehouse_received',
                orderId:     $return->order_id,
                orderNumber: $return->order->order_number ?? '',
                newStatus:   'warehouse_received',
            ));

            return response()->json([
                'message' => 'تم تأكيد استلام المرتجع في المخزن وإرجاع البضاعة للمخزون. بانتظار تسوية المحاسب.',
                'return'  => $return->fresh()->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء تأكيد استلام المرتجع، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    /**
     * PUT /exchanges/{exchange}/confirm-receipt — Confirm warehouse physical receipt of exchange
     */
    public function confirmExchangeReceipt(Request $request, OrderExchange $exchange)
    {
        $user = auth()->user();
        if (!$user->hasRole('warehouse_manager', 'web') && !$user->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بتأكيد استلام الاستبدال.'], 403);
        }

        if ($exchange->status !== 'approved') {
            return response()->json(['message' => 'يجب الموافقة على طلب الاستبدال أولاً.'], 422);
        }

        DB::beginTransaction();
        try {
            // Restore stock for returned items flagged returned_to_stock
            foreach ($exchange->items()->where('direction', 'returned')->get() as $item) {
                if ($item->returned_to_stock) {
                    $this->restoreStock($item->variant_id, $item->qty, $exchange->order_id, 'exchange');
                }
            }

            $exchange->update([
                'status'                => OrderExchange::STATUS_WAREHOUSE_RECEIVED,
                'warehouse_received_at' => now(),
                'updated_by'            => auth()->id(),
            ]);

            // Complete associated warehouse task if active
            WarehouseTask::where('exchange_id', $exchange->id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->update([
                    'status'       => 'completed',
                    'completed_by' => auth()->id(),
                    'notes'        => 'تم تأكيد الاستلام من صفحة الاستبدالات',
                    'completed_at' => now(),
                ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $exchange->id,
                kind:        'exchange',
                action:      'warehouse_received',
                orderId:     $exchange->order_id,
                orderNumber: $exchange->order->order_number ?? '',
                newStatus:   'warehouse_received',
            ));

            return response()->json([
                'message'  => 'تم تأكيد استلام القطعة المرتجعة في المخزن بنجاح. بانتظار تسوية المحاسب.',
                'exchange' => $exchange->fresh()->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء تأكيد استلام الاستبدال، يرجى المحاولة مرة أخرى.'], 400);
        }
    }

    // ── For Refund Approval (Accounting) ────────────────────────────────────

    /**
     * GET /returns/for-refund-approval
     *
     * Returns completed returns that have a pending (unpaid) customer refund.
     * Used by the Accounting Manager to list returns awaiting refund payment.
     */
    public function forRefundApproval(Request $request)
    {
        $returns = OrderReturn::with([
                'order:id,order_number,customer_name,customer_phone,governorate,store_id,shipping_cost',
                'order.store:id,name',
                'items.variant.product:id,name',
                'items.variant.color:id,name',
                'items.variant.size:id,name',
                'creator:id,name',
                'approver:id,name',
            ])
            ->where('status', 'completed')
            ->where('total_amount', '>', 0)
            ->whereHas('customerRefund', function ($q) {
                $q->where('status', CustomerRefund::STATUS_PENDING);
            })
            ->latest()
            ->get()
            ->map(function ($return) {
                $return->total_refund_amount = $return->total_amount;
                return $return;
            });

        return response()->json($returns);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * PHASE 2 FIX: Added lockForUpdate to prevent race conditions when
     * multiple returns/exchanges restore stock simultaneously.
     */
    private function restoreStock(int $variantId, int $qty, int $orderId, string $type): void
    {
        $broadcastData = \Illuminate\Support\Facades\DB::transaction(function () use ($variantId, $qty, $orderId, $type) {
            $stock = Stock::where('variant_id', $variantId)->lockForUpdate()->first();

            if (! $stock) {
                return null;
            }

            $stock->qty += $qty;
            $stock->available_quantity += $qty;
            $stock->updated_by = auth()->id();
            $stock->save();

            $movementType = $type === 'return' ? 'return_restore' : 'exchange_restore';

            StockMovement::create([
                'stock_id'       => $stock->id,
                'movement_type'  => $movementType,
                'qty_change'     => $qty,
                'reference_type' => 'order',
                'reference_id'   => $orderId,
                'created_by'     => auth()->id(),
            ]);

            return [$stock->fresh(), $movementType];
        });

        if ($broadcastData) {
            [$stock, $movementType] = $broadcastData;
            try {
                $sku = DB::table('product_variants')->where('id', $stock->variant_id)->value('sku');
                broadcast(new StockUpdatedEvent(
                    variantId:       $stock->variant_id,
                    warehouseId:     $stock->warehouse_id ?? null,
                    movementType:    $movementType,
                    qtyChange:       $qty,
                    newAvailableQty: (int) $stock->available_quantity,
                    newReservedQty:  (int) $stock->reserved_quantity,
                    sku:             $sku,
                ));
            } catch (\Throwable $e) {
                \Log::warning('Failed to broadcast restoreStock event', ['error' => $e->getMessage()]);
            }
        }
    }

    public function attachReturnWaybill(Request $request, OrderReturn $return)
    {
        $validated = $request->validate([
            'waybill_number'      => 'required|string|max:100',
            'shipping_company_id' => 'required|integer|exists:shipping_companies,id',
            'delegate_id'         => 'nullable|integer|exists:users,id',
        ]);

        DB::transaction(function () use ($return, $validated) {
            $return->update([
                'return_waybill'      => $validated['waybill_number'],
                'shipping_company_id' => $validated['shipping_company_id'],
                'delegate_id'         => $validated['delegate_id'] ?? null,
                'updated_by'          => auth()->id(),
            ]);

            // Create a Shipment record for this return waybill
            \App\Modules\Shipping\Models\Shipment::updateOrCreate(
                ['waybill_number' => trim($validated['waybill_number'])],
                [
                    'order_id'            => $return->order_id,
                    'shipping_company_id' => $validated['shipping_company_id'],
                    'type'                => 'manual',
                    'status'              => 'created',
                    'bosta_type'          => 'customer_return_pickup',
                    'governorate'         => $return->order?->governorate,
                    'notes'               => 'بوليصة استرجاع لطلب العميل #' . ($return->order?->order_number ?? $return->order_id),
                    'created_by'          => auth()->id(),
                ]
            );
        });

        return response()->json([
            'message' => 'تم تسجيل بوليصة الاسترجاع بنجاح.',
            'return'  => $return->fresh()->load('shippingCompany', 'delegate'),
        ]);
    }

    public function attachExchangeWaybill(Request $request, OrderExchange $exchange)
    {
        $validated = $request->validate([
            'waybill_number'      => 'required|string|max:100',
            'shipping_company_id' => 'required|integer|exists:shipping_companies,id',
            'delegate_id'         => 'nullable|integer|exists:users,id',
        ]);

        DB::transaction(function () use ($exchange, $validated) {
            $exchange->update([
                'return_waybill'      => $validated['waybill_number'],
                'shipping_company_id' => $validated['shipping_company_id'],
                'delegate_id'         => $validated['delegate_id'] ?? null,
                'updated_by'          => auth()->id(),
            ]);

            if ($exchange->newOrder && !$exchange->newOrder->shipment_id) {
                // Create manual shipment for the replacement order
                $shipment = \App\Modules\Shipping\Models\Shipment::create([
                    'waybill_number'      => trim($validated['waybill_number']),
                    'order_id'            => $exchange->new_order_id,
                    'shipping_company_id' => $validated['shipping_company_id'],
                    'type'                => 'manual',
                    'status'              => 'created',
                    'notes'               => 'بوليصة استبدال لطلب العميل #' . ($exchange->order?->order_number ?? $exchange->order_id),
                    'created_by'          => auth()->id(),
                ]);

                $exchange->newOrder->update([
                    'shipment_id' => $shipment->id,
                    'current_status' => 'shipment_created',
                ]);
            }
        });

        return response()->json([
            'message'  => 'تم تسجيل بوليصة الاستبدال بنجاح.',
            'exchange' => $exchange->fresh()->load('newOrder.shipment', 'shippingCompany', 'delegate'),
        ]);
    }

    public function approveRefund(Request $request, OrderReturn $return)
    {
        if ($return->status !== OrderReturn::STATUS_WAREHOUSE_RECEIVED) {
            return response()->json(['message' => 'لا يمكن اعتماد الاسترداد قبل تأكيد المخزن الاستلام.'], 422);
        }

        $validated = $request->validate([
            'cash_account_id' => 'required|exists:cash_accounts,id',
            'refund_amount'   => 'nullable|numeric|min:0',
            'notes'           => 'nullable|string',
        ]);

        $refundAmount = $validated['refund_amount'] ?? $return->total_amount;

        DB::beginTransaction();
        try {
            $return->update([
                'status'       => OrderReturn::STATUS_COMPLETED,
                'total_amount' => $refundAmount,
                'processed_at' => now(),
                'updated_by'   => auth()->id(),
            ]);

            // Record ledger outbound
            if ($refundAmount > 0) {
                $ledger = app(\App\Modules\Accounting\Services\CashAccountLedgerService::class);
                $ledger->recordOutbound(
                    (int) $validated['cash_account_id'],
                    (float) $refundAmount,
                    'order_return',
                    $return->id,
                    'رد مبلغ مرتجع للطلب #' . ($return->order?->order_number ?? $return->order_id)
                );

                // Create customer refund record as paid
                CustomerRefund::create([
                    'order_id'        => $return->order_id,
                    'order_return_id' => $return->id,
                    'amount'          => $refundAmount,
                    'status'          => CustomerRefund::STATUS_PAID,
                    'paid_by'         => auth()->id(),
                    'paid_at'         => now(),
                ]);
            }

            $return->order->update([
                'current_status' => 'return_completed',
                'updated_by'     => auth()->id(),
            ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $return->id,
                kind:        'return',
                action:      'completed',
                orderId:     $return->order_id,
                orderNumber: $return->order->order_number ?? '',
                newStatus:   'completed',
            ));

            return response()->json([
                'message' => 'تم اعتماد رد المبلغ وإتمام الاسترجاع بنجاح.',
                'return'  => $return->fresh()->load('items'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء اعتماد الاسترداد: ' . $e->getMessage()], 400);
        }
    }

    public function accountantApproveExchange(Request $request, OrderExchange $exchange)
    {
        if ($exchange->status !== OrderExchange::STATUS_WAREHOUSE_RECEIVED) {
            return response()->json(['message' => 'لا يمكن اعتماد الاستبدال قبل تأكيد المخزن استلام القطعة القديمة.'], 422);
        }

        $validated = $request->validate([
            'customer_amount' => 'nullable|numeric|min:0',
            'refund_amount'   => 'nullable|numeric|min:0',
            'shipping_fee'    => 'nullable|numeric|min:0',
            'cash_account_id' => 'nullable|exists:cash_accounts,id',
            'notes'           => 'nullable|string',
        ]);

        $priceDifference = (float) $exchange->price_difference;
        $shippingFee = $validated['shipping_fee'] ?? (float) ($exchange->shipping_fee ?? 0);
        $isStoreBearer = $exchange->shipping_fee_bearer === 'store';
        $customerShippingFee = $isStoreBearer ? 0 : $shippingFee;

        $netDiff = $priceDifference + $customerShippingFee;

        $customerAmount = $validated['customer_amount'] ?? max($netDiff, 0);
        $refundAmount = $validated['refund_amount'] ?? max(-$netDiff, 0);

        if ($refundAmount > 0 && empty($validated['cash_account_id'])) {
            return response()->json(['message' => 'يجب اختيار حساب خزينة عند رد فرق السعر للعميل.'], 422);
        }

        DB::beginTransaction();
        try {
            $exchange->update([
                'status'                 => OrderExchange::STATUS_COMPLETED,
                'customer_amount'        => $customerAmount,
                'refund_amount'          => $refundAmount,
                'shipping_fee'           => $shippingFee,
                'cash_account_id'        => $validated['cash_account_id'] ?? null,
                'refund_approved_at'     => $refundAmount > 0 ? now() : null,
                'refund_approved_by'     => $refundAmount > 0 ? auth()->id() : null,
                'refund_paid_at'         => $refundAmount > 0 ? now() : null,
                'notes'                  => $validated['notes'] ?? $exchange->notes,
                'updated_by'             => auth()->id(),
            ]);

            // If a refund is paid
            if ($refundAmount > 0 && $validated['cash_account_id']) {
                $ledger = app(\App\Modules\Accounting\Services\CashAccountLedgerService::class);
                $ledger->recordOutbound(
                    (int) $validated['cash_account_id'],
                    (float) $refundAmount,
                    'exchange_refund',
                    $exchange->id,
                    'رد فرق استبدال للطلب #' . ($exchange->order?->order_number ?? $exchange->order_id)
                );

                CustomerRefund::create([
                    'order_id'    => $exchange->order_id,
                    'exchange_id' => $exchange->id,
                    'amount'      => $refundAmount,
                    'status'      => CustomerRefund::STATUS_PAID,
                    'paid_by'     => auth()->id(),
                    'paid_at'     => now(),
                ]);
            }

            // Update the replacement order amounts
            if ($exchange->newOrder) {
                $exchange->newOrder->update([
                    'shipping_cost'    => $customerShippingFee,
                    'total_amount'     => $customerAmount,
                    'remaining_amount' => $customerAmount,
                ]);
            }

            $exchange->order->update([
                'current_status' => 'exchange_completed',
                'updated_by'     => auth()->id(),
            ]);

            DB::commit();

            broadcast(new ReturnStatusChangedEvent(
                entityId:    $exchange->id,
                kind:        'exchange',
                action:      'completed',
                orderId:     $exchange->order_id,
                orderNumber: $exchange->order->order_number ?? '',
                newStatus:   'completed',
            ));

            return response()->json([
                'message'  => 'تم اعتماد الاستبدال وتحديث الأوردر البديل بنجاح.',
                'exchange' => $exchange->fresh()->load('items', 'newOrder'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء اعتماد الاستبدال: ' . $e->getMessage()], 400);
        }
    }

    public function forRefundApprovalList(Request $request)
    {
        $returns = OrderReturn::with([
                'order:id,order_number,customer_name,customer_phone,governorate,store_id,shipping_cost',
                'order.store:id,name',
                'items.variant.product:id,name',
                'items.variant.color:id,name',
                'items.variant.size:id,name',
                'creator:id,name',
                'approver:id,name',
            ])
            ->where('status', OrderReturn::STATUS_WAREHOUSE_RECEIVED)
            ->latest()
            ->paginate(20);

        return response()->json($returns);
    }

    public function exchangesPendingCompletionList(Request $request)
    {
        $exchanges = OrderExchange::with([
                'order:id,order_number,customer_name,customer_phone,governorate,store_id',
                'items.variant.product:id,name',
                'items.variant.color:id,name',
                'items.variant.size:id,name',
                'creator:id,name',
                'approver:id,name',
                'newOrder',
            ])
            ->where('status', OrderExchange::STATUS_WAREHOUSE_RECEIVED)
            ->latest()
            ->paginate(20);

        return response()->json($exchanges);
    }
}
