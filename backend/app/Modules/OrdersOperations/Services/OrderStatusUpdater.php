<?php

namespace App\Modules\OrdersOperations\Services;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderStatusLog;
use App\Events\OrderStatusChangedEvent;
use Illuminate\Support\Facades\Log;

class OrderStatusUpdater
{
    /**
     * Evaluate if a status transition is safe and valid.
     *
     * @return array{safe: bool, warning: ?string, blocking: bool}
     */
    public function evaluate(Order $order, string $newStatus, ?string $eventAt = null): array
    {
        $oldStatus = $order->current_status;

        if ($oldStatus === $newStatus) {
            return [
                'safe'     => true,
                'warning'  => null,
                'blocking' => false,
            ];
        }

        if (!$order->canTransitionTo($newStatus)) {
            return [
                'safe'     => false,
                'warning'  => "انتقال غير صالح للحالة من '{$oldStatus}' إلى '{$newStatus}'",
                'blocking' => true,
            ];
        }

        // Add warnings for potential issues (e.g. regressing from delivered to pending, etc.)
        $regressive = false;
        if ($oldStatus === 'delivered' && in_array($newStatus, ['new', 'pending', 'confirmed', 'preparing', 'ready_for_shipping', 'shipped', 'out_for_delivery'])) {
            $regressive = true;
        }

        if ($regressive) {
            return [
                'safe'     => false,
                'warning'  => "تحذير: محاولة إرجاع حالة الطلب من توصيل ناجح '{$oldStatus}' إلى حالة سابقة '{$newStatus}'",
                'blocking' => false,
            ];
        }

        return [
            'safe'     => true,
            'warning'  => null,
            'blocking' => false,
        ];
    }

    /**
     * Apply a status transition to an order.
     */
    public function apply(Order $order, string $newStatus, ?string $eventAt = null, ?User $changedBy = null, ?string $notes = null): Order
    {
        $oldStatus = $order->current_status;

        if ($oldStatus === $newStatus) {
            return $order;
        }

        if (!$order->canTransitionTo($newStatus)) {
            throw new \RuntimeException("انتقال غير صالح للحالة من '{$oldStatus}' إلى '{$newStatus}'");
        }

        $order->current_status = $newStatus;
        $order->save(); // The boot method of Order handles logging and WooCommerce sync!

        // Broadcast the event
        try {
            broadcast(new OrderStatusChangedEvent(
                orderId:      $order->id,
                orderNumber:  $order->order_number,
                oldStatus:    (string) ($oldStatus ?? ''),
                newStatus:    $newStatus,
                customerName: (string) ($order->customer_name ?? '')
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to broadcast OrderStatusChangedEvent', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }

        return $order;
    }
}
