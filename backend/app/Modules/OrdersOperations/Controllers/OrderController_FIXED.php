<?php

namespace App\Modules\OrdersOperations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Controllers\Concerns\AuthorizesOrderAccess;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\OrdersOperations\Models\OrderStatusLog;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\CRM\Models\Customer;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    use AuthorizesOrderAccess;

    public function __construct(protected NotificationService $notificationService) {}

    public function index(Request $request)
    {
        $query = Order::with([
            'items.variant.product:id,name',
            'items.variant.color:id,name,hex_code',
            'items.variant.size:id,name',
            'store:id,name',
            'owner:id,name',
        ]);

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
            // ✅ FIXED: Add validation to prevent LIKE injection
            $s = $request->validate(['search' => 'string|max:50|regex:/^[a-zA-Z0-9\s\-]+$/'])['search'];
            $query->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_phone', 'like', "%{$s}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $this->scopeOrdersForViewer($query);

        // ✅ FIXED: Reduce max per_page to prevent DOS
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage < 1) {
            $perPage = 20;
        }
        $perPage = min($perPage, 100);  // ✅ FIXED: Changed from 5000 to 100

        return response()->json($query->latest()->paginate($perPage));
    }

    public function store(Request $request)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.create');

        $validated = $request->validate([
            'store_id'           => 'required|exists:stores,id',
            'customer_name'      => 'required|string|max:255',
            'customer_phone'     => 'required|string|max:20',
            'customer_address'   => 'required|string',
            'governorate'        => 'required|string',
            'region'             => 'nullable|string',
            'discount_amount'    => 'numeric|min:0|max:999999.99',
            'deposit_amount'     => 'numeric|min:0|max:999999.99',
            'items'              => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty'        => 'required|integer|min:1|max:10000',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:999999.99',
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

            if (($discount + $deposit) > $totalAmount) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Discount and deposit combined cannot exceed total order amount.',
                    'errors'  => ['discount_amount' => ['الخصم والدفعة المقدمة لا يمكن أن يتجاوزا إجمالي الطلب.']]
                ], 422);
            }

            $remainingAmount = $totalAmount - $discount - $deposit;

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
                'customer_address'     => $validated['customer_address'],
                'governorate'          => $validated['governorate'],
                'region'               => $validated['region'] ?? null,
                'total_amount'         => $totalAmount,
                'discount_amount'      => $discount,
                'deposit_amount'       => $deposit,
                'remaining_amount'     => max(0, $remainingAmount),
                'preparation_deadline' => $preparationDeadline,
                'created_by'           => auth()->id() ?? 1,
            ]);

            $customer = Customer::firstOrCreate(
                ['phone_number' => $validated['customer_phone']],
                [
                    'name'        => $validated['customer_name'],
                    'address'     => $validated['customer_address'] ?? null,
                    'governorate' => $validated['governorate'] ?? null,
                    'region'      => $validated['region'] ?? null,
                    'created_by'  => auth()->id(),
                ]
            );
            $order->update(['customer_id' => $customer->id]);

            $customer->increment('total_orders');
            $customer->increment('total_spent', $totalAmount);
            $customer->update(['last_order_at' => now()]);

            foreach ($itemsData as $item) {
                $order->items()->create($item);
            }

            DB::commit();

            $this->notificationService->newOrderForAdmin($order->id, $order->order_number);

            Log::info('Order created', ['order_id' => $order->id, 'user_id' => auth()->id()]);

            return response()->json([
                'message' => 'Order created successfully',
                'order'   => $order->load('items.variant.product', 'items.variant.color', 'items.variant.size', 'store')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Order creation failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to create order'], 400);
        }
    }

    public function show(Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorizeOrderView($order);

        $order->load([
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'items.variant.stock',
            'store', 'owner',
            'notes.author',
            'statusLogs.user',
            'followUps.assignee'
        ]);

        // Fetch previous orders for the same customer phone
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
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        $validated = $request->validate([
            'customer_name'    => 'sometimes|string|max:255',
            'customer_phone'   => 'sometimes|string|max:20',
            'customer_address' => 'sometimes|string',
            'governorate'      => 'sometimes|string',
            'region'           => 'nullable|string',
            'discount_amount'  => 'sometimes|numeric|min:0|max:999999.99',
            'deposit_amount'   => 'sometimes|numeric|min:0|max:999999.99',
        ]);

        $order->update(array_merge($validated, ['updated_by' => auth()->id()]));

        if ($request->has('discount_amount') || $request->has('deposit_amount')) {
            $order->remaining_amount = max(0, $order->total_amount - $order->discount_amount - $order->deposit_amount);
            $order->save();
        }

        Log::info('Order updated', ['order_id' => $order->id, 'user_id' => auth()->id()]);

        return response()->json([
            'message' => 'Order updated',
            'order'   => $order->load('items.variant.product', 'items.variant.color', 'items.variant.size', 'store'),
        ]);
    }

    public function addItems(Request $request, Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.qty'        => 'required|integer|min:1|max:10000',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:999999.99',
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['items'] as $itemData) {
                $variant   = ProductVariant::findOrFail($itemData['variant_id']);
                $unitPrice = $itemData['unit_price'] ?? $variant->selling_price;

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

            $this->recalculateOrderTotals($order);

            DB::commit();

            Log::info('Items added to order', ['order_id' => $order->id, 'user_id' => auth()->id()]);

            return response()->json([
                'message' => 'Items added to order',
                'order'   => $order->fresh()->load('items.variant.product', 'items.variant.color', 'items.variant.size'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add items', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function removeItem(Order $order, OrderItem $item)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        if ($item->order_id !== $order->id) {
            return response()->json(['message' => 'Item does not belong to this order'], 403);
        }

        $item->delete();

        $this->recalculateOrderTotals($order);

        Log::info('Item removed from order', ['order_id' => $order->id, 'item_id' => $item->id]);

        return response()->json([
            'message' => 'Item removed',
            'order'   => $order->fresh()->load('items.variant.product', 'items.variant.color', 'items.variant.size'),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        $validStatuses = ['new', 'confirmed', 'preparing', 'ready_for_shipping', 'shipped', 'delivered', 'cancelled_before_shipping', 'returned', 'duplicate'];
        
        $validated = $request->validate([
            'status' => 'required|string|in:' . implode(',', $validStatuses),
        ]);

        // ✅ FIXED: Validate status transition
        if (!$order->canTransitionTo($validated['status'])) {
            return response()->json([
                'error' => 'Invalid status transition from ' . $order->current_status . ' to ' . $validated['status']
            ], 422);
        }

        if ($response = $this->ensureConfirmationOwnsOrder($order)) {
            return $response;
        }

        $oldStatus = $order->current_status;
        $order->update([
            'current_status' => $validated['status'],
            'updated_by'     => auth()->id() ?? 1,
        ]);

        // ✅ FIXED: Log status change
        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => $oldStatus,
            'to_status' => $validated['status'],
            'changed_by' => auth()->id(),
        ]);

        Log::info('Order status updated', ['order_id' => $order->id, 'from' => $oldStatus, 'to' => $validated['status']]);

        return response()->json([
            'message' => 'Order status updated',
            'order'   => $order,
        ]);
    }

    public function assign(Request $request, Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.assign');
        $this->authorizeOrderView($order);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        // ✅ FIXED: Validate target user has permission
        $targetUser = \App\Models\User::findOrFail($validated['user_id']);
        if (!$targetUser->can('orders.view_own')) {
            return response()->json([
                'error' => 'Target user does not have permission to receive orders'
            ], 422);
        }

        $order->update([
            'current_owner_id' => $validated['user_id'],
            'updated_by'       => auth()->id(),
        ]);

        $this->notificationService->orderAssigned($validated['user_id'], $order->id, $order->order_number);

        Log::info('Order assigned', ['order_id' => $order->id, 'assigned_to' => $validated['user_id']]);

        return response()->json([
            'message' => 'Order assigned successfully',
            'order'   => $order->load('owner'),
        ]);
    }

    public function addNote(Request $request, Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        $validated = $request->validate([
            'body' => 'required|string|max:1000',
        ]);

        $note = $order->notes()->create([
            'body'       => $validated['body'],
            'created_by' => auth()->id(),
        ]);

        Log::info('Note added to order', ['order_id' => $order->id, 'note_id' => $note->id]);

        return response()->json([
            'message' => 'Note added',
            'note'    => $note->load('author'),
        ]);
    }

    public function deleteNote(Order $order, $noteId)
    {
        // ✅ FIXED: Add authorization check
        $this->authorize('orders.edit');
        $this->authorizeOrderView($order);

        $note = $order->notes()->findOrFail($noteId);
        $note->delete();

        Log::info('Note deleted from order', ['order_id' => $order->id, 'note_id' => $noteId]);

        return response()->json(['message' => 'Note deleted']);
    }

    public function statusLog(Order $order)
    {
        // ✅ FIXED: Add authorization check
        $this->authorizeOrderView($order);

        return response()->json(
            $order->statusLogs()->with('user')->latest()->get()
        );
    }

    /**
     * ✅ FIXED: Extract to private method to avoid duplication
     */
    private function recalculateOrderTotals(Order $order): void
    {
        $order->total_amount     = $order->items()->get()->sum(fn($i) => $i->qty * $i->unit_price);
        $order->remaining_amount = max(0, $order->total_amount - $order->discount_amount - $order->deposit_amount);
        $order->updated_by       = auth()->id();
        $order->save();
    }
}
