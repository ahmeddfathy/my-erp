<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a new order is created (manual or via webhook).
 * Notifies the orders dashboard in real-time.
 *
 * Channel: orders  (public — all authenticated users on the dashboard)
 * JS listener: .listen('.order.created', callback)
 */
class OrderCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly string $customerName,
        public readonly string $governorate,
        public readonly float  $totalAmount,
        public readonly string $status,
    ) {}

    public function broadcastOn(): array
    {
        // Public channel — every authenticated frontend tab can listen
        return [new Channel('orders')];
    }

    public function broadcastAs(): string
    {
        return 'order.created'; // JS: .listen('.order.created', ...)
    }
}
