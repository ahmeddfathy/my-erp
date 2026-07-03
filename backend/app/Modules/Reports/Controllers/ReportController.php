<?php

namespace App\Modules\Reports\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\Campaign;
use App\Modules\Accounting\Services\ProfitabilityService;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\Shipping\Models\ShippingDelegate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(protected ProfitabilityService $profitService) {}

    // ── PRD §19.1 — تقارير تشغيلية ──────────────────────────────────────────

    /** GET /reports/operational */
    public function operational(Request $request)
    {
        $dateFrom = $request->date_from;
        $dateTo   = $request->date_to;

        $query = Order::query();
        if ($dateFrom) $query->whereDate('orders.created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('orders.created_at', '<=', $dateTo);

        // عدد الأوردرات حسب الحالة
        $byStatus = (clone $query)
            ->selectRaw('current_status, COUNT(*) as count')
            ->groupBy('current_status')
            ->orderByDesc('count')
            ->get();

        // عدد الأوردرات حسب المتجر
        $byStore = (clone $query)
            ->join('stores', 'stores.id', '=', 'orders.store_id')
            ->selectRaw('stores.name as store_name, stores.id as store_id, COUNT(*) as count')
            ->groupBy('stores.id', 'stores.name')
            ->orderByDesc('count')
            ->get();

        // عدد الأوردرات حسب المحافظة
        $byGovernorate = (clone $query)
            ->selectRaw('governorate, COUNT(*) as count')
            ->groupBy('governorate')
            ->orderByDesc('count')
            ->get();

        // الأوردرات التي تحتاج متابعة
        $needFollowUp = Order::whereIn('current_status', ['postponed_by_customer'])
            ->whereNotNull('auto_return_at')
            ->count();

        return response()->json([
            'by_status'       => $byStatus,
            'by_store'        => $byStore,
            'by_governorate'  => $byGovernorate,
            'need_follow_up'  => $needFollowUp,
            'total_orders'    => (clone $query)->count(),
        ]);
    }

    // ── PRD §19.2 — تقارير Team Confirmation ────────────────────────────────

    /** GET /reports/team-performance */
    public function teamPerformance(Request $request)
    {
        $dateFrom = $request->date_from;
        $dateTo   = $request->date_to;

        $query = DB::table('order_status_logs')
            ->join('users', 'users.id', '=', 'order_status_logs.changed_by')
            ->where('order_status_logs.to_status', 'confirmed');

        if ($dateFrom) $query->whereDate('order_status_logs.created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('order_status_logs.created_at', '<=', $dateTo);

        // عدد الأوردرات التي أكدها كل عضو
        $confirmedByUser = (clone $query)
            ->selectRaw('users.id as user_id, users.name, COUNT(*) as confirmed_count')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('confirmed_count')
            ->get();

        // الأوردرات غير المكتملة أو الملغاة حسب العضو
        $cancelledByUser = DB::table('order_status_logs')
            ->join('users', 'users.id', '=', 'order_status_logs.changed_by')
            ->whereIn('order_status_logs.to_status', ['cancelled_before_shipping', 'duplicate'])
            ->when($dateFrom, fn($q) => $q->whereDate('order_status_logs.created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('order_status_logs.created_at', '<=', $dateTo))
            ->selectRaw('users.id as user_id, users.name, COUNT(*) as cancelled_count')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('cancelled_count')
            ->get();

        // معدل الأداء: نسبة المؤكدة من إجمالي الأوردرات المسندة لكل عضو — PRD §22.2
        $assignedByUser = DB::table('order_status_logs')
            ->join('users', 'users.id', '=', 'order_status_logs.changed_by')
            ->whereIn('order_status_logs.to_status', ['confirmed', 'cancelled_before_shipping', 'duplicate', 'postponed_by_customer'])
            ->when($dateFrom, fn($q) => $q->whereDate('order_status_logs.created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('order_status_logs.created_at', '<=', $dateTo))
            ->selectRaw('users.id as user_id, COUNT(*) as total_handled')
            ->groupBy('users.id')
            ->pluck('total_handled', 'user_id');

        $performanceByUser = $confirmedByUser->map(function ($row) use ($assignedByUser) {
            $total = $assignedByUser[$row->user_id] ?? $row->confirmed_count;
            $row->performance_rate = $total > 0 ? round(($row->confirmed_count / $total) * 100, 1) : 0;
            return $row;
        });

        return response()->json([
            'confirmed_by_user'  => $performanceByUser,
            'cancelled_by_user'  => $cancelledByUser,
        ]);
    }

    // ── PRD §19.3 — تقارير المخزون ──────────────────────────────────────────

    /** GET /reports/inventory */
    public function inventory(Request $request)
    {
        // المنتجات الأكثر مبيعًا
        $topSelling = DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.current_status', ['confirmed', 'delivered', 'ready_for_shipping', 'shipped'])
            ->selectRaw('products.id as product_id, products.name, product_variants.sku, SUM(order_items.qty) as total_sold')
            ->groupBy('products.id', 'products.name', 'product_variants.sku')
            ->orderByDesc('total_sold')
            ->limit(20)
            ->get();

        // المنتجات الأقل حركة
        $leastMoving = DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.current_status', ['confirmed', 'delivered'])
            ->selectRaw('products.id as product_id, products.name, product_variants.sku, SUM(order_items.qty) as total_sold')
            ->groupBy('products.id', 'products.name', 'product_variants.sku')
            ->orderBy('total_sold')
            ->limit(20)
            ->get();

        // PHASE 3 FIX: Use DB query with threshold filter instead of loading all stocks into memory
        $lowStock = Stock::with(['variant.product:id,name', 'variant.color:id,name', 'variant.size:id,name'])
            ->whereRaw('qty <= COALESCE(low_stock_threshold, 5)')
            ->orderBy('qty')
            ->limit(20)
            ->get()
            ->map(fn($s) => [
                'product'   => $s->variant->product->name ?? 'N/A',
                'sku'       => $s->variant->sku,
                'color'     => $s->variant->color->name ?? null,
                'size'      => $s->variant->size->name ?? null,
                'qty'       => $s->qty,
                'threshold' => $s->low_stock_threshold ?? 5,
            ]);

        // PHASE 3 FIX: Use DB query instead of loading all zero-stock into memory
        $needPurchase = Stock::with(['variant.product:id,name'])
            ->where('qty', 0)
            ->limit(50)
            ->get()
            ->map(fn($s) => [
                'product' => $s->variant->product->name ?? 'N/A',
                'sku'     => $s->variant->sku,
            ]);

        return response()->json([
            'top_selling'    => $topSelling,
            'least_moving'   => $leastMoving,
            'low_stock'      => $lowStock,
            'need_purchase'  => $needPurchase,
        ]);
    }

    // ── PRD §19.4 — تقارير المرتجعات ────────────────────────────────────────

    /** GET /reports/returns */
    public function returns(Request $request)
    {
        $dateFrom = $request->date_from;
        $dateTo   = $request->date_to;

        $query = OrderReturn::query();
        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);

        $totalReturns = (clone $query)->count();

        // Total delivered orders for rate calculation
        $deliveredQuery = Order::whereIn('current_status', ['delivered', 'returned', 'exchanged']);
        if ($dateFrom) $deliveredQuery->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $deliveredQuery->whereDate('created_at', '<=', $dateTo);
        $totalDelivered = $deliveredQuery->count();

        // نسبة المرتجعات
        $returnRate = $totalDelivered > 0 ? round(($totalReturns / $totalDelivered) * 100, 1) : 0;

        // أسباب المرتجعات
        $byReason = (clone $query)
            ->selectRaw('reason_category, COUNT(*) as count')
            ->groupBy('reason_category')
            ->orderByDesc('count')
            ->get();

        // المنتجات الأعلى في المرتجعات
        $topReturnedProducts = DB::table('return_items')
            ->join('product_variants', 'product_variants.id', '=', 'return_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->selectRaw('products.id as product_id, products.name, product_variants.sku, SUM(return_items.quantity) as total_returned')
            ->groupBy('products.id', 'products.name', 'product_variants.sku')
            ->orderByDesc('total_returned')
            ->limit(20)
            ->get();

        // تحليل الاستبدالات
        $exchangeCount = DB::table('exchanges')
            ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->count();

        return response()->json([
            'total_returns'        => $totalReturns,
            'return_rate'          => $returnRate,
            'by_reason'            => $byReason,
            'top_returned_products'=> $topReturnedProducts,
            'total_exchanges'      => $exchangeCount,
        ]);
    }

    // ── PRD §19.5 — تقارير مالية ────────────────────────────────────────────

    /** GET /reports/financial */
    public function financial(Request $request)
    {
        $dateFrom = $request->date_from;
        $dateTo   = $request->date_to;

        $revenueQuery = Revenue::query();
        $expenseQuery = Expense::query();

        if ($dateFrom) {
            $revenueQuery->whereDate('collected_at', '>=', $dateFrom);
            $expenseQuery->whereDate('expense_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $revenueQuery->whereDate('collected_at', '<=', $dateTo);
            $expenseQuery->whereDate('expense_date', '<=', $dateTo);
        }

        $totalRevenue  = (clone $revenueQuery)->sum('amount');
        $totalExpenses = (clone $expenseQuery)->sum('amount');

        $totalShippingCost = 0;

        // المتبقي على العملاء
        $remainingOnCustomers = Order::whereIn('current_status', ['delivered', 'shipped', 'out_for_delivery'])
            ->sum('remaining_amount');

        // المدفوع لشركات الشحن
        $paidToShippingCompanies = 0;

        // المدفوع لمندوبي الشحن
        $paidToDelegates = 0.00;

        return response()->json([
            'total_revenue'        => round($totalRevenue, 2),
            'total_expenses'       => round($totalExpenses, 2),
            'net_profit'           => round($totalRevenue - $totalExpenses, 2),
            'total_shipping_cost'  => round($totalShippingCost, 2),
            'remaining_on_customers' => round($remainingOnCustomers, 2),
            'paid_to_companies'    => round($paidToShippingCompanies, 2),
            'paid_to_delegates'    => round($paidToDelegates, 2),
            'expenses_by_category' => (clone $expenseQuery)
                ->selectRaw('category, SUM(amount) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
        ]);
    }

    // ── PRD §19.6 — تقارير ربحية المنتج ─────────────────────────────────────

    /**
     * GET /reports/product-profitability
     *
     * PHASE 3 FIX: Eliminated N+1 — was running 2 extra queries per product (shipping + ad cost).
     * Now uses a single aggregated JOIN query for all products at once.
     */
    public function productProfitability(Request $request)
    {
        $dateFrom = $request->date_from;
        $dateTo   = $request->date_to;

        // Step 1: Base revenue + cost per product (single query)
        $baseRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereIn('orders.current_status', ['confirmed', 'delivered', 'ready_for_shipping', 'shipped'])
            ->when($dateFrom, fn($q) => $q->whereDate('orders.created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('orders.created_at', '<=', $dateTo))
            ->where('products.is_active', true)
            ->selectRaw('
                products.id as product_id,
                products.name,
                SUM(order_items.qty) as total_sold,
                SUM(order_items.qty * order_items.unit_price) as total_revenue,
                SUM(order_items.qty * COALESCE(product_variants.cost_price, 0)) as total_cost
            ')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_revenue')
            ->limit(30)
            ->get();

        if ($baseRows->isEmpty()) {
            return response()->json([]);
        }

        $productIds = $baseRows->pluck('product_id')->toArray();

        // Step 2: Ad costs per product (single query for all products)
        $adByProduct = DB::table('campaigns')
            ->whereIn('product_id', $productIds)
            ->when($dateFrom, fn($q) => $q->whereDate('start_date', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('end_date', '<=', $dateTo))
            ->selectRaw('product_id, SUM(budget) as ad_cost')
            ->groupBy('product_id')
            ->pluck('ad_cost', 'product_id');

        // Step 3: Combine results in memory
        $result = $baseRows->map(function ($row) use ($adByProduct) {
            $shipping  = 0.0;
            $adCost    = (float) ($adByProduct[$row->product_id] ?? 0);
            $revenue   = (float) $row->total_revenue;
            $cost      = (float) $row->total_cost;
            $netProfit = $revenue - $cost - $shipping - $adCost;

            return [
                'product_id'    => $row->product_id,
                'name'          => $row->name,
                'total_sold'    => (int) $row->total_sold,
                'total_revenue' => round($revenue, 2),
                'revenue'       => round($revenue, 2), // backward compatibility
                'total_cost'    => round($cost, 2),
                'cost'          => round($cost, 2), // backward compatibility
                'shipping_cost' => round($shipping, 2),
                'ad_cost'       => round($adCost, 2),
                'net_profit'    => round($netProfit, 2),
                'margin'        => $revenue > 0 ? round(($netProfit / $revenue) * 100, 1) : 0,
            ];
        });

        return response()->json($result);
    }

    public function delegates(Request $request)
    {
        return response()->json([]);
    }

    // ── PRD §19.8 — تقارير الأوردرات المحجوزة والمؤجلة ──────────────────────

    /** GET /reports/pending-orders */
    public function pendingOrders(Request $request)
    {
        // محجوز مؤكد
        $reservedConfirmed = Order::where('current_status', 'reserved_confirmed')
            ->with('store', 'owner')
            ->latest()
            ->get();

        // الأوردرات التي تأخر تجهيزها
        $latePreparation = Order::whereIn('current_status', ['confirmed'])
            ->whereNotNull('preparation_deadline')
            ->where('preparation_deadline', '<', now())
            ->with('store', 'owner')
            ->latest()
            ->get();

        // المسلمة التي لم يعتمدها المحاسب
        $awaitingCollection = Order::where('current_status', 'delivered')
            ->whereDoesntHave('collection')
            ->with('store', 'owner')
            ->latest()
            ->get();

        return response()->json([
            'reserved_confirmed'    => $reservedConfirmed,
            'reserved_count'        => $reservedConfirmed->count(),
            'late_preparation'      => $latePreparation,
            'late_count'            => $latePreparation->count(),
            'awaiting_collection'   => $awaitingCollection,
            'awaiting_count'        => $awaitingCollection->count(),
        ]);
    }
}
