<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an order status changes.
 * Updates Kanban board / list view across all tabs automatically.
 *
 * Channel: orders
 * JS listener: .listen('.order.status_changed', callback)
 */
class OrderStatusChangedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly string $oldStatus,
        public readonly string $newStatus,
        public readonly string $customerName,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('orders')];
    }

    public function broadcastAs(): string
    {
        return 'order.status_changed'; // JS: .listen('.order.status_changed', ...)
    }
}
