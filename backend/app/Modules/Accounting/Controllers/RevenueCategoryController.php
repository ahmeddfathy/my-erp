<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\RevenueCategory;
use App\Modules\Accounting\Models\RevenueCategoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class RevenueCategoryController extends Controller
{
    /** GET /accounting/revenue-categories */
    public function index(Request $request)
    {
        $query = RevenueCategory::query();

        if (Schema::hasTable('revenue_category_items')) {
            $query->with(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')]);
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        return response()->json(
            $query->orderBy('sort_order')->orderBy('name')->get()
        );
    }

    /** POST /accounting/revenue-categories */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'color'      => 'nullable|string|max:20',
            'icon'       => 'nullable|string|max:50',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        $category = RevenueCategory::create(array_merge($validated, [
            'created_by' => auth()->id(),
            'color'      => $validated['color'] ?? '#64748b',
            'icon'       => $validated['icon'] ?? 'circle',
        ]));

        $categoryPayload = Schema::hasTable('revenue_category_items')
            ? $category->load(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            : $category;

        return response()->json([
            'message'  => 'Revenue category created successfully',
            'category' => $categoryPayload,
        ], 201);
    }

    /** PUT /accounting/revenue-categories/{revenueCategory} */
    public function update(Request $request, RevenueCategory $revenueCategory)
    {
        $validated = $request->validate([
            'name'       => 'sometimes|required|string|max:100',
            'color'      => 'nullable|string|max:20',
            'icon'       => 'nullable|string|max:50',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        $revenueCategory->update($validated);

        $categoryPayload = Schema::hasTable('revenue_category_items')
            ? $revenueCategory->load(['items' => fn ($items) => $items->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            : $revenueCategory->fresh();

        return response()->json([
            'message'  => 'Revenue category updated successfully',
            'category' => $categoryPayload,
        ]);
    }

    /** DELETE /accounting/revenue-categories/{revenueCategory} */
    public function destroy(RevenueCategory $revenueCategory)
    {
        // Don't delete if it has revenues, just deactivate
        if ($revenueCategory->revenues()->exists()) {
            $revenueCategory->update(['is_active' => false]);
            return response()->json(['message' => 'Category deactivated because it is in use by revenues']);
        }

        $revenueCategory->delete();
        return response()->json(['message' => 'Revenue category deleted']);
    }

    /** POST /accounting/revenue-categories/{revenueCategory}/items */
    public function storeItem(Request $request, RevenueCategory $revenueCategory)
    {
        if (! Schema::hasTable('revenue_category_items')) {
            return response()->json([
                'message' => 'جدول بنود التصنيف غير موجود. نفّذ: php artisan migrate',
            ], 503);
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:120',
            'sort_order' => 'nullable|integer',
            'is_active'  => 'nullable|boolean',
        ]);

        $name = trim((string) $validated['name']);
        if ($name === '') {
            return response()->json(['message' => 'اسم البند مطلوب.'], 422);
        }

        $existing = $revenueCategory->items()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();

        if ($existing) {
            if (!$existing->is_active) {
                $existing->update(['is_active' => true]);
            }
            return response()->json([
                'message' => 'Category item already exists',
                'item'    => $existing,
            ]);
        }

        $item = $revenueCategory->items()->create([
            'name'       => $name,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active'  => $validated['is_active'] ?? true,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Revenue category item created successfully',
            'item'    => $item,
        ], 201);
    }

    /** DELETE /accounting/revenue-categories/{revenueCategory}/items/{revenueCategoryItem} */
    public function destroyItem(RevenueCategory $revenueCategory, RevenueCategoryItem $revenueCategoryItem)
    {
        if (! Schema::hasTable('revenue_category_items')) {
            return response()->json([
                'message' => 'جدول بنود التصنيف غير موجود. نفّذ: php artisan migrate',
            ], 503);
        }

        if ((int) $revenueCategoryItem->revenue_category_id !== (int) $revenueCategory->id) {
            return response()->json(['message' => 'البند لا يتبع هذا التصنيف.'], 422);
        }

        $revenueCategoryItem->delete();

        return response()->json(['message' => 'Revenue category item deleted']);
    }
}
