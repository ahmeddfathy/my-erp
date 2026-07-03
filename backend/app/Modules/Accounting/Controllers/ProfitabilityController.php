<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\ProfitabilityService;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Catalog\Models\Product;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Http\Request;

class ProfitabilityController extends Controller
{
    public function __construct(protected ProfitabilityService $profitService) {}

    /** GET /accounting/profitability/order/{orderId} */
    public function forOrder(int $orderId)
    {
        // Ensure the order exists before running profitability calculations.
        // Prevents silent 500s and stops enumeration of non-existent IDs.
        Order::findOrFail($orderId);

        return response()->json($this->profitService->forOrder($orderId));
    }

    /** GET /accounting/profitability/product/{productId} */
    public function forProduct(Request $request, int $productId)
    {
        // Ensure the product exists.
        Product::findOrFail($productId);

        return response()->json(
            $this->profitService->forProduct($productId, $request->date_from, $request->date_to)
        );
    }

    /** GET /accounting/profitability/store/{storeId} */
    public function forStore(Request $request, int $storeId)
    {
        // Ensure the store exists.
        Store::findOrFail($storeId);

        return response()->json(
            $this->profitService->forStore($storeId, $request->date_from, $request->date_to)
        );
    }
}
