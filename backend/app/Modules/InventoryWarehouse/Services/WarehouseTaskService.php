<?php

namespace App\Modules\InventoryWarehouse\Services;

use App\Modules\InventoryWarehouse\Models\WarehouseTask;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Support\Facades\DB;

class WarehouseTaskService
{
    /**
     * Get pending warehouse tasks with order details.
     */
    public function getPendingTasks(array $filters = [])
    {
        $query = WarehouseTask::with([
            'order.items.variant.product',
            'order.items.variant.color',
            'order.items.variant.size',
            'order.store',
            'order.owner:id,name',
            'assignee',
            'completedBy:id,name',
        ]);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->whereIn('status', ['pending', 'in_progress', 'completed']);
        }

        if (!empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (!empty($filters['store_id'])) {
            $query->whereHas('order', fn($q) => $q->where('store_id', $filters['store_id']));
        }

        if (!empty($filters['task_type'])) {
            if ($filters['task_type'] === 'preparation') {
                $query->whereNull('return_id')->whereNull('exchange_id');
            } elseif ($filters['task_type'] === 'return_receipt') {
                $query->whereNotNull('return_id');
            } elseif ($filters['task_type'] === 'exchange_receipt') {
                $query->whereNotNull('exchange_id');
            }
        }

        return $query->latest()->paginate(20);
    }

