<?php

namespace App\Modules\OrdersOperations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Controllers\Concerns\AuthorizesOrderAccess;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderDistribution;
use App\Modules\OrdersOperations\Models\OrderDistributionItem;
use App\Modules\OrdersOperations\Models\OrderFollowUp;
use App\Modules\InventoryWarehouse\Services\ReservationService;
use App\Modules\InventoryWarehouse\Services\WarehouseTaskService;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\FollowupType;
use App\Modules\CRM\Services\FollowupService;
use App\Modules\Notifications\Services\NotificationService;
use App\Events\OrderStatusChangedEvent;
use App\Events\WarehouseTaskCreatedEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeamOperationsController extends Controller
{
    use AuthorizesOrderAccess;

    public function __construct(
        protected ReservationService $reservationService,
        protected WarehouseTaskService $warehouseTaskService,
        protected NotificationService $notificationService,
        protected FollowupService $followupService,
    ) {}

    public function unassignedOrders(Request $request)
    {
        $query = Order::with(['items.variant.product', 'store', 'customer'])
            ->whereNull('current_owner_id')
            ->whereIn('current_status', ['new', 'postponed_by_customer']);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        return response()->json($query->latest()->paginate(50));
    }

    public function myQueue(Request $request)
    {
        $query = Order::with(['items.variant.product', 'store', 'followUps', 'customer'])
            ->where('current_owner_id', auth()->id())
            ->whereNotIn('current_status', [
                'delivered', 'cancelled_before_shipping', 'duplicate',
                'returned', 'not_delivered_return', 'return_approved', 'return_completed',
                'exchange', 'refund', 'refunded', 'exchanged', 'exchange_approved',
                'exchange_completed',
                'reserved_confirmed', 'ready_for_shipping', 'shipment_created',
                'shipped', 'out_for_delivery'
            ]);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        return response()->json($query->latest()->paginate(50));
    }

    /** Bulk-assign multiple orders to one user (admin action) */
    public function assign(Request $request)
    {
        $validated = $request->validate([
            'order_ids'   => 'required|array',
            'order_ids.*' => 'exists:orders,id',
            'user_id'     => 'required|exists:users,id',
        ]);

        $orders = Order::whereIn('id', $validated['order_ids'])->get();

        Order::whereIn('id', $validated['order_ids'])->update([
            'current_owner_id' => $validated['user_id'],
            'updated_by'       => auth()->id(),
        ]);

        // PRD §9.5 — notify assigned user for each order
        foreach ($orders as $order) {
            $this->notificationService->orderAssigned($validated['user_id'], $order->id, $order->order_number);
        }

        return response()->json(['message' => 'Orders assigned successfully.']);
    }

    /**
     * POST /team-operations/distribute
     * Smart distribution: split orders among multiple team members.
     * Supports fixed quantities and percentages with auto-remainder.
     */
    public function distribute(Request $request)
    {
        $validated = $request->validate([
            'order_ids'            => 'required|array',
            'order_ids.*'          => 'exists:orders,id',
            'distribution'         => 'required|array',
            'distribution.*.user_id' => 'required|exists:users,id',
            'distribution.*.type'  => 'required|in:fixed,percentage',
            'distribution.*.value' => 'required|numeric|min:0',
        ]);

        $orderIds = $validated['order_ids'];
        $distRules = $validated['distribution'];
        $totalOrders = count($orderIds);
        $assignedOrders = [];
        $remainingIds = $orderIds;

        // Calculate how many orders each user gets
        $allocations = [];
        $totalFixed = 0;
        $totalPercentage = 0;

        foreach ($distRules as $rule) {
            if ($rule['type'] === 'fixed') {
                $totalFixed += $rule['value'];
            }
        }

        $remainingAfterFixed = $totalOrders - $totalFixed;

        foreach ($distRules as $rule) {
            if ($rule['type'] === 'fixed') {
                $count = min((int)$rule['value'], count($remainingIds));
            } else {
                $count = (int)round(($rule['value'] / 100) * $remainingAfterFixed);
                $count = min($count, count($remainingIds));
            }
            $count = max(0, min($count, count($remainingIds)));
            $allocations[$rule['user_id']] = $count;
        }

        // Redistribute any unallocated remainder
        $allocatedTotal = array_sum($allocations);
        if ($allocatedTotal < $totalOrders && !empty($distRules)) {
            $remainder = $totalOrders - $allocatedTotal;
            // Give remainder to first user in the list
            $firstUserId = $distRules[0]['user_id'];
            $allocations[$firstUserId] = ($allocations[$firstUserId] ?? 0) + $remainder;
        }

        DB::beginTransaction();
        try {
            $distribution = OrderDistribution::create([
                'assigned_by'      => auth()->id(),
                'total_orders'     => $totalOrders,
                'distribution_data' => $distRules,
            ]);

            foreach ($allocations as $userId => $count) {
                if ($count <= 0) continue;
                $takeIds = array_splice($remainingIds, 0, $count);

                Order::whereIn('id', $takeIds)->update([
                    'current_owner_id' => $userId,
                    'assigned_at'      => now(),
                    'updated_by'       => auth()->id(),
                ]);

                foreach ($takeIds as $orderId) {
                    OrderDistributionItem::create([
                        'distribution_id' => $distribution->id,
                        'order_id'        => $orderId,
                        'user_id'         => $userId,
                        'method'          => $this->getMethodForUser($userId, $distRules),
                        'value'           => $this->getValueForUser($userId, $distRules),
                    ]);

                    $order = Order::find($orderId);
                    $this->notificationService->orderAssigned($userId, $orderId, $order->order_number);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'فشلت عملية التوزيع: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'message' => 'تم توزيع الطلبات بنجاح',
            'distribution' => $distribution->load('items.user'),
        ]);
    }

    private function getMethodForUser(int $userId, array $rules): ?string
    {
        foreach ($rules as $rule) {
            if ((int)$rule['user_id'] === $userId) return $rule['type'];
        }
        return null;
    }

    private function getValueForUser(int $userId, array $rules): ?float
    {
        foreach ($rules as $rule) {
            if ((int)$rule['user_id'] === $userId) return (float)$rule['value'];
        }
        return null;
    }

    /**
     * GET /team-operations/distribution-history
     * Paginated distribution history with details.
     */
    public function distributionHistory(Request $request)
    {
        $query = OrderDistribution::with([
            'assignedBy:id,name',
            'items.user:id,name',
        ]);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        return response()->json($query->latest()->paginate(20));
    }

    /**
     * GET /team-operations/team-load
     * Current load for each team member (orders count + oldest assignment).
     */
    public function teamLoad(Request $request)
    {
        $users = \App\Models\User::role('confirmation')
            ->where('is_active', true)
            ->get(['id', 'name']);

        $loads = $users->map(function ($user) use ($request) {
            $query = Order::where('current_owner_id', $user->id)
                ->whereNotIn('current_status', [
                    'delivered', 'cancelled_before_shipping', 'duplicate',
                    'returned', 'not_delivered_return', 'return_approved', 'return_completed',
                    'exchange', 'refund', 'refunded', 'exchanged', 'exchange_approved',
                    'exchange_completed',
                    'reserved_confirmed', 'ready_for_shipping', 'shipment_created',
                    'shipped', 'out_for_delivery'
                ]);

            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            $orders = $query->get(['id', 'order_number', 'current_status', 'assigned_at', 'customer_name', 'remaining_amount']);

            return [
                'user'           => $user,
                'total_orders'   => $orders->count(),
                'oldest_assignment' => $orders->min('assigned_at'),
                'orders'         => $orders,
            ];
        })->sortByDesc('total_orders')->values();

        return response()->json($loads);
    }

    /**
     * Confirm an order and attempt to reserve stock.
     * PRD §7.6 — stock reserved upon confirmation, not at shipping.
     * PRD §7.7 — if stock insufficient, set to reserved_confirmed (محجوز مؤكد).
     * PRD §7.8 — set preparation_deadline based on 3PM rule.
     */
    public function confirmOrder(Request $request, Order $order)
    {
        abort_if($this->isModerationOnly(), 403, 'غير مصرح لك بتأكيد هذا الطلب.');

        $this->authorizeOrderEdit($order);

        if ($response = $this->ensureConfirmationOwnsOrder($order)) {
            return $response;
        }

        $reservationWarning = null;
        $finalStatus        = 'confirmed';

        try {
            $items = $order->items->map(fn($i) => [
                'variant_id' => $i->variant_id,
                'qty'        => $i->qty,
            ])->toArray();

            $this->reservationService->reserve($order->id, $items);

        } catch (\Exception $e) {
            // PRD §7.7 — insufficient stock → محجوز مؤكد (reserved_confirmed)
            $finalStatus        = 'reserved_confirmed';
            $reservationWarning = $e->getMessage();
        }

        // PRD §7.8 — 3PM rule: set preparation_deadline
        // Exception: reserved_confirmed orders are excluded from the 3PM deadline rule (PRD §7.7)
        $preparationDeadline = null;
        if ($finalStatus !== 'reserved_confirmed') {
            $preparationDeadline = $this->setPreparationDeadline();
        }

        $order->update([
            'current_status'       => $finalStatus,
            'preparation_deadline' => $preparationDeadline,
            'updated_by'           => auth()->id(),
        ]);

        // 🔴 Real-Time: broadcast status change to 'orders' channel
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    'new',
            newStatus:    $finalStatus,
            customerName: $order->customer_name,
        ));

        return response()->json([
            'message'             => $finalStatus === 'confirmed'
                ? 'Order confirmed and stock reserved'
                : 'Order set to Reserved-Confirmed (stock insufficient for full reservation)',
            'status'              => $finalStatus,
            'order'               => $order->load('items'),
            'reservation_warning' => $reservationWarning,
        ]);
    }

    /**
     * Calculate preparation deadline based on 3PM rule.
     * PRD §7.8 — before 15:00 → same day 23:59:59, at/after 15:00 → next day 23:59:59
     */
    private function setPreparationDeadline(): \Carbon\Carbon
    {
        $now    = \Carbon\Carbon::now();
        $cutoff = $now->copy()->setTime(15, 0, 0);

        return $now->lt($cutoff)
            ? $now->copy()->setTime(23, 59, 59)
            : $now->copy()->addDay()->setTime(23, 59, 59);
    }

    /**
     * Schedule a follow-up and auto-return date.
     * PRD §7.5 — if not confirmed within 4 days of follow_up_at, auto-return to the unassigned queue.
     */
    public function setFollowUp(Request $request, Order $order)
    {
        abort_if($this->isModerationOnly(), 403, 'غير مصرح لك بجدولة المتابعة.');

        $this->authorizeOrderEdit($order);

        $validated = $request->validate([
            'follow_up_at' => 'required|date',
            'note'         => 'nullable|string',
            'status'       => 'nullable|string|in:postponed_by_customer,on_hold',
        ]);

        $targetStatus = $validated['status'] ?? 'postponed_by_customer';
        $oldStatus = $order->current_status;

        // PRD §7.5 — auto_return_at = follow_up_at + 4 days (only for postponed)
        $autoReturnAt = $targetStatus === 'postponed_by_customer'
            ? \Carbon\Carbon::parse($validated['follow_up_at'])->addDays(4)
            : null;

        $order->update([
            'current_status' => $targetStatus,
            'auto_return_at' => $autoReturnAt,
            'updated_by'     => auth()->id(),
        ]);

        if ($targetStatus === 'on_hold') {
            // CRM followup (يظهر في شاشة CRM FollowupManager)
            $customer = Customer::findOrCreateByPhone(
                $order->store_id,
                $order->customer_phone,
                ['name' => $order->customer_name, 'address' => $order->customer_address]
            );
            $followupType = FollowupType::firstOrCreate(
                ['name' => 'انتظار رد العميل'],
                [
                    'store_id'        => null,
                    'description'     => 'متابعة تلقائية عندما لا يرد العميل ويوضع الطلب في قيد الانتظار',
                    'default_message' => 'مرحباً {customer_name}، نود تذكيرك بطلبك رقم {order_number}. يرجى الرد لتأكيد الطلب.',
                    'is_active'       => true,
                ]
            );
            $this->followupService->scheduleFollowup([
                'store_id'         => $order->store_id,
                'customer_id'      => $customer->id,
                'order_id'         => $order->id,
                'followup_type_id' => $followupType->id,
                'scheduled_date'   => $validated['follow_up_at'],
                'notes'            => $validated['note'] ?? 'العميل لم يرد بعد - قيد الانتظار',
            ]);
        } else {
            // postponed_by_customer → OrderFollowUp القديم مع auto_return
            OrderFollowUp::create([
                'order_id'     => $order->id,
                'follow_up_at' => $validated['follow_up_at'],
                'type'         => 'pre_confirmation',
                'status'       => 'pending',
                'assigned_to'  => $order->current_owner_id ?? auth()->id(),
                'created_by'   => auth()->id(),
            ]);
        }

        if (!empty($validated['note'])) {
            $order->notes()->create([
                'body'       => $validated['note'],
                'created_by' => auth()->id(),
            ]);
        }

        // 🔴 Real-Time
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    $oldStatus,
            newStatus:    $targetStatus,
            customerName: $order->customer_name,
        ));

        return response()->json([
            'message'        => 'Follow-up set successfully.',
            'follow_up_at'   => $validated['follow_up_at'],
            'auto_return_at' => $autoReturnAt?->toDateTimeString(),
        ]);
    }

    public function markDuplicate(Request $request, Order $order)
    {
        abort_if($this->isModerationOnly(), 403, 'غير مصرح لك بوضع الطلب كمكرر.');

        $this->authorizeOrderEdit($order);

        $oldStatus = $order->current_status;
        $order->update([
            'current_status' => 'duplicate',
            'updated_by'     => auth()->id(),
        ]);

        // 🔴 Real-Time
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    $oldStatus,
            newStatus:    'duplicate',
            customerName: $order->customer_name,
        ));

        return response()->json(['message' => 'Order marked as duplicate', 'order' => $order]);
    }

    /**
     * Cancel an order and release any stock reservations.
     * PRD §13.2 — stock is returned on cancellation after confirmation.
     * Req 23.2 — wrapped in DB::transaction().
     */
    public function cancelOrder(Request $request, Order $order)
    {
        if ($this->isModerationOnly()) {
            abort_if((int) $order->created_by !== (int) auth()->id(), 403, 'غير مصرح لك بإلغاء هذا الطلب.');
        }

        $this->authorizeOrderEdit($order);

        $oldStatus = $order->current_status;

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $request) {
            try {
                $this->reservationService->release($order->id);
            } catch (\Exception $e) {
                // No reservation found — safe to ignore
            }

            $order->update([
                'current_status' => 'cancelled_before_shipping',
                'updated_by'     => auth()->id(),
            ]);

            app(\App\Modules\InventoryWarehouse\Services\WarehouseTaskService::class)->cancelForOrder($order->id);

            if ($request->filled('reason')) {
                $order->notes()->create([
                    'body'       => 'سبب الإلغاء: ' . $request->reason,
                    'created_by' => auth()->id(),
                ]);
            }
        });

        // 🔴 Real-Time
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    $oldStatus,
            newStatus:    'cancelled_before_shipping',
            customerName: $order->customer_name,
        ));

        return response()->json(['message' => 'Order cancelled', 'order' => $order->fresh()]);
    }

    /**
     * GET /team-operations/ready-for-shipping
     * Orders that warehouse completed and are ready to be shipped.
     */
    public function readyForShipping()
    {
        $orders = Order::with(['items.variant.product', 'store', 'owner', 'customer'])
            ->where('current_status', 'ready_for_shipping')
            ->latest()
            ->paginate(50);

        return response()->json($orders);
    }

    /**
     * POST /team-operations/preparing/{order}
     * Warehouse keeper marks order as being prepared (in_progress).
     */
    public function markPreparing(Order $order)
    {
        $this->authorizeOrderEdit($order);

        if (!in_array($order->current_status, ['confirmed', 'shipment_created'])) {
            return response()->json(['message' => 'Order must be confirmed or shipment created before preparing'], 422);
        }

        $oldStatus = $order->current_status;
        $order->update([
            'current_status' => 'preparing',
            'updated_by'     => auth()->id(),
        ]);

        // 🔴 Real-Time
        broadcast(new OrderStatusChangedEvent(
            orderId:      $order->id,
            orderNumber:  $order->order_number,
            oldStatus:    $oldStatus,
            newStatus:    'preparing',
            customerName: $order->customer_name,
        ));

        return response()->json(['message' => 'Order marked as preparing', 'order' => $order]);
    }

    /**
     * POST /team-operations/claim/{order}
     * Confirmation Agent claims (self-assigns) an unassigned order.
     */
    public function claimOrder(Request $request, Order $order)
    {
        if ($order->current_owner_id !== null) {
            return response()->json(['message' => 'هذا الطلب تم استلامه بالفعل من قبل زميل آخر.'], 422);
        }

        if (!in_array($order->current_status, ['new', 'postponed_by_customer'])) {
            return response()->json(['message' => 'يمكنك فقط استلام الطلبات الجديدة أو المؤجلة.'], 422);
        }

        try {
            $lockedOrder = DB::transaction(function () use ($order) {
                $locked = Order::where('id', $order->id)->lockForUpdate()->first();

                if ($locked->current_owner_id !== null) {
                    throw new \Exception('هذا الطلب تم استلامه بالفعل من قبل زميل آخر.');
                }

                $locked->update([
                    'current_owner_id' => auth()->id(),
                    'assigned_at'      => now(),
                    'updated_by'       => auth()->id(),
                ]);

                $locked->notes()->create([
                    'body'       => 'تم استلام الطلب من قبل الموظف ذاتياً لبدء عملية التأكيد.',
                    'created_by' => auth()->id(),
                ]);

                return $locked;
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->notificationService->orderAssigned(auth()->id(), $lockedOrder->id, $lockedOrder->order_number);

        broadcast(new OrderStatusChangedEvent(
            orderId:      $lockedOrder->id,
            orderNumber:  $lockedOrder->order_number,
            oldStatus:    $lockedOrder->current_status,
            newStatus:    $lockedOrder->current_status,
            customerName: $lockedOrder->customer_name,
        ));

        return response()->json([
            'message' => 'تم استلام الطلب بنجاح وهو الآن في قائمتك الشخصية.',
            'order'   => $lockedOrder,
        ]);
    }
}
