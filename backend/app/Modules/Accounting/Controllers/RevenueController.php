<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Services\CashAccountLedgerService;
use Illuminate\Http\Request;

class RevenueController extends Controller
{
    public function __construct(
        protected CashAccountLedgerService $ledger,
    ) {}

    /** GET /accounting/revenues */
    public function index(Request $request)
    {
        $query = Revenue::with(['order.store', 'creator', 'cashAccount', 'category'])->latest();

        if ($request->order_id)  $query->where('order_id', $request->order_id);
        if ($request->type)      $query->where('type', $request->type);
        if ($request->date_from) $query->whereDate('collected_at', '>=', $request->date_from);
        if ($request->date_to)   $query->whereDate('collected_at', '<=', $request->date_to);

        $perPage = min(100, max(1, (int) $request->get('per_page', 20)));

        return response()->json($query->paginate($perPage));
    }

    /** POST /accounting/revenues */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'         => 'nullable|exists:orders,id',
            'category_id'      => 'nullable|exists:revenue_categories,id',
            'cash_account_id'  => 'nullable|exists:cash_accounts,id',
            'type'             => 'required|string|max:30',
            'amount'           => 'required|numeric|min:0',
            'payment_method'   => 'nullable|in:cash,visa,vodafone_cash,instapay,bank_transfer',
            'notes'            => 'nullable|string',
            'revenue_scope'    => 'nullable|string|in:business,personal',
            'collected_at'     => 'nullable|date',
        ]);

        $revenue = Revenue::create(array_merge($validated, [
            'collected_at' => $validated['collected_at'] ?? now(),
            'created_by'   => auth()->id(),
        ]));

        $this->ledger->reapplyRevenue($revenue->fresh());

        return response()->json([
            'message' => 'Revenue recorded',
            'revenue' => $revenue->load('order', 'cashAccount', 'category'),
        ], 201);
    }

    /** GET /accounting/revenues/{revenue} */
    public function show(Revenue $revenue)
    {
        return response()->json($revenue->load('order.store', 'creator', 'cashAccount', 'category'));
    }

    /** PUT /accounting/revenues/{revenue} */
    public function update(Request $request, Revenue $revenue)
    {
        $validated = $request->validate([
            'amount'            => 'sometimes|numeric|min:0',
            'type'              => 'sometimes|string|max:30',
            'category_id'       => 'sometimes|nullable|exists:revenue_categories,id',
            'payment_method'    => 'nullable|in:cash,visa,vodafone_cash,instapay,bank_transfer',
            'notes'             => 'nullable|string',
            'revenue_scope'     => 'nullable|string|in:business,personal',
            'cash_account_id'   => 'sometimes|nullable|exists:cash_accounts,id',
        ]);

        $revenue->update(array_merge($validated, ['updated_by' => auth()->id()]));

        $this->ledger->reapplyRevenue($revenue->fresh());

        return response()->json([
            'message' => 'Revenue updated',
            'revenue' => $revenue->load('cashAccount', 'category'),
        ]);
    }

    /** GET /accounting/revenues/summary */
    public function summary(Request $request)
    {
        $query = Revenue::query();

        if ($request->date_from) $query->whereDate('collected_at', '>=', $request->date_from);
        if ($request->date_to)   $query->whereDate('collected_at', '<=', $request->date_to);

        return response()->json([
            'total'           => $query->sum('amount'),
            'by_type'         => (clone $query)->selectRaw('type, SUM(amount) as total')->groupBy('type')->get(),
            'by_payment_method' => (clone $query)->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->get(),
        ]);
    }

    /** GET /accounting/financial-summary — ملخص مشترك للإيرادات والمصروفات مع فلترة */
    public function financialSummary(Request $request)
    {
        $from    = $request->from;
        $to      = $request->to;
        $storeId = $request->store_id;

        $revenueQuery = Revenue::query();
        if ($from)    $revenueQuery->whereDate('collected_at', '>=', $from);
        if ($to)      $revenueQuery->whereDate('collected_at', '<=', $to);
        if ($storeId) $revenueQuery->whereHas('order', fn($q) => $q->where('store_id', $storeId));

        $expenseQuery = Expense::query();
        if ($from)    $expenseQuery->whereDate('expense_date', '>=', $from);
        if ($to)      $expenseQuery->whereDate('expense_date', '<=', $to);
        if ($storeId) $expenseQuery->where('store_id', $storeId);

        $totalRevenue = $revenueQuery->sum('amount');
        $totalExpense = $expenseQuery->sum('amount');

        $net = (float) $totalRevenue - (float) $totalExpense;

        return response()->json([
            'total_revenue'            => $totalRevenue,
            'total_expenses'           => $totalExpense,
            'net'                      => $net,
            'net_profit'               => $net,
            'revenues_by_type'         => (clone $revenueQuery)->selectRaw('type, SUM(amount) as total')->groupBy('type')->get(),
            'expenses_by_category'     => (clone $expenseQuery)->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get(),
        ]);
    }
}
