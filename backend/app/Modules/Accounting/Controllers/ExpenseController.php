<?php

namespace App\Modules\Accounting\Controllers;

use App\Events\ExpenseCreatedEvent;
use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Requests\StoreExpenseRequest;
use App\Modules\Accounting\Requests\UpdateExpenseRequest;
use App\Modules\Accounting\Services\CashAccountLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ExpenseController extends Controller
{
    public function __construct(
        protected CashAccountLedgerService $ledger,
    ) {}

    /** GET /accounting/expenses */
    public function index(Request $request)
    {
        $query = Expense::with(['store', 'creator', 'expenseCategory', 'cashAccount'])->latest();

        if ($request->category)     $query->where('category', $request->category);
        if ($request->sub_category) $query->where('sub_category', $request->sub_category);
        if ($request->store_id)     $query->where('store_id', $request->store_id);
        if ($request->date_from)    $query->whereDate('expense_date', '>=', $request->date_from);
        if ($request->date_to)      $query->whereDate('expense_date', '<=', $request->date_to);

        // واجهة المصاريف تعرض القائمة كاملة للفترة (بدون ترقيم صفحات في الواجهة)
        $perPage = min(5000, max(1, (int) $request->get('per_page', 500)));

        return response()->json($query->paginate($perPage));
    }

    /** POST /accounting/expenses */
    public function store(StoreExpenseRequest $request)
    {
        $validated = $request->validated();
        $validated = $this->hydrateCategoryName($validated);

        if (empty($validated['category'])) {
            return response()->json([
                'message' => 'اسم التصنيف مطلوب (أو اختر تصنيفاً صحيحاً).',
            ], 422);
        }

        $expense = Expense::create(array_merge($validated, [
            'expense_date'   => $validated['expense_date'] ?? today(),
            'expense_scope'  => 'business',
            'created_by'     => auth()->id(),
        ]));

        $this->ledger->reapplyExpense($expense->fresh());

        broadcast(new ExpenseCreatedEvent(
            expenseId: $expense->id,
            action:    'created',
            amount:    (float) $expense->amount,
            category:  (string) $expense->category,
            storeId:   $expense->store_id,
        ));

        return response()->json([
            'message' => 'Expense recorded',
            'expense' => $expense->load('store', 'cashAccount'),
        ], 201);
    }

    /** GET /accounting/expenses/{expense} */
    public function show(Expense $expense)
    {
        return response()->json($expense->load('store', 'creator', 'expenseCategory'));
    }

    /** PUT /accounting/expenses/{expense} */
    public function update(UpdateExpenseRequest $request, Expense $expense)
    {
        $validated = $request->validated();
        $validated = $this->hydrateCategoryName($validated);

        if (
            array_key_exists('category_id', $validated)
            && !empty($validated['category_id'])
            && empty($validated['category'])
        ) {
            return response()->json([
                'message' => 'تعذر تحديد اسم التصنيف من category_id.',
            ], 422);
        }

        $expense->update(array_merge($validated, ['updated_by' => auth()->id()]));

        $this->ledger->reapplyExpense($expense->fresh());

        broadcast(new ExpenseCreatedEvent(
            expenseId: $expense->id,
            action:    'updated',
            amount:    (float) $expense->amount,
            category:  (string) $expense->category,
            storeId:   $expense->store_id,
        ));

        return response()->json([
            'message' => 'Expense updated',
            'expense' => $expense->load('cashAccount'),
        ]);
    }

    /** DELETE /accounting/expenses/{expense} */
    public function destroy(Expense $expense)
    {
        $expenseId = (int) $expense->id;
        $amount    = (float) $expense->amount;
        $category  = (string) $expense->category;
        $storeId   = $expense->store_id;

        $this->ledger->reverseByReference('expense', $expenseId);
        $expense->delete();

        broadcast(new ExpenseCreatedEvent(
            expenseId: $expenseId,
            action:    'deleted',
            amount:    $amount,
            category:  $category,
            storeId:   $storeId,
        ));

        return response()->json(['message' => 'Expense deleted']);
    }

    /** GET /accounting/expenses/summary */
    public function summary(Request $request)
    {
        $query = Expense::query();

        if ($request->date_from) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }
        if ($request->store_id) {
            $query->where('store_id', $request->store_id);
        }

        $totalAmount = (clone $query)->sum('amount');
        $businessForBreakdown = clone $query;

        $hasCategoryId = Schema::hasColumn('expenses', 'category_id')
            && Schema::hasTable('expense_categories');

        if ($hasCategoryId) {
            $byCategory = (clone $businessForBreakdown)
                ->leftJoin('expense_categories', 'expenses.category_id', '=', 'expense_categories.id')
                ->selectRaw('expenses.category_id, expense_categories.name as category_name, expenses.category, SUM(expenses.amount) as total')
                ->groupBy('expenses.category_id', 'expense_categories.name', 'expenses.category')
                ->orderByDesc('total')->get();
        } else {
            $byCategory = (clone $businessForBreakdown)
                ->selectRaw('expenses.category, SUM(expenses.amount) as total')
                ->groupBy('expenses.category')
                ->orderByDesc('total')->get();
        }

        $byStore = (clone $businessForBreakdown)->whereNotNull('store_id')
            ->selectRaw('store_id, SUM(amount) as total')->groupBy('store_id')->get();

        return response()->json([
            'total'                   => $totalAmount,
            'total_business_expenses' => $totalAmount,
            'total_personal_expenses' => 0,
            'by_category'             => $byCategory,
            'by_store'                => $byStore,
        ]);
    }

    /** GET /accounting/supplier-payments — stub: returns supplier-type expenses */
    public function supplierPayments(Request $request)
    {
        $query = Expense::with(['store', 'creator'])
            ->where('reference_type', 'supplier_payment')
            ->latest();

        if ($request->date_from) $query->whereDate('expense_date', '>=', $request->date_from);
        if ($request->date_to)   $query->whereDate('expense_date', '<=', $request->date_to);
        if ($request->store_id)  $query->where('store_id', $request->store_id);

        return response()->json($query->paginate(50));
    }

    /**
     * Keep legacy `expenses.category` synced even when frontend sends only category_id.
     */
    private function hydrateCategoryName(array $validated): array
    {
        if (!empty($validated['category'])) {
            return $validated;
        }

        $categoryId = $validated['category_id'] ?? null;
        if (empty($categoryId)) {
            return $validated;
        }

        $resolvedName = ExpenseCategory::query()
            ->whereKey($categoryId)
            ->value('name');

        if (!empty($resolvedName)) {
            $validated['category'] = $resolvedName;
        }

        return $validated;
    }
}
