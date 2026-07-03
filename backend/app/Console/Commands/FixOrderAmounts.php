<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Support\Facades\DB;

class FixOrderAmounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:fix-amounts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate order total_amount to reflect only products, and fix remaining_amount to include shipping.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting order amount fixes...');

        $orders = Order::with('items')->get();
        $fixedCount = 0;

        foreach ($orders as $order) {
            $productsTotal = $order->items->sum(function ($item) {
                return $item->qty * $item->unit_price;
            });

            $oldTotal = (float) $order->total_amount;
            $oldRemaining = (float) $order->remaining_amount;
            
            // Try to infer lost shipping cost for WooCommerce orders if shipping_cost is 0
            $shippingCost = (float) $order->shipping_cost;
            
            if ($shippingCost == 0 && $order->source === 'woocommerce') {
                // If the old total was significantly larger than the products total, it might contain the shipping.
                // old_total = products + shipping - discount
                // So inferred shipping = old_total - products + discount
                $inferredShipping = $oldTotal - $productsTotal + (float) $order->discount_amount;
                
                // Only infer if it makes sense (e.g. > 0 and reasonable). 
                // We will only do this if oldTotal exactly matches products + inferredShipping - discount
                // Actually, if oldTotal > productsTotal - discount
                if ($inferredShipping > 0) {
                    $shippingCost = $inferredShipping;
                    $order->shipping_cost = $shippingCost;
                    $this->info("Inferred shipping cost of {$shippingCost} for WooCommerce order #{$order->order_number}");
                }
            }

            $order->total_amount = $productsTotal;
            $newRemaining = max(0, $productsTotal + $shippingCost - (float) $order->discount_amount - (float) $order->deposit_amount);
            $order->remaining_amount = $newRemaining;

            // Only save if there's a difference
            if (
                abs($oldTotal - $productsTotal) > 0.01 || 
                abs($oldRemaining - $newRemaining) > 0.01 ||
                abs((float) $order->getOriginal('shipping_cost') - $shippingCost) > 0.01
            ) {
                $order->saveQuietly();
                $fixedCount++;
                $this->line("Fixed Order #{$order->order_number} | Old Total: {$oldTotal}, New Total: {$productsTotal} | Old Rem: {$oldRemaining}, New Rem: {$newRemaining}");
            }
        }

        $this->info("Done! Fixed amounts for {$fixedCount} orders.");
    }
}
