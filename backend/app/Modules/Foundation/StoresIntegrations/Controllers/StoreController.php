<?php

namespace App\Modules\Foundation\StoresIntegrations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\Foundation\StoresIntegrations\Services\WooCommerceService;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index()
    {
        return response()->json(Store::paginate(15));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'slug'      => 'nullable|string|max:255|unique:stores,slug',
            'domain'    => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Auto-generate slug from name if not provided
        if (empty($validated['slug'])) {
            $base = \Illuminate\Support\Str::slug($validated['name']);
            $slug = $base ?: 'store';
            $i    = 1;
            while (Store::where('slug', $slug)->exists()) {
                $slug = $base . '-' . $i++;
            }
            $validated['slug'] = $slug;
        }

        $store = Store::create(array_merge($validated, ['created_by' => auth()->id()]));

        return response()->json(['message' => 'تم إنشاء المتجر بنجاح', 'store' => $store], 201);
    }

    public function show(Store $store)
    {
        return response()->json($store);
    }

    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'name'                        => 'sometimes|string|max:255',
            'domain'                      => 'nullable|string|max:255',
            'woocommerce_url'             => 'nullable|string|max:255',
            'woocommerce_consumer_key'    => 'nullable|string|max:255',
            'woocommerce_consumer_secret' => 'nullable|string|max:255',
            'woocommerce_webhook_secret'  => 'nullable|string|max:255',
            'is_woocommerce_linked'       => 'sometimes|boolean',
            'is_active'                   => 'sometimes|boolean',
        ]);

        $store->update(array_merge($validated, ['updated_by' => auth()->id()]));

        // Auto-mark as linked if WooCommerce URL is provided
        if ($request->has('woocommerce_url') && !empty($request->woocommerce_url)) {
            $store->update(['is_woocommerce_linked' => true]);
        }

        return response()->json(['message' => 'تم تحديث المتجر بنجاح', 'store' => $store->fresh()]);
    }

    public function destroy(Store $store)
    {
        $store->delete();

        return response()->json(['message' => 'Store deleted']);
    }



    /**
     * POST /stores/{store}/woocommerce/test
     * Test WooCommerce connection
     */
    public function testWooCommerceConnection(Store $store, WooCommerceService $service)
    {
        try {
            $result = $service->testConnection($store);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['connected' => false, 'error' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /stores/{store}/woocommerce/sync-products
     * Sync products from WooCommerce
     */
    public function syncWooCommerceProducts(Store $store, WooCommerceService $service)
    {
        try {
            $result = $service->syncProducts($store);
            return response()->json([
                'message' => 'WooCommerce products synced successfully.',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /stores/{store}/woocommerce/sync-orders
     * Sync orders from WooCommerce
     */
    public function syncWooCommerceOrders(Store $store, WooCommerceService $service)
    {
        try {
            $result = $service->syncOrders($store);
            return response()->json([
                'message' => 'WooCommerce orders synced successfully.',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
