<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\Campaign;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Profitability calculation service.
 * PRD §17.5 — الربحية على مستوى الأوردر / المنتج / المتجر / الفترة
 */
class ProfitabilityService
{
    /**
     * Calculate profitability for a single order.
     */
    public function forOrder(int $orderId): array
    {
        $order = Order::with(['items.variant', 'store'])->findOrFail($orderId);

        $revenue = $order->total_amount - $order->discount_amount;

        // Product cost = sum(qty * cost_price)
        $productCost = $order->items->sum(fn($i) => $i->qty * ($i->variant->cost_price ?? 0));

        $shippingCost = 0;

        $netProfit = $revenue - $productCost - $shippingCost;
        $margin    = $revenue > 0 ? round(($netProfit / $revenue) * 100, 1) : 0;
        // Clamp margin to [-100, 100] per Req 20.4 / Property 13
        $margin = max(-100, min(100, $margin));

        return [
            'order_id'      => $orderId,
            'order_number'  => $order->order_number,
            'revenue'       => round($revenue, 2),
            'product_cost'  => round($productCost, 2),
            'shipping_cost' => round($shippingCost, 2),
            'ad_spend'      => 0,
            'return_rate'   => 0,
            'net_profit'    => round($netProfit, 2),
            'margin'        => $margin,
        ];
    }

    /**
     * Calculate profitability for a product.
     * PRD §19.6
     */
    public function forProduct(int $productId, ?string $from = null, ?string $to = null): array
    {
        $query = DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('product_variants.product_id', $productId)
            ->where('orders.current_status', 'delivered');

        if ($from) $query->whereDate('orders.created_at', '>=', $from);
        if ($to)   $query->whereDate('orders.created_at', '<=', $to);

        $totalRevenue    = (clone $query)->sum(DB::raw('order_items.qty * order_items.unit_price'));
        $totalCost       = (clone $query)->sum(DB::raw('order_items.qty * COALESCE(product_variants.cost_price, 0)'));
        $totalOrders     = (clone $query)->distinct('orders.id')->count('orders.id');

        // Ad spend for this product
        $campaignQuery = Campaign::where('product_id', $productId);
        if ($from) $campaignQuery->whereDate('start_date', '>=', $from);
        if ($to)   $campaignQuery->whereDate('end_date', '<=', $to);
        $adSpend = $campaignQuery->sum('budget');

        $shippingCost = 0;

        // Return rate
        $totalReturned = DB::table('return_items')
            ->join('product_variants', 'product_variants.id', '=', 'return_items.variant_id')
            ->where('product_variants.product_id', $productId)
            ->sum('return_items.quantity');

        $totalSold = (clone $query)->sum('order_items.qty');
        $returnRate = $totalSold > 0 ? round(($totalReturned / $totalSold) * 100, 1) : 0;

        $netProfit = $totalRevenue - $totalCost - $shippingCost - $adSpend;
        $margin    = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;
        // Clamp margin to [-100, 100] per Req 20.4 / Property 13
        $margin = max(-100, min(100, $margin));
        // Clamp return_rate to [0, 100] per Req 20.2 / Property 14
        $returnRate = max(0, min(100, $returnRate));

        return [
            'product_id'    => $productId,
            'total_orders'  => $totalOrders,
            'revenue'       => round($totalRevenue, 2),
            'product_cost'  => round($totalCost, 2),
            'shipping_cost' => round($shippingCost, 2),
            'ad_spend'      => round($adSpend, 2),
            'return_rate'   => $returnRate,
            'net_profit'    => round($netProfit, 2),
            'margin'        => $margin,
        ];
    }

    /**
     * Calculate profitability for a store.
     */
    public function forStore(int $storeId, ?string $from = null, ?string $to = null): array
    {
        $orderQuery = Order::where('store_id', $storeId)
            ->where('current_status', 'delivered');

        if ($from) $orderQuery->whereDate('created_at', '>=', $from);
        if ($to)   $orderQuery->whereDate('created_at', '<=', $to);

        $orderIds    = (clone $orderQuery)->pluck('id');
        $totalOrders = $orderIds->count();

        $totalRevenue = (clone $orderQuery)->sum(DB::raw('total_amount - discount_amount'));

        $totalCost = DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->whereIn('order_items.order_id', $orderIds)
            ->sum(DB::raw('order_items.qty * COALESCE(product_variants.cost_price, 0)'));

        $shippingCost = 0;

        $adSpend = Campaign::where('store_id', $storeId)
            ->when($from, fn($q) => $q->whereDate('start_date', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('end_date', '<=', $to))
            ->sum('budget');

        $expenses = Expense::where('store_id', $storeId)
            ->when($from, fn($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('expense_date', '<=', $to))
            ->where('category', '!=', 'marketing')
            ->sum('amount');

        $netProfit = $totalRevenue - $totalCost - $shippingCost - $adSpend - $expenses;
        $margin    = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;
        // Clamp margin to [-100, 100] per Req 20.4 / Property 13
        $margin = max(-100, min(100, $margin));

        return [
            'store_id'       => $storeId,
            'total_orders'   => $totalOrders,
            'revenue'        => round($totalRevenue, 2),
            'product_cost'   => round($totalCost, 2),
            'shipping_cost'  => round($shippingCost, 2),
            'ad_spend'       => round($adSpend, 2),
            'other_expenses' => round($expenses, 2),
            'net_profit'     => round($netProfit, 2),
            'margin'         => $margin,
        ];
    }
}
