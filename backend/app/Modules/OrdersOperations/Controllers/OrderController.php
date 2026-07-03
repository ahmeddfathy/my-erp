<?php

namespace App\Modules\OrdersOperations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Controllers\Concerns\AuthorizesOrderAccess;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\CRM\Models\Customer;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\InventoryWarehouse\Services\WarehouseTaskService;
use App\Events\OrderCreatedEvent;
use App\Events\OrderStatusChangedEvent;
use App\Events\WarehouseTaskCreatedEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use AuthorizesOrderAccess;

    public function __construct(
        protected NotificationService $notificationService,
        protected WarehouseTaskService $warehouseTaskService
    ) {}

    public function index(Request $request)
    {
        $query = Order::with([
            'items.variant.product:id,name',
            'items.variant.color:id,name,hex_code',
            'items.variant.size:id,name',
            'store:id,name',
            'owner:id,name',
            'notes.author',
            'customer',
            'collection',
            'followUps' => fn($q) => $q->where('status', 'pending')->orderBy('follow_up_at')->limit(1),
        ])->withCount('messageLogs');

        if ($request->filled('collection_status')) {
            $colStatus = $request->collection_status;
            if ($colStatus === 'collected') {
                $query->whereHas('collection');
            } elseif ($colStatus === 'not_collected') {
                $query->whereDoesntHave('collection');
            }
        }

        if ($request->has('status')) {
            $query->where('current_status', $request->status);
        }
        if ($request->has('owner_id')) {
            $query->where('current_owner_id', $request->owner_id);
        }
        if ($request->has('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        if ($request->has('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_phone', 'like', "%{$s}%");
            });
        }

        // Date range filter on order creation
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by message count
        if ($request->filled('min_messages')) {
            $query->has('messageLogs', '>=', (int) $request->min_messages);
        }
        if ($request->filled('max_messages')) {
            $query->has('messageLogs', '<=', (int) $request->max_messages);
        }

        // Filter orders where messages were sent in a specific date range
        if ($request->filled('msg_date_from') || $request->filled('msg_date_to')) {
            $query->whereHas('messageLogs', function ($q) use ($request) {
                if ($request->filled('msg_date_from')) {
                    $q->whereDate('created_at', '>=', $request->msg_date_from);
                }
                if ($request->filled('msg_date_to')) {
                    $q->whereDate('created_at', '<=', $request->msg_date_to);
                }
            });
        }

        // Filter by status change date (on_hold / postponed_by_customer)
        if ($request->filled('hold_date_from') || $request->filled('hold_date_to')) {
            $query->whereHas('statusLogs', function ($q) use ($request) {
                $q->whereIn('to_status', ['on_hold', 'postponed_by_customer']);
                if ($request->filled('hold_date_from')) {
                    $q->whereDate('created_at', '>=', $request->hold_date_from);
                }
                if ($request->filled('hold_date_to')) {
                    $q->whereDate('created_at', '<=', $request->hold_date_to);
                }
            });
        }

        // Filter by follow-up / scheduled date
        if ($request->filled('followup_date_from') || $request->filled('followup_date_to')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('followUps', function ($q) use ($request) {
                    if ($request->filled('followup_date_from')) {
                        $q->whereDate('follow_up_at', '>=', $request->followup_date_from);
                    }
                    if ($request->filled('followup_date_to')) {
                        $q->whereDate('follow_up_at', '<=', $request->followup_date_to);
                    }
                });
            });
        }

        // PRD §20: orders.view_own filter
        $this->scopeOrdersForViewer($query);

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 1) {
            $perPage = 20;
        }
        $perPage = min($perPage, 200);

        return response()->json($query->latest()->paginate($perPage));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'store_id'           => 'required|exists:stores,id',
            'customer_name'      => 'required|string|max:255',
            'customer_phone'     => 'required|string|max:20',
            'customer_phones'    => 'nullable|array',
            'customer_phones.*.number' => 'required_with:customer_phones|string',
            'customer_phones.*.type' => 'nullable|string',
            'customer_phones.*.is_whatsapp' => 'nullable|boolean',
            'customer_address'   => 'required|string',
            'governorate'        => 'required|string',
            'region'             => 'nullable|string',
            'discount_amount'    => 'numeric|min:0',
            'deposit_amount'     => 'numeric|min:0',
            'shipping_cost'       => 'numeric|min:0',
            'items'              => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty'        => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'deposit_cash_account_id' => 'nullable|exists:cash_accounts,id',
            'notes'              => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $itemsData   = [];

            foreach ($validated['items'] as $itemData) {
                $variant      = ProductVariant::findOrFail($itemData['variant_id']);
                $unitPrice    = $itemData['unit_price'] ?? $variant->selling_price;
                $totalAmount += ($unitPrice * $itemData['qty']);
                $itemsData[]  = [
                    'variant_id' => $variant->id,
                    'qty'        => $itemData['qty'],
                    'unit_price' => $unitPrice,
                ];
            }

            $discount        = $validated['discount_amount'] ?? 0;
            $deposit         = $validated['deposit_amount']  ?? 0;
            $shippingCost    = $validated['shipping_cost']   ?? 0;

            $collectibleAmount = $totalAmount + $shippingCost;

            // Validate discount + deposit don't exceed collectible amount
            if (($discount + $deposit) > $collectibleAmount) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Discount and deposit combined cannot exceed total order amount plus shipping.',
                    'errors'  => ['discount_amount' => ['الخصم والدفعة المقدمة لا يمكن أن يتجاوزا إجمالي الطلب مع الشحن.']]
                ], 422);
            }

            $remainingAmount = $collectibleAmount - $discount - $deposit;

            // PRD §7.8: 3PM rule — set preparation deadline
            $confirmedAt         = now();
            $cutoff              = $confirmedAt->copy()->setTime(15, 0, 0);
            $preparationDeadline = $confirmedAt->lt($cutoff)
                ? $confirmedAt->copy()->endOfDay()
                : $confirmedAt->copy()->addDay()->setTime(23, 59, 59);

            $order = Order::create([
                'order_number'         => Order::generateMessageOrderNumber(),
                'store_id'             => $validated['store_id'],
                'source'               => Order::SOURCE_MESSAGE,
                'current_status'       => 'new',
                'current_owner_id'     => null,
                'customer_name'        => $validated['customer_name'],
                'customer_phone'       => $validated['customer_phone'],
                'customer_phones'      => $validated['customer_phones'] ?? null,
                'customer_address'     => $validated['customer_address'],
                'governorate'          => $validated['governorate'],
                'region'               => $validated['region'] ?? null,
                'total_amount'         => $totalAmount,
                'discount_amount'      => $discount,
                'deposit_amount'       => $deposit,
                'shipping_cost'        => $shippingCost,
                'remaining_amount'     => max(0, $remainingAmount),
                'preparation_deadline' => $preparationDeadline,
                'created_by'           => auth()->id() ?? 1,
            ]);

            // ── CRM: Auto-create/link customer (scoped by store) ──
            $customer = Customer::findOrCreateByPhone(
                (int) $validated['store_id'],
                $validated['customer_phone'],
                [
                    'name'        => $validated['customer_name'],
                    'address'     => $validated['customer_address'] ?? null,
                    'governorate' => $validated['governorate'] ?? null,
                    'region'      => $validated['region'] ?? null,
                    'created_by'  => auth()->id(),
                ]
            );
            $order->update(['customer_id' => $customer->id]);

            // Update customer stats
            $customer->increment('total_orders');
            $customer->increment('total_spent', $totalAmount);
            $customer->update(['last_order_at' => now()]);

            foreach ($itemsData as $item) {
                $order->items()->create($item);
            }

            if (!empty($validated['notes'])) {
                $order->notes()->create([
                    'body'       => $validated['notes'],
                    'created_by' => auth()->id() ?? 1,
                ]);
            }

            if ($deposit > 0 && !empty($validated['deposit_cash_account_id'])) {
                $revenue = \App\Modules\Accounting\Models\Revenue::create([
                    'order_id'         => $order->id,
                    'cash_account_id'  => $validated['deposit_cash_account_id'],
                    'type'             => 'deposit',
                    'amount'           => $deposit,
                    'collected_at'     => now(),
                    'created_by'       => auth()->id(),
                    'notes'            => 'عربون للطلب ' . $order->order_number,
                ]);
                if (class_exists(\App\Modules\Accounting\Services\LedgerService::class)) {
                    app(\App\Modules\Accounting\Services\LedgerService::class)->reapplyRevenue($revenue->fresh());
                }
            }

            DB::commit();

            // PRD §9.2 — notify all admin users about new manual order
            $this->notificationService->newOrderForAdmin($order->id, $order->order_number);

            // 🔴 Real-Time: push to 'orders' channel for instant Kanban update
            broadcast(new OrderCreatedEvent(
                orderId:      $order->id,
                orderNumber:  $order->order_number,
                customerName: $order->customer_name,
                governorate:  $order->governorate,
                totalAmount:  (float) $order->total_amount,
                status:       $order->current_status,
            ));

            return response()->json([
                'message' => 'Order created successfully',
                'order'   => $order->load('items.variant.product', 'items.variant.color', 'items.variant.size', 'store')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to create order: ' . $e->getMessage()], 400);
        }
    }

    public function show(Order $order)
    {
        $this->authorizeOrderView($order);

        $order->load([
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'items.variant.stocks',
            'store', 'owner',
            'notes.author',
            'statusLogs.user',
            'followUps.assignee',
            'customer'
        ]);

        // Append total available qty across all warehouses for each item variant
        foreach ($order->items as $item) {
            if ($item->variant) {
                $item->variant->setAttribute('available_qty', $item->variant->stocks->sum('qty'));
            }
        }

        if ($order->customer_phone) {
            $history = \App\Modules\OrdersOperations\Models\Order::where('customer_phone', $order->customer_phone)
                ->where('id', '!=', $order->id)
                ->where('created_at', '<=', $order->created_at)
                ->orderBy('created_at', 'desc')
                ->get(['id', 'order_number', 'current_status', 'created_at', 'total_amount']);
            $order->setAttribute('customer_history', $history);
        }

        return response()->json($order);
    }

    public function update(Request $request, Order $order)
    {
        $this->authorizeOrderEdit($order);

        $validated = $request->validate([
            'store_id'         => 'sometimes|exists:stores,id',
            'customer_name'    => 'sometimes|string|max:255',
            'customer_phone'   => 'sometimes|string|max:20',
            'customer_phones'  => 'nullable|array',
            'customer_phones.*.number' => 'required_with:customer_phones|string',
            'customer_phones.*.type' => 'nullable|string',
            'customer_phones.*.is_whatsapp' => 'nullable|boolean',
            'customer_address' => 'sometimes|string',
            'governorate'      => 'sometimes|string',
            'region'           => 'nullable|string',
            'discount_amount'  => 'sometimes|numeric|min:0',
            'deposit_amount'   => 'sometimes|numeric|min:0',
            'shipping_cost'    => 'sometimes|numeric|min:0',
            'items'            => 'sometimes|array',
            'items.*.variant_id' => 'required_with:items|exists:product_variants,id',
            'items.*.qty'      => 'required_with:items|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'deposit_cash_account_id' => 'nullable|exists:cash_accounts,id',
            'notes'            => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $order->update(array_merge(
                \Illuminate\Support\Arr::except($validated, ['items', 'notes']),
                ['updated_by' => auth()->id()]
            ));

            if ($request->has('items')) {
                $order->items()->delete();
                $totalAmount = 0;
                foreach ($validated['items'] as $itemData) {
                    $variant = ProductVariant::findOrFail($itemData['variant_id']);
                    $unitPrice = $itemData['unit_price'] ?? $variant->selling_price;
                    $totalAmount += ($unitPrice * $itemData['qty']);

                    $order->items()->create([
                        'variant_id' => $variant->id,
                        'qty'        => $itemData['qty'],
                        'unit_price' => $unitPrice,
                    ]);
                }
                $order->total_amount = $totalAmount;
            }

            if ($request->has('notes')) {
                $noteText = $validated['notes'];
                if (!empty($noteText)) {
                    $firstNote = $order->notes()->first();
                    if ($firstNote) {
                        $firstNote->update([
                            'body' => $noteText,
                            'created_by' => auth()->id() ?? $firstNote->created_by,
                        ]);
                    } else {
                        $order->notes()->create([
                            'body' => $noteText,
                            'created_by' => auth()->id() ?? 1,
                        ]);
                    }
                } else {
                    $order->notes()->delete();
                }
            }

            // Recalculate remaining if total/discount/deposit/shipping changed
            $order->remaining_amount = $this->calculateRemainingAmount($order);
            $order->save();

            // Sync Deposit Revenue
            $newDeposit = array_key_exists('deposit_amount', $validated) ? (float) $validated['deposit_amount'] : (float) $order->deposit_amount;
            $newCashAccountId = array_key_exists('deposit_cash_account_id', $validated) ? $validated['deposit_cash_account_id'] : null;

            $existingRevenue = \App\Modules\Accounting\Models\Revenue::where('order_id', $order->id)->where('type', 'deposit')->first();

            if ($newDeposit > 0) {
                if ($existingRevenue) {
                    $revenueCashAccountId = $newCashAccountId ?? $existingRevenue->cash_account_id;
                    $existingRevenue->update([
                        'amount' => $newDeposit,
                        'cash_account_id' => $revenueCashAccountId,
                        'updated_by' => auth()->id()
                    ]);
                    if (class_exists(\App\Modules\Accounting\Services\LedgerService::class)) {
                        app(\App\Modules\Accounting\Services\LedgerService::class)->reapplyRevenue($existingRevenue->fresh());
                    }
                } elseif ($newCashAccountId) {
                    $revenue = \App\Modules\Accounting\Models\Revenue::create([
                        'order_id'         => $order->id,
                        'cash_account_id'  => $newCashAccountId,
                        'type'             => 'deposit',
                        'amount'           => $newDeposit,
                        'collected_at'     => now(),
                        'created_by'       => auth()->id(),
                        'notes'            => 'عربون للطلب ' . $order->order_number,
                    ]);
                    if (class_exists(\App\Modules\Accounting\Services\LedgerService::class)) {
                        app(\App\Modules\Accounting\Services\LedgerService::class)->reapplyRevenue($revenue->fresh());
                    }
                }
            } elseif ($newDeposit <= 0 && $existingRevenue) {
                $existingRevenue->update([
                    'amount' => 0,
                    'updated_by' => auth()->id()
                ]);
                if (class_exists(\App\Modules\Accounting\Services\LedgerService::class)) {
                    app(\App\Modules\Accounting\Services\LedgerService::class)->reapplyRevenue($existingRevenue->fresh());
                }
                $existingRevenue->delete();
            }

            DB::commit();

            return response()->json([
                'message' => 'Order updated',
                'order'   => $order->load('items.variant.product', 'items.variant.color', 'items.variant.size', 'store', 'notes'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update order: ' . $e->getMessage()], 400);
        }
    }

    /**
     * POST /orders/{order}/items — Add or update items on an existing order (PRD §8.2)
     */
    public function addItems(Request $request, Order $order)
    {
        $this->authorizeOrderEdit($order);

        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty'        => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['items'] as $itemData) {
                $variant   = ProductVariant::findOrFail($itemData['variant_id']);
                $unitPrice = $itemData['unit_price'] ?? $variant->selling_price;

                // Merge: if variant already in order, increase qty
                $existing = $order->items()->where('variant_id', $variant->id)->first();
                if ($existing) {
                    $existing->qty += $itemData['qty'];
                    $existing->save();
                } else {
                    $order->items()->create([
                        'variant_id' => $variant->id,
                        'qty'        => $itemData['qty'],
                        'unit_price' => $unitPrice,
                    ]);
                }
            }

            // Recalculate totals
            $order->total_amount     = $order->items()->get()->sum(fn($i) => $i->qty * $i->unit_price);
            $order->remaining_amount = $this->calculateRemainingAmount($order);
            $order->updated_by       = auth()->id();
            $order->save();

            DB::commit();

            return response()->json([
                'message' => 'Items added to order',
                'order'   => $order->fresh()->load('items.variant.product', 'items.variant.color', 'items.variant.size'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * DELETE /orders/{order}/items/{item} — Remove an item from an order (PRD §8.2)
     */
    public function removeItem(Order $order, OrderItem $item)
    {
        $this->authorizeOrderEdit($order);

        if ($item->order_id !== $order->id) {
            return response()->json(['message' => 'Item does not belong to this order'], 403);
        }

        $item->delete();

        // Recalculate totals
        $order->total_amount     = $order->items()->get()->sum(fn($i) => $i->qty * $i->unit_price);
        $order->remaining_amount = $this->calculateRemainingAmount($order);
        $order->updated_by       = auth()->id();
        $order->save();

        return response()->json([
            'message' => 'Item removed',
            'order'   => $order->fresh()->load('items.variant.product', 'items.variant.color', 'items.variant.size'),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        // All real system statuses
        $validStatuses = [
            'new', 'confirmed', 'duplicate', 'cancelled_before_shipping',
            'postponed_by_customer', 'on_hold', 'reserved_confirmed',
            'preparing', 'ready_for_shipping', 'shipment_created',
            'shipped', 'out_for_delivery', 'delivered',
            'exchange', 'refund', 'exchanged', 'refunded',
            'returned', 'not_delivered_return',
            'return_approved', 'return_completed', 'exchange_approved',
            'exchange_completed',
        ];

        $validated = $request->validate([
            'status' => 'required|string|in:' . implode(',', $validStatuses),
            'notes'  => 'nullable|string|max:500',
        ]);

        if ($this->isModerationOnly()) {
            if ((int) $order->created_by !== (int) auth()->id()) {
                return response()->json(['error' => 'غير مصرح لك بتعديل حالة هذا الطلب.'], 403);
            }
            if (!in_array($validated['status'], ['new', 'cancelled_before_shipping'])) {
                return response()->json(['error' => 'غير مصرح لك بتغيير الحالة إلى هذه القيمة.'], 403);
            }
        }

        // ✅ Admin manual override — skip transition check
        // Workflow-specific transitions are enforced by TeamOperationsController

        // PHASE 2 FIX: Authorization check — only owner or admin can update
        $this->authorizeOrderEdit($order);

        if ($response = $this->ensureConfirmationOwnsOrder($order)) {
            return $response;
        }

        $oldStatus = $order->current_status;

        $order->update([
            'current_status' => $validated['status'],
            'updated_by'     => auth()->id(),
        ]);

        // Cancel warehouse task if order is cancelled or put on hold
        if (in_array($validated['status'], ['cancelled_before_shipping', 'on_hold', 'postponed_by_customer', 'duplicate'])) {
            $this->warehouseTaskService->cancelForOrder($order->id);
        }

        // Auto-create warehouse task when order moves to shipment_created
        if ($validated['status'] === 'shipment_created') {
            $task = $this->warehouseTaskService->createForOrder($order->id, auth()->id());

            broadcast(new WarehouseTaskCreatedEvent(
                taskId:       $task->id ?? 0,
                orderId:      $order->id,
                orderNumber:  $order->order_number,
                customerName: $order->customer_name,
                governorate:  $order->governorate ?? '',
            ));
        }

        // 🔴 Real-Time
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    $oldStatus,
            newStatus:    $validated['status'],
            customerName: $order->customer_name,
        ));

        return response()->json([
            'message' => 'Order status updated',
            'order'   => $order->fresh(),
        ]);
    }

    /**
     * GET /orders/on-hold-followups — Orders on hold with follow-up dates, sorted by follow_up_at
     */
    public function onHoldFollowups(Request $request)
    {
        $orders = Order::where('current_status', 'on_hold')
            ->with(['followUps' => fn($q) => $q->where('status', 'pending')->orderBy('follow_up_at')])
            ->with(['items.variant.product', 'store'])
            ->get()
            ->map(function ($order) {
                $nextFollowUp = $order->followUps->first();
                $order->setAttribute('next_follow_up_at', $nextFollowUp?->follow_up_at);
                $order->setAttribute('follow_up_note', $nextFollowUp?->notes);
                return $order;
            })
            ->sortBy(fn($o) => $o->next_follow_up_at ?? '9999-12-31')
            ->values();

        return response()->json($orders);
    }

    public function assign(Request $request, Order $order)
    {
        $this->authorizeOrderEdit($order);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $assignee = \App\Models\User::findOrFail($validated['user_id']);
        if (! $assignee->can('orders.view_own') && ! $assignee->can('orders.view_all')) {
            return response()->json([
                'message' => 'Selected user is not allowed to receive orders.',
            ], 422);
        }

        $order->update([
            'current_owner_id' => $validated['user_id'],
            'updated_by'       => auth()->id(),
        ]);

        // PRD §9.5 — notify assigned user
        $this->notificationService->orderAssigned($validated['user_id'], $order->id, $order->order_number);

        return response()->json([
            'message' => 'Order assigned successfully',
            'order'   => $order->load('owner'),
        ]);
    }

    public function addNote(Request $request, Order $order)
    {
        $this->authorizeOrderView($order);

        $validated = $request->validate([
            'body' => 'required|string',
        ]);

        $note = $order->notes()->create([
            'body'       => $validated['body'],
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Note added',
            'note'    => $note->load('author'),
        ]);
    }

    public function deleteNote(Order $order, $noteId)
    {
        $this->authorizeOrderView($order);

        $note = $order->notes()->findOrFail($noteId);
        $note->delete();
        return response()->json(['message' => 'Note deleted']);
    }

    /** GET /orders/{order}/status-log */
    public function statusLog(Order $order)
    {
        $this->authorizeOrderView($order);

        return response()->json(
            $order->statusLogs()->with('user')->latest()->get()
        );
    }

    private function calculateRemainingAmount(Order $order): float
    {
        return max(
            0,
            (float) $order->total_amount
            + (float) $order->shipping_cost
            - (float) $order->discount_amount
            - (float) $order->deposit_amount
        );
    }
}
