<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\Notifications\Services\NotificationService;

class CheckReservedStockAvailability extends Command
{
    protected $signature = 'orders:check-reserved-stock';
    protected $description = 'Check if stock has become available for reserved_confirmed orders (PRD §7.7)';

    public function __construct(protected NotificationService $notificationService)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // PHASE 4 FIX: Load all reserved orders with items in one query
        $reservedOrders = Order::with('items.variant')
            ->where('current_status', 'reserved_confirmed')
            ->get();

        if ($reservedOrders->isEmpty()) {
            $this->info('No reserved_confirmed orders found.');
            return;
        }

        // PHASE 4 FIX: Collect all variant IDs and fetch stock in ONE query
        $variantIds = $reservedOrders
            ->flatMap(fn($o) => $o->items->pluck('variant_id'))
            ->unique()
            ->values()
            ->toArray();

        // Single query for all stock quantities
        $stockByVariant = \App\Modules\InventoryWarehouse\Models\Stock::whereIn('variant_id', $variantIds)
            ->selectRaw('variant_id, SUM(qty) as total_qty')
            ->groupBy('variant_id')
            ->pluck('total_qty', 'variant_id');

        $notified = 0;

        foreach ($reservedOrders as $order) {
            if ($order->items->isEmpty()) continue;

            $allAvailable = true;

            foreach ($order->items as $item) {
                if (! $item->variant) continue;

                $availableQty = (int) ($stockByVariant[$item->variant_id] ?? 0);

                if ($availableQty < $item->qty) {
                    $allAvailable = false;
                    break;
                }
            }

            if ($allAvailable) {
                $firstVariant = $order->items->first()->variant;
                $sku = $firstVariant->sku ?? "V-{$firstVariant->id}";

                $this->notificationService->reservedConfirmedStockAvailable(
                    $order->id,
                    $order->order_number,
                    $sku
                );
                $notified++;
            }
        }

        $this->info("Checked {$reservedOrders->count()} reserved_confirmed orders. Sent {$notified} stock availability notifications.");
    }
}