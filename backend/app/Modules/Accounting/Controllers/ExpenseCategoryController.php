<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\ExpenseCategoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ExpenseCategoryController extends Controller
{
    private const PROTECTED_PAYROLL_CATEGORY_KEYWORDS = [
        'راتب',
        'رواتب',
        'مرتب',
        'مرتبات',
        'أجر',
        'أجور',
        'قبض',
    ];

    /** GET /accounting/expense-categories */
    public function index(Request $request)
    {
        $query = ExpenseCategory::query();

        if (Schema::hasTable('expense_category_items')) {
            $query->with(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')]);
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        return response()->json(
            $query->orderBy('sort_order')->orderBy('name')->get()
        );
    }

    /** POST /accounting/expense-categories */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'color'      => 'nullable|string|max:20',
            'icon'       => 'nullable|string|max:50',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        $category = ExpenseCategory::create(array_merge($validated, [
            'created_by' => auth()->id(),
            'color'      => $validated['color'] ?? '#64748b',
            'icon'       => $validated['icon'] ?? 'circle',
        ]));

        $categoryPayload = Schema::hasTable('expense_category_items')
            ? $category->load(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            : $category;

        return response()->json([
            'message'  => 'Category created successfully',
            'category' => $categoryPayload,
        ], 201);
    }

    /** PUT /accounting/expense-categories/{category} */
    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $validated = $request->validate([
            'name'       => 'sometimes|required|string|max:100',
            'color'      => 'nullable|string|max:20',
            'icon'       => 'nullable|string|max:50',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        if (
            array_key_exists('name', $validated)
            && $this->isProtectedPayrollCategory($expenseCategory)
            && $this->normalizeCategoryName((string) $validated['name']) !== $this->normalizeCategoryName((string) $expenseCategory->name)
        ) {
            return response()->json([
                'message' => 'لا يمكن تغيير اسم فئة الرواتب/القبض لأنها فئة نظام محمية.',
            ], 422);
        }

        $expenseCategory->update($validated);

        $categoryPayload = Schema::hasTable('expense_category_items')
            ? $expenseCategory->load(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            : $expenseCategory->fresh();

        return response()->json([
            'message'  => 'Category updated successfully',
            'category' => $categoryPayload,
        ]);
    }

    /** DELETE /accounting/expense-categories/{category} */
    public function destroy(ExpenseCategory $expenseCategory)
    {
        if ($this->isProtectedPayrollCategory($expenseCategory)) {
            return response()->json([
                'message' => 'لا يمكن حذف فئة الرواتب/القبض لأنها فئة نظام محمية.',
            ], 422);
        }

        // Don't delete if it has expenses, just deactivate
        if ($expenseCategory->expenses()->exists()) {
            $expenseCategory->update(['is_active' => false]);
            return response()->json(['message' => 'Category deactivated because it is in use by expenses']);
        }

        $expenseCategory->delete();
        return response()->json(['message' => 'Category deleted']);
    }

    /** POST /accounting/expense-categories/{expenseCategory}/items */
    public function storeItem(Request $request, ExpenseCategory $expenseCategory)
    {
        if (! Schema::hasTable('expense_category_items')) {
            return response()->json([
                'message' => 'جدول بنود التصنيف غير موجود. نفّذ: php artisan migrate',
            ], 503);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $name = trim((string) $validated['name']);
        if ($name === '') {
            return response()->json(['message' => 'اسم البند مطلوب.'], 422);
        }

        $existing = $expenseCategory->items()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();

        if ($existing) {
            if (!$existing->is_active) {
                $existing->update(['is_active' => true]);
            }
            return response()->json([
                'message' => 'Category item already exists',
                'item' => $existing,
            ]);
        }

        $item = $expenseCategory->items()->create([
            'name' => $name,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Category item created successfully',
            'item' => $item,
        ], 201);
    }

    /** PUT /accounting/expense-categories/{expenseCategory}/items/{expenseCategoryItem} */
    public function updateItem(Request $request, ExpenseCategory $expenseCategory, ExpenseCategoryItem $expenseCategoryItem)
    {
        if (! Schema::hasTable('expense_category_items')) {
            return response()->json([
                'message' => 'جدول بنود التصنيف غير موجود. نفّذ: php artisan migrate',
            ], 503);
        }

        if ((int) $expenseCategoryItem->expense_category_id !== (int) $expenseCategory->id) {
            return response()->json(['message' => 'البند لا يتبع هذا التصنيف.'], 422);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
            if ($validated['name'] === '') {
                return response()->json(['message' => 'اسم البند مطلوب.'], 422);
            }
        }

        $expenseCategoryItem->update($validated);

        return response()->json([
            'message' => 'Category item updated successfully',
            'item' => $expenseCategoryItem,
        ]);
    }

    /** DELETE /accounting/expense-categories/{expenseCategory}/items/{expenseCategoryItem} */
    public function destroyItem(ExpenseCategory $expenseCategory, ExpenseCategoryItem $expenseCategoryItem)
    {
        if (! Schema::hasTable('expense_category_items')) {
            return response()->json([
                'message' => 'جدول بنود التصنيف غير موجود. نفّذ: php artisan migrate',
            ], 503);
        }

        if ((int) $expenseCategoryItem->expense_category_id !== (int) $expenseCategory->id) {
            return response()->json(['message' => 'البند لا يتبع هذا التصنيف.'], 422);
        }

        $expenseCategoryItem->delete();

        return response()->json(['message' => 'Category item deleted']);
    }

    private function isProtectedPayrollCategory(ExpenseCategory $expenseCategory): bool
    {
        return $this->isProtectedPayrollName((string) $expenseCategory->name);
    }

    private function normalizeCategoryName(string $name): string
    {
        $normalized = trim(mb_strtolower($name, 'UTF-8'));
        // Normalize common Arabic variants to reduce spelling mismatches.
        $normalized = str_replace(['أ', 'إ', 'آ'], 'ا', $normalized);
        return preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;
    }

    private function isProtectedPayrollName(string $name): bool
    {
        $normalized = $this->normalizeCategoryName($name);

        foreach (self::PROTECTED_PAYROLL_CATEGORY_KEYWORDS as $keyword) {
            if (str_contains($normalized, $this->normalizeCategoryName($keyword))) {
                return true;
            }
        }

        return false;
    }
}
