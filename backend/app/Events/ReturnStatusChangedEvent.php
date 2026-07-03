<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a return or exchange is created/approved/rejected/completed.
 * Updates the ReturnsManager in real-time.
 *
 * Channel: returns
 * JS listener: .listen('.return.changed', callback)
 *
 * kind: 'return' | 'exchange'
 * action: 'created' | 'approved' | 'rejected' | 'completed'
 */
class ReturnStatusChangedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $entityId,
        public readonly string $kind,
        public readonly string $action,
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly ?string $newStatus = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('returns')];
    }

    public function broadcastAs(): string
    {
        return 'return.changed';
    }
}
