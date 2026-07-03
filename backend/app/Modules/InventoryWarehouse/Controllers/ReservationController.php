<?php

namespace App\Modules\InventoryWarehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InventoryWarehouse\Exceptions\InsufficientStockException;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Services\ReservationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(protected ReservationService $reservationService) {}

    /**
     * POST /inventory/reservations
     * Reserve stock for an order (called when order is confirmed).
     */
    public function reserve(Request $request)
    {
        $validated = $request->validate([
            'order_id'              => 'required|integer',
            'items'                 => 'required|array',
            'items.*.variant_id'    => 'required|integer|exists:stocks,variant_id',
            'items.*.warehouse_id'  => 'nullable|integer|exists:warehouses,id',
            'items.*.qty'           => 'required|integer|min:1',
        ]);

        try {
            $result = $this->reservationService->reserve(
                $validated['order_id'],
                $validated['items']
            );

            return response()->json([
                'message' => 'Stock reserved successfully',
                'result'  => $result,
            ], 201);
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /inventory/reservations/{id}/release
     * Release (undo) a reservation (on cancel or return).
     */
    public function release(Request $request, int $orderId)
    {
        try {
            $this->reservationService->release($orderId);

            return response()->json(['message' => 'Reservation released successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
