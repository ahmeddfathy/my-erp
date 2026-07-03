<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an expense is created or modified.
 * Updates the AccountingManager and ExpensesManager in real-time.
 *
 * Channel: accounting
 * JS listener: .listen('.expense.changed', callback)
 *
 * action: 'created' | 'updated' | 'deleted'
 */
class ExpenseCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $expenseId,
        public readonly string $action,
        public readonly float  $amount,
        public readonly string $category,
        public readonly ?int   $storeId = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('accounting')];
    }

    public function broadcastAs(): string
    {
        return 'expense.changed';
    }
}
