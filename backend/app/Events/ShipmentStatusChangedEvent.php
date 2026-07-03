<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a shipment status changes (from Bosta webhook or manual update).
 * Updates the ShippingManager and order status views in real-time.
 *
 * Channel: shipping + orders
 * JS listener: .listen('.shipment.status_changed', callback)
 */
class ShipmentStatusChangedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int     $shipmentId,
        public readonly ?int    $orderId,
        public readonly ?string $orderNumber,
        public readonly string  $waybillNumber,
        public readonly ?string $oldStatus,
        public readonly string  $newStatus,
        public readonly ?int    $bostaState = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('shipping'),
            new Channel('orders'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'shipment.status_changed';
    }
}
