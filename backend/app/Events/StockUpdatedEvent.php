<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when stock levels change (reservation, release, restore, adjustment).
 * Updates the InventoryManager in real-time.
 *
 * Channel: inventory
 * JS listener: .listen('.stock.updated', callback)
 *
 * movementType values: reservation, release, restore, return_restore, exchange_restore, adjustment, sale
 */
class StockUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $variantId,
        public readonly ?int   $warehouseId,
        public readonly string $movementType,
        public readonly int    $qtyChange,
        public readonly int    $newAvailableQty,
        public readonly int    $newReservedQty,
        public readonly ?string $sku = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('inventory')];
    }

    public function broadcastAs(): string
    {
        return 'stock.updated';
    }
}
