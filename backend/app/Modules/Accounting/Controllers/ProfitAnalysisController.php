<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Services\ProfitabilityService;
use App\Modules\OrdersOperations\Models\Order;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

/**
 * تقارير تحليل الربحية لشاشة التقارير (/profit-analysis/*).
 * يعتمد على بيانات الإيرادات والمصروفات والطلبات الموجودة فعلياً في النظام.
 */
class ProfitAnalysisController extends Controller
{
    public function __construct(protected ProfitabilityService $profitService) {}

    public function orderProfit(int $orderId)
    {
        return response()->json($this->profitService->forOrder($orderId));
    }

    public function productProfit(Request $request, int $productId)
    {
        return response()->json(
            $this->profitService->forProduct($productId, $request->query('start_date'), $request->query('end_date'))
        );
    }

    public function storeProfit(Request $request, int $storeId)
    {
        return response()->json(
            $this->profitService->forStore($storeId, $request->query('start_date'), $request->query('end_date'))
        );
    }

    public function summary(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'analysis_type' => 'nullable|string|in:store,product,order,period',
        ]);

        $from = Carbon::parse($validated['start_date'])->startOfDay();
        $to = Carbon::parse($validated['end_date'])->endOfDay();

        $revenueTotal = (float) Revenue::query()
            ->whereDate('collected_at', '>=', $from)
            ->whereDate('collected_at', '<=', $to)
            ->sum('amount');

        $expenseTotal = (float) Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount');

        $orderIds = Order::query()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->pluck('id');

        $totalOrders = $orderIds->count();

        $cogs = (float) DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->whereIn('order_items.order_id', $orderIds)
            ->sum(DB::raw('order_items.qty * COALESCE(product_variants.cost_price, 0)'));

        $shippingCosts = 0.0;

        $netProfit = $revenueTotal - $cogs - $shippingCosts - $expenseTotal;
        $profitMargin = $revenueTotal > 0 ? round(($netProfit / $revenueTotal) * 100, 1) : 0.0;
        $profitMargin = max(-100.0, min(100.0, $profitMargin));

        $periodDays = max(1, $from->diffInDays($to) + 1);
        $prevTo = (clone $from)->subDay();
        $prevFrom = (clone $prevTo)->subDays($periodDays - 1)->startOfDay();

        $prevRevenue = (float) Revenue::query()
            ->whereDate('collected_at', '>=', $prevFrom)
            ->whereDate('collected_at', '<=', $prevTo)
            ->sum('amount');

        $prevExpense = (float) Expense::query()
            ->whereDate('expense_date', '>=', $prevFrom)
            ->whereDate('expense_date', '<=', $prevTo)
            ->sum('amount');

        $prevOrderIds = Order::query()
            ->whereDate('created_at', '>=', $prevFrom)
            ->whereDate('created_at', '<=', $prevTo)
            ->pluck('id');

        $prevCogs = (float) DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->whereIn('order_items.order_id', $prevOrderIds)
            ->sum(DB::raw('order_items.qty * COALESCE(product_variants.cost_price, 0)'));

        $prevShipping = 0.0;

        $prevNet = $prevRevenue - $prevCogs - $prevShipping - $prevExpense;
        $prevMargin = $prevRevenue > 0 ? round(($prevNet / $prevRevenue) * 100, 1) : 0.0;

        $growth = [
            'revenue_growth' => $this->percentChange($prevRevenue, $revenueTotal),
            'profit_growth' => $this->percentChange($prevNet, $netProfit),
            'margin_growth' => round($profitMargin - $prevMargin, 1),
        ];

        $trends = [];
        foreach (CarbonPeriod::create($from->toDateString(), $to->toDateString()) as $date) {
            $d = $date->format('Y-m-d');
            $dayRev = (float) Revenue::whereDate('collected_at', $d)->sum('amount');
            $dayExp = (float) Expense::whereDate('expense_date', $d)->sum('amount');
            $dayOrderIds = Order::whereDate('created_at', $d)->pluck('id');
            $dayCogs = (float) DB::table('order_items')
                ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
                ->whereIn('order_items.order_id', $dayOrderIds)
                ->sum(DB::raw('order_items.qty * COALESCE(product_variants.cost_price, 0)'));
            $dayShip = 0.0;
            $gross = $dayRev - $dayCogs;
            $net = $dayRev - $dayCogs - $dayShip - $dayExp;
            $trends[] = [
                'period' => $d,
                'revenue' => round($dayRev, 2),
                'gross_profit' => round($gross, 2),
                'net_profit' => round($net, 2),
            ];
        }

        $topProducts = $this->topProductsForPeriod($from, $to);

        return response()->json([
            'current_period' => [
                'revenue' => round($revenueTotal, 2),
                'net_profit' => round($netProfit, 2),
                'profit_margin' => $profitMargin,
                'total_orders' => $totalOrders,
                'cost_of_goods_sold' => round($cogs, 2),
                'shipping_costs' => round($shippingCosts, 2),
                'expenses' => round($expenseTotal, 2),
                'other_costs' => 0.0,
            ],
            'growth' => $growth,
            'trends' => $trends,
            'top_products' => $topProducts,
        ]);
    }

    public function periodProfit(Request $request)
    {
        return $this->summary($request);
    }

    public function trends(Request $request)
    {
        $res = $this->summary($request);

        return response()->json($res->getData(true)['trends'] ?? []);
    }

    public function topProducts(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
        $from = Carbon::parse($validated['start_date'])->startOfDay();
        $to = Carbon::parse($validated['end_date'])->endOfDay();

        return response()->json($this->topProductsForPeriod($from, $to));
    }

    public function export(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'analysis_type' => 'nullable|string',
            'export' => 'nullable|string',
        ]);

        $from = Carbon::parse($validated['start_date'])->startOfDay();
        $to = Carbon::parse($validated['end_date'])->endOfDay();

        $summaryResponse = $this->summary(new Request([
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
        ]));
        /** @var array<string, mixed> $payload */
        $payload = $summaryResponse->getData(true);
        $rows = [['مؤشر', 'قيمة']];
        $cp = $payload['current_period'] ?? [];
        foreach ($cp as $k => $v) {
            $rows[] = [$k, is_scalar($v) ? (string) $v : json_encode($v)];
        }
        foreach ($payload['trends'] ?? [] as $t) {
            $rows[] = ['يوم ' . ($t['period'] ?? ''), 'إيراد: ' . ($t['revenue'] ?? 0) . ' | صافي: ' . ($t['net_profit'] ?? 0)];
        }

        $export = new class($rows) implements FromArray, WithHeadings {
            public function __construct(private array $rows) {}

            public function array(): array
            {
                return array_slice($this->rows, 1);
            }

            public function headings(): array
            {
                return $this->rows[0] ?? ['مؤشر', 'قيمة'];
            }
        };

        $name = 'profit-analysis-' . $from->format('Ymd') . '-to-' . $to->format('Ymd') . '.xlsx';

        return Excel::download($export, $name);
    }

    private function percentChange(float $old, float $new): float
    {
        if ($old == 0.0) {
            return $new > 0 ? 100.0 : 0.0;
        }

        return round((($new - $old) / abs($old)) * 100, 1);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function topProductsForPeriod(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereDate('orders.created_at', '>=', $from)
            ->whereDate('orders.created_at', '<=', $to)
            ->selectRaw('
                products.name as product_name,
                SUM(order_items.qty) as total_quantity,
                SUM(order_items.qty * order_items.unit_price) as revenue,
                SUM(order_items.qty * COALESCE(product_variants.cost_price, 0)) as cost_of_goods_sold
            ')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->limit(15)
            ->get();

        return $rows->map(function ($row) {
            $revenue = (float) $row->revenue;
            $cost = (float) $row->cost_of_goods_sold;
            $net = $revenue - $cost;
            $margin = $revenue > 0 ? round(($net / $revenue) * 100, 1) : 0.0;

            return [
                'product_name' => $row->product_name,
                'total_quantity' => (int) $row->total_quantity,
                'revenue' => round($revenue, 2),
                'cost_of_goods_sold' => round($cost, 2),
                'net_profit' => round($net, 2),
                'profit_margin' => max(-100.0, min(100.0, $margin)),
            ];
        })->all();
    }
}
