<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Events\OrderReadyForShippingEvent;
use App\Modules\InventoryWarehouse\Models\WarehouseTask;
use App\Modules\InventoryWarehouse\Services\WarehouseTaskService;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Resources\ShipmentResource;
use App\Modules\Shipping\Services\ShippingService;
use Illuminate\Http\Request;

class WarehouseTaskController extends Controller
{
    public function __construct(
        protected WarehouseTaskService $taskService,
        protected ShippingService $shippingService,
    ) {}

    /** GET /warehouse/tasks */
    public function index(Request $request)
    {
        $filters = $request->only(['assigned_to', 'status', 'task_type']);
        $user = $request->user();

        // Keepers can only see tasks assigned to them.
        if ($user && $user->can('warehouse.view') && !$user->can('warehouse.manage')) {
            $filters['assigned_to'] = $user->id;
        }

        // Store-scoped filtering (store_id from request)
        if ($request->filled('store_id')) {
            $filters['store_id'] = $request->store_id;
        }

        $tasks = $this->taskService->getPendingTasks($filters);
        return response()->json($tasks);
    }

    /** POST /warehouse/tasks/{id}/assign */
    public function assign(Request $request, int $taskId)
    {
        $request->validate(['assigned_to' => 'required|exists:users,id']);

        try {
            $task = $this->taskService->assign($taskId, $request->assigned_to);
            return response()->json(['message' => 'Task assigned', 'task' => $task]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** POST /warehouse/tasks/{id}/unassign */
    public function unassign(Request $request, int $taskId)
    {
        try {
            $task = $this->taskService->unassign($taskId);
            return response()->json(['message' => 'Task acceptance cancelled', 'task' => $task]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** POST /warehouse/tasks/{id}/complete */
    public function complete(Request $request, int $taskId)
    {
        $request->validate(['notes' => 'nullable|string|max:500']);
        $user = $request->user();

        try {
            // Keepers can only complete their own assigned tasks.
            if ($user && $user->can('warehouse.view') && !$user->can('warehouse.manage')) {
                $task = WarehouseTask::findOrFail($taskId);
                if ((int) $task->assigned_to !== (int) $user->id) {
                    return response()->json(['message' => 'You can only complete tasks assigned to you.'], 403);
                }
            }

            $task = $this->taskService->complete($taskId, auth()->id(), $request->notes);

            $order = $task->order;
            if ($task->task_type === 'preparation' && $order?->current_status === 'ready_for_shipping') {
                // Notify shipping only for preparation tasks that actually made the order ready.
                broadcast(new OrderReadyForShippingEvent(
                    orderId:      $order->id,
                    orderNumber:  $order->order_number,
                    customerName: $order->customer_name,
                    governorate:  $order->governorate ?? '',
                ));
            }

            $message = $task->task_type === 'preparation'
                ? 'Task completed, order is ready for shipping'
                : 'Task completed';

            return response()->json(['message' => $message, 'task' => $task]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function readyForHandoff()
    {
        $shipments = Shipment::with(['order.warehouseTask', 'company'])
            ->where('status', 'created')
            ->whereHas('order.warehouseTask', function ($query) {
                $query->whereNull('return_id')
                      ->whereNull('exchange_id')
                      ->where('status', 'completed');
            })
            ->latest()
            ->paginate(20);

        return ShipmentResource::collection($shipments);
    }

    /** POST /warehouse/shipments/{shipment}/handoff */
    public function handoffShipment(Request $request, Shipment $shipment)
    {
        if ($shipment->status !== 'created') {
            return response()->json([
                'message' => 'يمكن تسليم الشحنة لشركة الشحن فقط وهي في حالة تم إنشاء البوليصة.',
            ], 422);
        }

        try {
            $updated = $this->shippingService->updateStatus(
                $shipment,
                'in_transit',
                $request->input('notes', 'تم التسليم لشركة الشحن بواسطة المخزن')
            );

            return response()->json([
                'message' => 'تم تسجيل تسليم الشحنة لشركة الشحن.',
                'shipment' => new ShipmentResource($updated),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** POST /warehouse/tasks/{id}/cancel-complete */
    public function cancelComplete(Request $request, int $taskId)
    {
        try {
            $task = $this->taskService->cancelComplete($taskId);
            return response()->json(['message' => 'تم إلغاء إكمال المهمة وإعادتها للتجهيز بنجاح.', 'task' => $task]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
