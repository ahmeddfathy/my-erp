<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Color;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * GET /products
     * Supports: ?search=, ?is_active=1, ?with_stock=1, paginated
     */
    public function index(Request $request)
    {
        $query = Product::with(['variants' => function ($q) {
                $q->select('id', 'product_id', 'sku', 'selling_price', 'cost_price', 'color_id', 'size_id', 'is_active')
                  ->with(['color:id,name,hex_code', 'size:id,name']);
            }])
            ->latest();

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        // Optionally load stock qty per variant
        if ($request->boolean('with_stock')) {
            $query->with(['variants.stocks']);
        }

        // Support per_page=0 for lightweight list (dropdowns)
        $perPage = $request->input('per_page', 20);
        if ($perPage == 0) {
            return response()->json($query->select('id', 'name', 'sku', 'is_active')->get());
        }

        return response()->json($query->paginate((int) $perPage));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                     => 'required|string|max:255',
            'description'              => 'nullable|string',
            'sku'                      => 'nullable|string|max:100|unique:products,sku',
            'store_id'                 => 'nullable|exists:stores,id',
            'is_active'                => 'boolean',
            'variants'                 => 'nullable|array',
            'variants.*.color_id'      => 'nullable|exists:colors,id',
            'variants.*.size_id'       => 'nullable|exists:sizes,id',
            'variants.*.sku'           => 'required_with:variants|string|unique:product_variants,sku',
            'variants.*.selling_price' => 'required_with:variants|numeric|min:0',
            'variants.*.cost_price'    => 'nullable|numeric|min:0',
            'variants.*.barcode'       => 'nullable|string|unique:product_variants,barcode',
            'variants.*.qr_code'       => 'nullable|string|unique:product_variants,qr_code',
        ]);

        // Req 4.3 / 4.8: Check for duplicate (color_id, size_id) combinations within the submitted variants
        $variantCombinations = [];
        foreach (($validated['variants'] ?? []) as $index => $variant) {
            $key = ($variant['color_id'] ?? 'null') . '_' . ($variant['size_id'] ?? 'null');
            if (in_array($key, $variantCombinations)) {
                return response()->json([
                    'message' => 'Duplicate variant combination (color, size) found in the submitted variants.',
                    'errors'  => ["variants.{$index}.color_id" => ['هذا التوليف من اللون والمقاس مكرر في القائمة المرسلة.']],
                ], 422);
            }
            $variantCombinations[] = $key;
        }

        DB::beginTransaction();
        try {
            $product = Product::create([
                'name'        => $validated['name'],
                'description' => $validated['description'] ?? null,
                'sku'         => $validated['sku'] ?? null,
                'store_id'    => $validated['store_id'] ?? null,
                'is_active'   => $validated['is_active'] ?? true,
                'created_by'  => auth()->id(),
            ]);

            foreach (($validated['variants'] ?? []) as $variant) {
                $product->variants()->create(array_merge($variant, [
                    'cost_price' => $variant['cost_price'] ?? 0,
                    'created_by' => auth()->id(),
                ]));
            }

            DB::commit();
            return response()->json([
                'message' => 'Product created successfully',
                'product' => $product->load('variants.color', 'variants.size'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function show(Product $product)
    {
        return response()->json(
            $product->load(['variants.color', 'variants.size', 'variants.stocks'])
        );
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'sku'         => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'is_active'   => 'sometimes|boolean',
        ]);

        $product->update(array_merge($validated, ['updated_by' => auth()->id()]));

        return response()->json([
            'message' => 'Product updated',
            'product' => $product->load('variants.color', 'variants.size'),
        ]);
    }

    public function destroy(Product $product)
    {
        $inactiveStatuses = ['cancelled_before_shipping', 'returned', 'duplicate'];

        $hasActiveOrders = $product->variants()
            ->whereHas('orderItems', function ($q) use ($inactiveStatuses) {
                $q->whereHas('order', fn($o) => $o->whereNotIn('current_status', $inactiveStatuses)->whereDoesntHave('collection'));
            })
            ->exists();

        if ($hasActiveOrders) {
            return response()->json(['message' => 'لا يمكن حذف المنتج لوجود طلبات نشطة مرتبطة به'], 422);
        }

        // Req 4.7: Check for stock with qty > 0 across any variant
        $hasStock = $product->variants()
            ->whereHas('stocks', fn($q) => $q->where('qty', '>', 0))
            ->exists();

        if ($hasStock) {
            return response()->json(['message' => 'لا يمكن حذف المنتج لوجود مخزون مرتبط به'], 422);
        }

        $product->delete();
        return response()->json(['message' => 'Product deleted']);
    }

    /** POST /products/{product}/variants */
    public function addVariant(Request $request, Product $product)
    {
        $validated = $request->validate([
            'sku'           => 'required|string|unique:product_variants,sku',
            'selling_price' => 'required|numeric|min:0',
            'cost_price'    => 'nullable|numeric|min:0',
            'color_id'      => 'nullable|exists:colors,id',
            'size_id'       => 'nullable|exists:sizes,id',
            'barcode'       => 'nullable|string|unique:product_variants,barcode',
            'qr_code'       => 'nullable|string|unique:product_variants,qr_code',
        ]);

        // Req 4.3 / 4.8: Ensure (product_id, color_id, size_id) is unique
        $duplicateExists = ProductVariant::where('product_id', $product->id)
            ->where('color_id', $validated['color_id'] ?? null)
            ->where('size_id', $validated['size_id'] ?? null)
            ->exists();

        if ($duplicateExists) {
            return response()->json([
                'message' => 'A variant with the same product, color, and size already exists.',
                'errors'  => ['color_id' => ['هذا التوليف من المنتج واللون والمقاس موجود مسبقاً.']],
            ], 422);
        }

        $variant = $product->variants()->create(array_merge($validated, [
            'cost_price' => $validated['cost_price'] ?? 0,
            'created_by' => auth()->id(),
        ]));

        return response()->json([
            'message' => 'Variant added',
            'variant' => $variant->load('color', 'size'),
        ], 201);
    }

    /** PUT /products/{product}/variants/{variant} */
    public function updateVariant(Request $request, Product $product, ProductVariant $variant)
    {
        if ($variant->product_id !== $product->id) {
            return response()->json(['message' => 'Variant does not belong to this product'], 403);
        }

        $validated = $request->validate([
            'sku'           => 'sometimes|string|unique:product_variants,sku,' . $variant->id,
            'selling_price' => 'sometimes|numeric|min:0',
            'cost_price'    => 'sometimes|numeric|min:0',
            'color_id'      => 'nullable|exists:colors,id',
            'size_id'       => 'nullable|exists:sizes,id',
            'barcode'       => 'nullable|string|unique:product_variants,barcode,' . $variant->id,
            'qr_code'       => 'nullable|string|unique:product_variants,qr_code,' . $variant->id,
            'is_active'     => 'sometimes|boolean',
        ]);

        $variant->update(array_merge($validated, ['updated_by' => auth()->id()]));

        return response()->json([
            'message' => 'Variant updated',
            'variant' => $variant->fresh()->load('color', 'size', 'stocks'),
        ]);
    }

    /** DELETE /products/{product}/variants/{variant} */
    public function deleteVariant(Product $product, ProductVariant $variant)
    {
        if ($variant->product_id !== $product->id) {
            return response()->json(['message' => 'Variant does not belong to this product'], 403);
        }

        $inactiveStatuses = ['cancelled_before_shipping', 'returned', 'duplicate'];

        // Req 4.7: Check for active order items linked to this variant
        $hasActiveOrders = $variant->orderItems()
            ->whereHas('order', fn($q) => $q->whereNotIn('current_status', $inactiveStatuses)->whereDoesntHave('collection'))
            ->exists();

        if ($hasActiveOrders) {
            return response()->json(['message' => 'لا يمكن حذف المتغير لوجود طلبات نشطة مرتبطة به'], 422);
        }

        // Req 4.7: Check for stock with qty > 0 for this variant
        $hasStock = $variant->stocks()->where('qty', '>', 0)->exists();

        if ($hasStock) {
            return response()->json(['message' => 'لا يمكن حذف المتغير لوجود مخزون مرتبط به'], 422);
        }

        $variant->delete();
        return response()->json(['message' => 'Variant deleted']);
    }

    // ─── Colors ──────────────────────────────────────────────────────────────

    public function colors()
    {
        return response()->json(Color::withCount('variants')->orderBy('name')->get());
    }

    public function storeColor(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100|unique:colors,name',
            'hex_code' => 'nullable|string|max:7',
        ]);
        $color = Color::create(['name' => $request->name, 'hex_code' => $request->hex_code, 'created_by' => auth()->id()]);
        return response()->json($color, 201);
    }

    public function updateColor(Request $request, Color $color)
    {
        $request->validate([
            'name'     => 'sometimes|string|max:100|unique:colors,name,' . $color->id,
            'hex_code' => 'nullable|string|max:7',
        ]);
        $color->update($request->only('name', 'hex_code'));
        return response()->json($color);
    }

    public function destroyColor(Color $color)
    {
        if ($color->variants()->exists()) {
            return response()->json(['message' => 'Color is in use by variants'], 422);
        }
        $color->delete();
        return response()->json(['message' => 'Color deleted']);
    }

    // ─── Sizes ───────────────────────────────────────────────────────────────

    public function sizes()
    {
        return response()->json(Size::withCount('variants')->orderBy('display_order')->orderBy('name')->get());
    }

    public function storeSize(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:50|unique:sizes,name',
            'display_order' => 'nullable|integer|min:0',
        ]);
        $size = Size::create([
            'name'          => $request->name,
            'display_order' => $request->input('display_order', 0),
            'created_by'    => auth()->id(),
        ]);
        return response()->json($size, 201);
    }

    public function updateSize(Request $request, Size $size)
    {
        $request->validate([
            'name'          => 'sometimes|string|max:50|unique:sizes,name,' . $size->id,
            'display_order' => 'nullable|integer|min:0',
        ]);
        $size->update($request->only('name', 'display_order'));
        return response()->json($size);
    }

    public function destroySize(Size $size)
    {
        if ($size->variants()->exists()) {
            return response()->json(['message' => 'Size is in use by variants'], 422);
        }
        $size->delete();
        return response()->json(['message' => 'Size deleted']);
    }
}
