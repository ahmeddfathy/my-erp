<?php

namespace App\Modules\Foundation\Dashboard\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Collection;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\ReturnsExchanges\Models\OrderExchange;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\CRM\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard/stats
     * Returns role-specific dashboard data in a single optimized call
     */
    public function stats(Request $request)
    {
        $user = $request->user();
        $user->loadMissing('roles');
        $role = User::computeDashboardRoleName($user) ?? '';
        $permissions = $user->getAllPermissions()->pluck('name');
        $canReports = $permissions->contains('reports.view');
        $canOrdersCreate = $permissions->contains('orders.create');
        $canOrdersConfirm = $permissions->contains('orders.confirm');
        $canShippingManage = $permissions->contains('shipping.manage');
        $canShippingWaybills = $permissions->contains('shipping.waybills');
        $canWarehouseReports = $permissions->contains('warehouse.reports');
        $canAccountingView = $permissions->contains('accounting.view');

        // ── Date Range Resolution ──
        $preset = $request->input('preset'); // today | week | month | quarter | year | custom
        $from   = $request->input('from');
        $to     = $request->input('to');

        [$from, $to] = $this->resolveDateRange($preset, $from, $to);

        $data = [
            'role'    => $role,
            'today'   => now()->toDateString(),
            'filter'  => ['from' => $from, 'to' => $to, 'preset' => $preset ?? 'custom'],
            'sections' => [],
        ];

        // ── Shared: Today's date info ──
        $data['date_info'] = [
            'today'      => now()->format('Y-m-d'),
            'day_name'   => now()->locale('ar')->dayName,
            'month_name' => now()->locale('ar')->monthName,
        ];

        // ── ADMIN: Full overview ──
        if ($canReports) {
            $data['sections']['overview'] = $this->getOverviewStats($from, $to);
            $data['sections']['orders_chart'] = $this->getOrdersByStatus($from, $to);
            $data['sections']['orders_trend'] = $this->getOrdersTrend($from, $to);
            $data['sections']['top_products'] = $this->getTopProducts($from, $to);
            $data['sections']['low_stock_alerts'] = $this->getLowStockAlerts();
            $data['sections']['pending_orders'] = $this->getPendingOrders();
            $data['sections']['revenue_expense_chart'] = $this->getRevenueExpenseChart($from, $to);
            $data['sections']['team_performance'] = $this->getTeamPerformance($from, $to);
            $data['sections']['returns_by_reason'] = $this->getReturnsByReason($from, $to);
            $data['sections']['orders_by_governorate'] = $this->getOrdersByGovernorate($from, $to);
        }

        // ── MODERATION: New orders ──
        if ($canOrdersCreate) {
            $data['sections']['new_orders_today'] = $this->getNewOrdersToday();
            $data['sections']['my_created_orders'] = $this->getMyCreatedOrders($user->id);
            if ($canReports) {
                $data['sections']['orders_chart'] = $this->getOrdersByStatus($from, $to);
                $data['sections']['orders_trend'] = $this->getOrdersTrend($from, $to);
            }
        }

        // ── CONFIRMATION: Orders to confirm ──
        if ($canOrdersConfirm) {
            $data['sections']['orders_to_confirm'] = $this->getOrdersToConfirm();
            $data['sections']['my_confirmed_today'] = $this->getMyConfirmedToday($user->id);
            if ($canReports) {
                $data['sections']['orders_chart'] = $this->getOrdersByStatus($from, $to);
                $data['sections']['team_performance'] = $this->getTeamPerformance($from, $to);
            }
        }

        // ── SHIPPING TEAM: Shipments ──
        if ($canShippingManage) {
            $data['sections']['ready_for_shipping'] = $this->getReadyForShipping();
            $data['sections']['shipments_today'] = $this->getShipmentsToday();
            $data['sections']['shipments_by_status'] = $this->getShipmentsByStatus();
            $data['sections']['shipping_companies'] = $this->getShippingCompaniesStats();
        }

        // ── SHIPPING OFFICER: Waybills ──
        if ($canShippingWaybills) {
            $data['sections']['shipments_today'] = $this->getShipmentsToday();
            $data['sections']['shipments_by_status'] = $this->getShipmentsByStatus();
            $data['sections']['pending_waybills'] = $this->getPendingWaybills();
        }

        // ── WAREHOUSE MANAGER: Inventory ──
        if ($canWarehouseReports) {
            $data['sections']['inventory_overview'] = $this->getInventoryOverview();
            $data['sections']['low_stock_alerts'] = $this->getLowStockAlerts();
            $data['sections']['stock_items_stats'] = $this->getStockItemsStats();
            $data['sections']['warehouse_tasks'] = $this->getWarehouseTasksStats();
            $data['sections']['top_products'] = $this->getTopProducts($from, $to);
            $data['sections']['orders_to_prepare'] = $this->getOrdersToPrepare();
            $data['sections']['my_tasks'] = $this->getMyTasks($user->id);
            $data['sections']['pending_tasks'] = $this->getPendingTasks();
            $data['sections']['completed_today'] = $this->getCompletedToday($user->id);
        }

        // ── ACCOUNTANT: Finance ──
        if ($canAccountingView) {
            $data['sections']['financial_summary'] = $this->getFinancialSummary($from, $to);
            $data['sections']['revenue_expense_chart'] = $this->getRevenueExpenseChart($from, $to);
            $data['sections']['collections_pending'] = $this->getCollectionsPending();
            $data['sections']['expenses_by_category'] = $this->getExpensesByCategory($from, $to);
            $data['sections']['revenues_by_type'] = $this->getRevenuesByType($from, $to);
            $data['sections']['campaigns_stats'] = $this->getCampaignsStats($from, $to);
        }

        return response()->json($data);
    }

    // ──────────────────────────────────────────────────────────────────────
    // DATE RANGE HELPER
    // ──────────────────────────────────────────────────────────────────────

    private function resolveDateRange(?string $preset, ?string $from, ?string $to): array
    {
        $today = now()->toDateString();
        return match($preset) {
            'today'   => [$today, $today],
            'week'    => [now()->startOfWeek()->toDateString(), $today],
            'month'   => [now()->startOfMonth()->toDateString(), $today],
            'quarter' => [now()->startOfQuarter()->toDateString(), $today],
            'year'    => [now()->startOfYear()->toDateString(), $today],
            default   => [
                $from ?? now()->startOfMonth()->toDateString(),
                $to   ?? $today,
            ],
        };
    }

    // ──────────────────────────────────────────────────────────────────────
    // SHARED HELPERS
    // ──────────────────────────────────────────────────────────────────────

    private function getOverviewStats(string $from, string $to)
    {
        return [
            'total_orders'        => Order::whereBetween('created_at', [$from, $to.' 23:59:59'])->count(),
            'orders_today'        => Order::whereDate('created_at', now()->toDateString())->count(),
            'total_products'      => DB::table('products')->count(),
            'total_customers'     => Customer::count(),
            'total_shipments'     => Shipment::whereBetween('created_at', [$from, $to.' 23:59:59'])->count(),
            'total_returns'       => OrderReturn::whereBetween('created_at', [$from, $to.' 23:59:59'])->count(),
            'returns_today'       => OrderReturn::whereDate('created_at', now()->toDateString())->count(),
            'exchanges_today'     => OrderExchange::whereDate('created_at', now()->toDateString())->count(),
            'cancelled_before_shipping' => Order::whereDate('created_at', now()->toDateString())
                ->where('current_status', 'cancelled_before_shipping')
                ->count(),
            'low_stock_count'     => Stock::whereRaw('available_quantity <= 5')->count(),
            'pending_collections' => Order::where('current_status', 'delivered')->whereDoesntHave('collection')->count(),
            'total_revenue'       => round(Revenue::whereBetween('collected_at', [$from, $to.' 23:59:59'])->sum('amount'), 2),
            'total_expenses'      => round(Expense::whereBetween('expense_date', [$from, $to])->sum('amount'), 2),
        ];
    }

    private function getOrdersByStatus(string $from, string $to)
    {
        return Order::whereBetween('created_at', [$from, $to.' 23:59:59'])
            ->selectRaw('current_status, COUNT(*) as count')
            ->groupBy('current_status')
            ->orderByDesc('count')
            ->get()
            ->map(fn($r) => ['status' => $r->current_status, 'count' => (int) $r->count]);
    }

    private function getOrdersTrend(string $from, string $to)
    {
        $start = \Carbon\Carbon::parse($from);
        $end   = \Carbon\Carbon::parse($to);
        $diffDays = $start->diffInDays($end);

        // Group by day if <= 90 days, else by month
        $groupBy = $diffDays <= 90 ? 'day' : 'month';
        $trend   = [];

        if ($groupBy === 'day') {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $date    = $cursor->toDateString();
                $trend[] = [
                    'date'      => $date,
                    'day_label' => $cursor->locale('ar')->dayName,
                    'total'     => Order::whereDate('created_at', $date)->count(),
                    'confirmed' => Order::whereDate('created_at', $date)->where('current_status', 'confirmed')->count(),
                    'delivered' => Order::whereDate('created_at', $date)->where('current_status', 'delivered')->count(),
                ];
                $cursor->addDay();
            }
        } else {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $s = $cursor->copy()->startOfMonth()->toDateString();
                $e = $cursor->copy()->endOfMonth()->toDateString();
                $trend[] = [
                    'date'      => $s,
                    'day_label' => $cursor->locale('ar')->monthName.' '.$cursor->year,
                    'total'     => Order::whereBetween('created_at', [$s, $e.' 23:59:59'])->count(),
                    'confirmed' => Order::whereBetween('created_at', [$s, $e.' 23:59:59'])->where('current_status', 'confirmed')->count(),
                    'delivered' => Order::whereBetween('created_at', [$s, $e.' 23:59:59'])->where('current_status', 'delivered')->count(),
                ];
                $cursor->addMonth();
            }
        }
        return $trend;
    }

    private function getTopProducts(string $from, string $to)
    {
        return DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.current_status', ['confirmed', 'delivered', 'ready_for_shipping', 'shipped'])
            ->whereBetween('orders.created_at', [$from, $to.' 23:59:59'])
            ->selectRaw('products.id, products.name, SUM(order_items.qty) as total_sold, SUM(order_items.qty * order_items.unit_price) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();
    }

    private function getLowStockAlerts()
    {
        return Stock::with(['variant.product', 'variant.color', 'variant.size'])
            ->whereRaw('available_quantity <= COALESCE(low_stock_threshold, 5)')
            ->orderBy('available_quantity')
            ->limit(10)
            ->get()
            ->map(function($s) {
                $variant = $s->variant;
                return [
                    'product' => ($variant && $variant->product) ? $variant->product->name : 'N/A',
                    'sku' => $variant ? $variant->sku : 'N/A',
                    'color' => ($variant && $variant->color) ? $variant->color->name : null,
                    'size' => ($variant && $variant->size) ? $variant->size->name : null,
                    'qty' => $s->available_quantity,
                    'threshold' => $s->low_stock_threshold ?? 5,
                ];
            });
    }

    private function getPendingOrders()
    {
        return [
            'reserved_confirmed' => Order::where('current_status', 'reserved_confirmed')->count(),
            'late_preparation' => Order::where('current_status', 'confirmed')
                ->whereNotNull('preparation_deadline')
                ->where('preparation_deadline', '<', now())
                ->count(),
            'awaiting_collection' => Order::where('current_status', 'delivered')
                ->whereDoesntHave('collection')
                ->count(),
        ];
    }

    private function getRevenueExpenseChart(string $from, string $to)
    {
        $start  = \Carbon\Carbon::parse($from);
        $end    = \Carbon\Carbon::parse($to);
        $months = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            $s = $cursor->copy()->startOfMonth()->toDateString();
            $e = $cursor->copy()->endOfMonth()->toDateString();
            $revenue  = Revenue::whereBetween('collected_at', [$s, $e.' 23:59:59'])->sum('amount');
            $expenses = Expense::whereBetween('expense_date', [$s, $e])->sum('amount');
            $months[] = [
                'month'    => $cursor->locale('ar')->monthName,
                'revenue'  => round((float)$revenue, 2),
                'expenses' => round((float)$expenses, 2),
                'profit'   => round((float)($revenue - $expenses), 2),
            ];
            $cursor->addMonth();
        }
        return $months;
    }

    private function getTeamPerformance(string $from, string $to)
    {
        return DB::table('order_status_logs')
            ->join('users', 'users.id', '=', 'order_status_logs.changed_by')
            ->where('order_status_logs.to_status', 'confirmed')
            ->whereBetween('order_status_logs.created_at', [$from, $to.' 23:59:59'])
            ->selectRaw('users.id, users.name, COUNT(*) as confirmed_count')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('confirmed_count')
            ->limit(10)
            ->get();
    }


    private function getReturnsByReason(string $from, string $to)
    {
        return OrderReturn::whereBetween('created_at', [$from, $to.' 23:59:59'])
            ->selectRaw('reason_category, COUNT(*) as count')
            ->groupBy('reason_category')
            ->orderByDesc('count')
            ->get();
    }

    private function getOrdersByGovernorate(string $from, string $to)
    {
        return Order::whereBetween('created_at', [$from, $to.' 23:59:59'])
            ->selectRaw('governorate, COUNT(*) as count')
            ->whereNotNull('governorate')
            ->groupBy('governorate')
            ->orderByDesc('count')
            ->limit(10)
            ->get();
    }

    // ──────────────────────────────────────────────────────────────────────
    // MODERATION
    // ──────────────────────────────────────────────────────────────────────

    private function getNewOrdersToday()
    {
        $today = now()->toDateString();
        return [
            'count' => Order::whereDate('created_at', $today)->count(),
            'new_count' => Order::whereDate('created_at', $today)->where('current_status', 'new')->count(),
        ];
    }

    private function getMyCreatedOrders($userId)
    {
        return Order::where('created_by', $userId)
            ->latest()
            ->limit(10)
            ->get(['id', 'order_number', 'customer_name', 'current_status', 'total_amount', 'remaining_amount', 'created_at']);
    }

    // ──────────────────────────────────────────────────────────────────────
    // CONFIRMATION
    // ──────────────────────────────────────────────────────────────────────

    private function getOrdersToConfirm()
    {
        return [
            'count' => Order::where('current_status', 'new')->count(),
            'recent' => Order::where('current_status', 'new')
                ->latest()
                ->limit(10)
                ->get(['id', 'order_number', 'customer_name', 'customer_phone', 'total_amount', 'remaining_amount', 'created_at']),
        ];
    }

    private function getMyConfirmedToday($userId)
    {
        $today = now()->toDateString();
        return DB::table('order_status_logs')
            ->where('changed_by', $userId)
            ->where('to_status', 'confirmed')
            ->whereDate('created_at', $today)
            ->count();
    }

    // ──────────────────────────────────────────────────────────────────────
    // SHIPPING
    // ──────────────────────────────────────────────────────────────────────

    private function getReadyForShipping()
    {
        return [
            'count' => Order::where('current_status', 'ready_for_shipping')->count(),
            'recent' => Order::where('current_status', 'ready_for_shipping')
                ->latest()
                ->limit(10)
                ->get(['id', 'order_number', 'customer_name', 'governorate', 'total_amount', 'remaining_amount', 'created_at']),
        ];
    }

    private function getShipmentsToday()
    {
        $today = now()->toDateString();
        return [
            'total' => Shipment::whereDate('created_at', $today)->count(),
            'delivered' => Shipment::whereDate('created_at', $today)->where('status', 'delivered')->count(),
            'out_for_delivery' => Shipment::whereDate('created_at', $today)->where('status', 'out_for_delivery')->count(),
            'returned' => Shipment::whereDate('created_at', $today)->where('status', 'returned')->count(),
        ];
    }

    private function getShipmentsByStatus()
    {
        return Shipment::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->orderByDesc('count')
            ->get()
            ->map(fn($r) => ['status' => $r->status, 'count' => (int) $r->count]);
    }

    private function getPendingWaybills()
    {
        return Shipment::whereNull('waybill_number')
            ->whereIn('status', ['pending', 'created'])
            ->latest()
            ->limit(10)
            ->get(['id', 'order_id', 'status', 'created_at']);
    }

    private function getShippingCompaniesStats()
    {
        return DB::table('shipping_companies')
            ->leftJoin('shipments', 'shipping_companies.id', '=', 'shipments.shipping_company_id')
            ->selectRaw('shipping_companies.name, COUNT(shipments.id) as total_shipments, 0 as total_cost')
            ->groupBy('shipping_companies.id', 'shipping_companies.name')
            ->orderByDesc('total_shipments')
            ->get();
    }

    // ──────────────────────────────────────────────────────────────────────
    // WAREHOUSE
    // ──────────────────────────────────────────────────────────────────────

    private function getInventoryOverview()
    {
        return [
            'total_products' => DB::table('products')->count(),
            'total_variants' => DB::table('product_variants')->count(),
            'total_stock_items' => Stock::count(),
            'total_value' => round(Stock::sum(DB::raw('(available_quantity + reserved_quantity) * COALESCE((SELECT cost_price FROM product_variants WHERE product_variants.id = stocks.variant_id), 0)')), 2),
        ];
    }

    private function getStockItemsStats()
    {
        return [
            'in_stock' => Stock::where('available_quantity', '>', 0)->count(),
            'out_of_stock' => Stock::where('available_quantity', 0)->count(),
            'reserved' => Stock::where('reserved_quantity', '>', 0)->count(),
            'low_stock' => Stock::whereRaw('available_quantity <= COALESCE(low_stock_threshold, 5)')->count(),
        ];
    }

    private function getWarehouseTasksStats()
    {
        return DB::table('warehouse_tasks')
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->map(fn($r) => ['status' => $r->status, 'count' => (int) $r->count]);
    }

    private function getOrdersToPrepare()
    {
        return Order::whereIn('current_status', ['confirmed', 'reserved_confirmed'])
            ->latest()
            ->limit(10)
            ->get(['id', 'order_number', 'customer_name', 'current_status', 'created_at']);
    }

    private function getMyTasks($userId)
    {
        return DB::table('warehouse_tasks')
            ->where('assigned_to', $userId)
            ->where('status', 'pending')
            ->count();
    }

    private function getPendingTasks()
    {
        return DB::table('warehouse_tasks')
            ->where('status', 'pending')
            ->count();
    }

    private function getCompletedToday($userId)
    {
        $today = now()->toDateString();
        return DB::table('warehouse_tasks')
            ->where('assigned_to', $userId)
            ->where('status', 'completed')
            ->whereDate('completed_at', $today)
            ->count();
    }

    // ──────────────────────────────────────────────────────────────────────
    // ACCOUNTING
    // ──────────────────────────────────────────────────────────────────────

    private function getFinancialSummary(string $from, string $to)
    {
        $today     = now()->toDateString();
        $range     = [$from, $to.' 23:59:59'];
        $dateRange = [$from, $to];

        return [
            'total_revenue'        => round(Revenue::whereBetween('collected_at', $range)->sum('amount'), 2),
            'revenue_today'        => round(Revenue::whereDate('collected_at', $today)->sum('amount'), 2),
            'revenue_this_month'   => round(Revenue::whereDate('collected_at', '>=', now()->startOfMonth()->toDateString())->sum('amount'), 2),
            'total_expenses'       => round(Expense::whereBetween('expense_date', $dateRange)->sum('amount'), 2),
            'expenses_today'       => round(Expense::whereDate('expense_date', $today)->sum('amount'), 2),
            'expenses_this_month'  => round(Expense::whereDate('expense_date', '>=', now()->startOfMonth()->toDateString())->sum('amount'), 2),
            'net_profit'           => round(Revenue::whereBetween('collected_at', $range)->sum('amount') - Expense::whereBetween('expense_date', $dateRange)->sum('amount'), 2),
            'pending_collections'  => Order::where('current_status', 'delivered')->whereDoesntHave('collection')->sum('remaining_amount'),
            'total_shipping_cost'  => 0,
        ];
    }

    private function getCollectionsPending()
    {
        return Order::where('current_status', 'delivered')
            ->whereDoesntHave('collection')
            ->latest()
            ->limit(10)
            ->get(['id', 'order_number', 'customer_name', 'remaining_amount', 'created_at']);
    }

    private function getExpensesByCategory(string $from, string $to)
    {
        return Expense::whereBetween('expense_date', [$from, $to])
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(function($item) {
                return [
                    'category' => $item->category,
                    'total' => (float) $item->total,
                    'count' => (int) $item->count,
                ];
            });
    }

    private function getRevenuesByType(string $from, string $to)
    {
        return Revenue::whereBetween('collected_at', [$from, $to.' 23:59:59'])
            ->selectRaw('type, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();
    }

    private function getCampaignsStats(string $from, string $to)
    {
        $today = now()->toDateString();
        return [
            'total_campaigns'  => DB::table('campaigns')->count(),
            'active_campaigns' => DB::table('campaigns')->where('start_date', '<=', $today)->where('end_date', '>=', $today)->count(),
            'total_ad_spend'   => round(Expense::where('reference_type', 'campaign')->whereBetween('expense_date', [$from, $to])->sum('amount'), 2),
            'ad_spend_today'   => round(Expense::where('reference_type', 'campaign')->whereDate('expense_date', $today)->sum('amount'), 2),
        ];
    }
}
