<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a warehouse task is created (after order confirmation).
 * Notifies warehouse team's WarehouseTasksManager in real-time.
 *
 * Channel: warehouse
 * JS listener: .listen('.warehouse.task_created', callback)
 */
class WarehouseTaskCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $taskId,
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly string $customerName,
        public readonly string $governorate,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('warehouse')];
    }

    public function broadcastAs(): string
    {
        return 'warehouse.task_created'; // JS: .listen('.warehouse.task_created', ...)
    }
}