    /**
     * Create a warehouse task when an order is confirmed and ready for preparation.
     * With Smart Warehouse Bypass: completed immediately, transitions order to ready_for_shipping,
     * and completes reservation.
     */
    public function createForOrder(int $orderId, ?int $createdBy = null): WarehouseTask
    {
        $userId = $createdBy ?? auth()->id() ?? 1;

        // Avoid duplicate preparation tasks without mixing in return/exchange receipt tasks.
        $existing = WarehouseTask::where('order_id', $orderId)
            ->whereNull('return_id')
            ->whereNull('exchange_id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($orderId, $userId) {
            $task = WarehouseTask::create([
                'order_id'     => $orderId,
                'status'       => 'pending',
                'created_by'   => $userId,
            ]);

            return $task->fresh(['order']);
        });
    }

    /**
     * Assign a task to a warehouse keeper.
     */
    public function assign(int $taskId, int $assignedTo): WarehouseTask
    {
        return DB::transaction(function () use ($taskId, $assignedTo) {
            $task = WarehouseTask::findOrFail($taskId);
            $task->update([
                'assigned_to' => $assignedTo,
                'status'      => 'in_progress',
            ]);

            $order = $task->order;
            $order->update([
                'current_status' => 'preparing',
                'updated_by'     => $assignedTo,
            ]);

            return $task->fresh('assignee');
        });
    }

    /**
     * Unassign a task (cancel acceptance) and revert order status.
     */
    public function unassign(int $taskId): WarehouseTask
    {
        return DB::transaction(function () use ($taskId) {
            $task = WarehouseTask::findOrFail($taskId);

            if ($task->status !== 'in_progress') {
                throw new \Exception("لا يمكن إلغاء استلام المهمة إلا إذا كانت قيد التنفيذ.");
            }

            $task->update([
                'assigned_to' => null,
                'status'      => 'pending',
            ]);

            $order = $task->order;
            if ($order) {
                $order->update([
                    'current_status' => 'shipment_created',
                    'updated_by'     => auth()->id(),
                ]);
            }

            return $task->fresh(['assignee', 'completedBy']);
        });
    }

    /**
     * Mark a task as completed and transition order to ready_for_shipping.
     */
    public function complete(int $taskId, int $completedBy, ?string $notes = null): WarehouseTask
    {
        return DB::transaction(function () use ($taskId, $completedBy, $notes) {
            $task = WarehouseTask::findOrFail($taskId);

            if ($task->status === 'completed') {
                throw new \Exception("Task already completed.");
            }

            // Check if return_id is set
            if ($task->return_id) {
                $return = \App\Modules\ReturnsExchanges\Models\OrderReturn::findOrFail($task->return_id);
                
                foreach ($return->items as $item) {
                    if ($item->returned_to_stock) {
                        $stock = \App\Modules\InventoryWarehouse\Models\Stock::where('variant_id', $item->variant_id)->lockForUpdate()->first();
                        if ($stock) {
                            $stock->qty += $item->quantity;
                            $stock->available_quantity += $item->quantity;
                            $stock->updated_by = $completedBy;
                            $stock->save();

                            \App\Modules\InventoryWarehouse\Models\StockMovement::create([
                                'stock_id'       => $stock->id,
                                'movement_type'  => 'return_restore',
                                'qty_change'     => $item->quantity,
                                'reference_type' => 'order',
                                'reference_id'   => $return->order_id,
                                'created_by'     => $completedBy,
                            ]);
                        }
                    }
                }
                
                $return->process();

                if ($return->total_amount > 0) {
                    \App\Modules\ReturnsExchanges\Models\CustomerRefund::firstOrCreate([
                        'order_return_id' => $return->id,
                    ], [
                        'order_id'        => $return->order_id,
                        'amount'          => $return->total_amount,
                        'status'          => \App\Modules\ReturnsExchanges\Models\CustomerRefund::STATUS_PENDING,
                    ]);
                }

                $return->order->update([
                    'current_status' => 'return_completed',
                    'updated_by'     => $completedBy,
                ]);

                $task->update([
                    'status'       => 'completed',
                    'completed_by' => $completedBy,
                    'notes'        => $notes ?? 'تم تأكيد استلام المرتجع',
                    'completed_at' => now(),
                ]);

                return $task->fresh(['order', 'completedBy']);
            }

            // Check if exchange_id is set
            if ($task->exchange_id) {
                $exchange = \App\Modules\ReturnsExchanges\Models\OrderExchange::findOrFail($task->exchange_id);
                
                foreach ($exchange->items()->where('direction', 'returned')->get() as $item) {
                    if ($item->returned_to_stock) {
                        $stock = \App\Modules\InventoryWarehouse\Models\Stock::where('variant_id', $item->variant_id)->lockForUpdate()->first();
                        if ($stock) {
                            $stock->qty += $item->qty;
                            $stock->available_quantity += $item->qty;
                            $stock->updated_by = $completedBy;
                            $stock->save();

                            \App\Modules\InventoryWarehouse\Models\StockMovement::create([
                                'stock_id'       => $stock->id,
                                'movement_type'  => 'exchange_restore',
                                'qty_change'     => $item->qty,
                                'reference_type' => 'order',
                                'reference_id'   => $exchange->order_id,
                                'created_by'     => $completedBy,
                            ]);
                        }
                    }
                }

                $order = $exchange->order;
                $lossAmount = max(0, (float) $order->shipping_cost + (float) $exchange->actual_shipping_cost - (float) $exchange->shipping_fee);
                
                $exchange->update([
                    'status'      => 'completed',
                    'loss_amount' => $lossAmount,
                    'updated_by'  => $completedBy,
                ]);

                $order->update([
                    'current_status' => 'exchange_completed',
                    'updated_by'     => $completedBy,
                ]);

                $task->update([
                    'status'       => 'completed',
                    'completed_by' => $completedBy,
                    'notes'        => $notes ?? 'تم تأكيد استلام الاستبدال',
                    'completed_at' => now(),
                ]);

                return $task->fresh(['order', 'completedBy']);
            }

            // Normal order preparation task complete
            if (in_array($task->order->current_status, ['cancelled_before_shipping', 'on_hold', 'duplicate', 'postponed_by_customer'])) {
                throw new \Exception("لا يمكن إكمال المهمة لأن الطلب ملغي أو معلق أو مؤجل حالياً.");
            }

            $task->update([
                'status'       => 'completed',
                'completed_by' => $completedBy,
                'notes'        => $notes,
                'completed_at' => now(),
            ]);

            $order = $task->order;
            $order->update([
                'current_status' => 'ready_for_shipping',
                'updated_by'     => $completedBy,
            ]);

            app(ReservationService::class)->complete($order->id);

            return $task->fresh(['order', 'completedBy']);
        });
    }

    /**
     * Revert a completed task back to in_progress and restore reservation.
     */
    public function cancelComplete(int $taskId): WarehouseTask
    {
        return DB::transaction(function () use ($taskId) {
            $task = WarehouseTask::findOrFail($taskId);

            if ($task->status !== 'completed') {
                throw new \Exception("لا يمكن إلغاء إكمال المهمة إلا إذا كانت مكتملة بالفعل.");
            }

            if ($task->return_id || $task->exchange_id) {
                throw new \Exception("لا يمكن إلغاء إكمال مهام المرتجعات أو الاستبدال.");
            }

            $order = $task->order;

            // Check if shipment exists and is handoff/dispatched
            if ($order && $order->shipment) {
                if ($order->shipment->status !== 'created') {
                    throw new \Exception("لا يمكن إلغاء إكمال المهمة لأن الشحنة تم تسليمها بالفعل لمندوب الشحن.");
                }
            }

            // 1. Revert Task Status
            $task->update([
                'status'       => 'in_progress',
                'completed_by' => null,
                'completed_at' => null,
                'notes'        => null,
            ]);

            // 2. Revert Order Status back to preparing
            if ($order) {
                $order->update([
                    'current_status' => 'preparing',
                    'updated_by'     => auth()->id(),
                ]);
            }

            // 3. Revert Stock & Movements
            $outbounds = \App\Modules\InventoryWarehouse\Models\StockMovement::where('movement_type', 'outbound')
                ->where('reference_type', 'order')
                ->where('reference_id', $order->id)
                ->get();

            foreach ($outbounds as $movement) {
                $qty = abs($movement->qty_change);
                $stock = \App\Modules\InventoryWarehouse\Models\Stock::where('id', $movement->stock_id)->lockForUpdate()->first();

                if ($stock) {
                    $stock->reserved_quantity += $qty;
                    $stock->updated_by = auth()->id();
                    $stock->save();

                    $movement->delete();

                    try {
                        $sku = DB::table('product_variants')->where('id', $stock->variant_id)->value('sku');
                        broadcast(new \App\Events\StockUpdatedEvent(
                            variantId:        $stock->variant_id,
                            warehouseId:      $stock->warehouse_id ?? null,
                            movementType:     'reservation',
                            qtyChange:        -(int) $qty,
                            newAvailableQty:  (int) $stock->available_quantity,
                            newReservedQty:   (int) $stock->reserved_quantity,
                            sku:              $sku,
                        ));
                    } catch (\Throwable $e) {
                        \Log::warning('Failed to broadcast StockUpdatedEvent', ['error' => $e->getMessage()]);
                    }
                }
            }

            return $task->fresh(['order', 'assignee', 'completedBy']);
        });
    }

    /**
     * Cancel/delete any active warehouse task for an order.
     */
    public function cancelForOrder(int $orderId): void
    {
        WarehouseTask::where('order_id', $orderId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->delete();
    }
}
