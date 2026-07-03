<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a payment/collection is recorded against an order.
 * Updates the AccountingManager, ExpensesManager, and Dashboard in real-time.
 *
 * Channel: accounting
 * JS listener: .listen('.payment.received', callback)
 */
class PaymentReceivedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $collectionId,
        public readonly int    $orderId,
        public readonly string $orderNumber,
        public readonly float  $amount,
        public readonly string $financialStatus,
        public readonly ?int   $cashAccountId = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('accounting'),
            new Channel('orders'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'payment.received';
    }
}
