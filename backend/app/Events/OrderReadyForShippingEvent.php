<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a warehouse task is completed and the order moves to ready_for_shipping.
 * Notifies ShippingManager and ShippingTeamDashboard in real-time.
 *
 * Channel: shipping  (all shipping team members)
 * Also fires on: orders (updates Kanban)
 *
 * JS listener: .listen('.order.ready_for_shipping', callback)
 */
class OrderReadyForShippingEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly string $customerName,
        public readonly string $governorate,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('shipping'), // → ShippingManager, ShippingTeamDashboard
            new Channel('orders'),   // → OrdersManager Kanban (status change)
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.ready_for_shipping';
    }
}
