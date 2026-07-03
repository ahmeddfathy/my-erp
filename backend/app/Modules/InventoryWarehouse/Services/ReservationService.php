<?php

namespace App\Modules\InventoryWarehouse\Services;

use App\Events\StockUpdatedEvent;
use App\Modules\InventoryWarehouse\Exceptions\InsufficientStockException;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    /**
     * Broadcast a stock change event. Called after a successful transaction.
     */
    private function broadcastStockChange(Stock $stock, string $movementType, int $qtyChange): void
    {
        try {
            $sku = DB::table('product_variants')->where('id', $stock->variant_id)->value('sku');
            broadcast(new StockUpdatedEvent(
                variantId:        $stock->variant_id,
                warehouseId:      $stock->warehouse_id ?? null,
                movementType:     $movementType,
                qtyChange:        $qtyChange,
                newAvailableQty:  (int) $stock->available_quantity,
                newReservedQty:   (int) $stock->reserved_quantity,
                sku:              $sku,
            ));
        } catch (\Throwable $e) {
            // Broadcasting failures should never break the business operation
            \Log::warning('Failed to broadcast StockUpdatedEvent', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Reserve stock for a confirmed order.
     * Req 6.7, 23.2
     *
     * @param int   $orderId
     * @param array $items  [['variant_id' => X, 'warehouse_id' => Y, 'qty' => N], ...]
     */
    public function reserve(int $orderId, array $items): array
    {
        [$results, $broadcasts] = DB::transaction(function () use ($orderId, $items) {
            $results    = [];
            $broadcasts = [];

            foreach ($items as $item) {
                $query = Stock::where('variant_id', $item['variant_id']);

                if (isset($item['warehouse_id'])) {
                    $query->where('warehouse_id', $item['warehouse_id']);
                }

                /** @var Stock|null $stock */
                $stock = $query->lockForUpdate()->first();

                if (! $stock) {
                    throw new \RuntimeException(
                        "Stock not found for variant_id: {$item['variant_id']}"
                    );
                }

                if ($stock->available_quantity < $item['qty']) {
                    throw new InsufficientStockException(
                        $item['variant_id'],
                        $stock->available_quantity,
                        $item['qty']
                    );
                }

                $stock->qty -= $item['qty'];
                $stock->available_quantity -= $item['qty'];
                $stock->reserved_quantity += $item['qty'];
                $stock->updated_by = auth()->id();
                $stock->save();

                StockMovement::create([
                    'stock_id'       => $stock->id,
                    'movement_type'  => 'reservation',
                    'qty_change'     => -$item['qty'],
                    'reference_type' => 'order',
                    'reference_id'   => $orderId,
                    'created_by'     => auth()->id(),
                ]);

                $results[] = [
                    'variant_id'   => $item['variant_id'],
                    'qty_reserved' => $item['qty'],
                    'stock_after'  => $stock->available_quantity,
                ];

                $broadcasts[] = [$stock->fresh(), 'reservation', -(int) $item['qty']];
            }

            return [$results, $broadcasts];
        });

        foreach ($broadcasts as [$stock, $type, $qty]) {
            $this->broadcastStockChange($stock, $type, $qty);
        }

        return $results;
    }

    /**
     * Reserve stock for a pending exchange (before approval).
     * Prevents stock from being taken by other orders while exchange is pending.
     */
    public function reserveForExchange(int $exchangeId, array $items): array
    {
        [$results, $broadcasts] = DB::transaction(function () use ($exchangeId, $items) {
            $results    = [];
            $broadcasts = [];

            foreach ($items as $item) {
                $stock = Stock::where('variant_id', $item['variant_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $stock) {
                    throw new \RuntimeException(
                        "Stock not found for variant_id: {$item['variant_id']}"
                    );
                }

                if ($stock->available_quantity < $item['qty']) {
                    throw new InsufficientStockException(
                        $item['variant_id'],
                        $stock->available_quantity,
                        $item['qty']
                    );
                }

                $stock->qty -= $item['qty'];
                $stock->available_quantity -= $item['qty'];
                $stock->reserved_quantity += $item['qty'];
                $stock->updated_by = auth()->id();
                $stock->save();

                StockMovement::create([
                    'stock_id'       => $stock->id,
                    'movement_type'  => 'reservation',
                    'qty_change'     => -$item['qty'],
                    'reference_type' => 'exchange',
                    'reference_id'   => $exchangeId,
                    'created_by'     => auth()->id(),
                ]);

                $results[] = [
                    'variant_id'   => $item['variant_id'],
                    'qty_reserved' => $item['qty'],
                    'stock_after'  => $stock->available_quantity,
                ];

                $broadcasts[] = [$stock->fresh(), 'reservation', -(int) $item['qty']];
            }

            return [$results, $broadcasts];
        });

        foreach ($broadcasts as [$stock, $type, $qty]) {
            $this->broadcastStockChange($stock, $type, $qty);
        }

        return $results;
    }

    /**
     * Release stock reserved for a pending exchange (on rejection or cancellation).
     */
    public function releaseForExchange(int $exchangeId): void
    {
        $broadcasts = DB::transaction(function () use ($exchangeId) {
            $broadcasts = [];

            $movements = StockMovement::where('movement_type', 'reservation')
                ->where('reference_type', 'exchange')
                ->where('reference_id', $exchangeId)
                ->get();

            if ($movements->isEmpty()) {
                return $broadcasts;
            }

            foreach ($movements as $movement) {
                $qty = abs($movement->qty_change);
                $stock = Stock::where('id', $movement->stock_id)->lockForUpdate()->first();

                if ($stock) {
                    $stock->qty += $qty;
                    $stock->available_quantity += $qty;
                    $stock->reserved_quantity = max(0, $stock->reserved_quantity - $qty);
                    $stock->updated_by = auth()->id();
                    $stock->save();

                    StockMovement::create([
                        'stock_id'       => $stock->id,
                        'movement_type'  => 'release',
                        'qty_change'     => $qty,
                        'reference_type' => 'exchange',
                        'reference_id'   => $exchangeId,
                        'created_by'     => auth()->id(),
                    ]);

                    $broadcasts[] = [$stock->fresh(), 'release', (int) $qty];
                }
            }

            return $broadcasts;
        });

        foreach ($broadcasts as [$stock, $type, $qty]) {
            $this->broadcastStockChange($stock, $type, $qty);
        }
    }

    /**
     * Release a reservation (on order cancel, return, or exchange).
     * Req 10.6, 23.2
     *
     * @param int $orderId
     */
    public function release(int $orderId): void
    {
        $broadcasts = DB::transaction(function () use ($orderId) {
            $broadcasts = [];

            $movements = StockMovement::where('movement_type', 'reservation')
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->get();

            if ($movements->isEmpty()) {
                return $broadcasts;
            }

            foreach ($movements as $movement) {
                $stock = $movement->stock;
                $qty = abs($movement->qty_change);

                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

                if ($stock) {
                    $stock->qty += $qty;
                    $stock->available_quantity += $qty;
                    $stock->reserved_quantity = max(0, $stock->reserved_quantity - $qty);
                    $stock->updated_by = auth()->id();
                    $stock->save();

                    StockMovement::create([
                        'stock_id'       => $stock->id,
                        'movement_type'  => 'release',
                        'qty_change'     => $qty,
                        'reference_type' => 'order',
                        'reference_id'   => $orderId,
                        'created_by'     => auth()->id(),
                    ]);

                    $broadcasts[] = [$stock->fresh(), 'release', (int) $qty];
                }
            }

            return $broadcasts;
        });

        foreach ($broadcasts as [$stock, $type, $qty]) {
            $this->broadcastStockChange($stock, $type, $qty);
        }
    }

    /**
     * Finalize/consume reservation (when order task is completed).
     *
     * @param int $orderId
     */
    public function complete(int $orderId): void
    {
        $broadcasts = DB::transaction(function () use ($orderId) {
            $broadcasts = [];

            $movements = StockMovement::where('movement_type', 'reservation')
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->get();

            foreach ($movements as $movement) {
                $stock = $movement->stock;
                $qty = abs($movement->qty_change);

                $alreadyCompleted = StockMovement::where('movement_type', 'outbound')
                    ->where('reference_type', 'order')
                    ->where('reference_id', $orderId)
                    ->where('stock_id', $stock->id)
                    ->exists();

                if ($alreadyCompleted) {
                    continue;
                }

                $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

                if ($stock) {
                    $stock->reserved_quantity = max(0, $stock->reserved_quantity - $qty);
                    $stock->updated_by = auth()->id();
                    $stock->save();

                    StockMovement::create([
                        'stock_id'       => $stock->id,
                        'movement_type'  => 'outbound',
                        'qty_change'     => -$qty,
                        'reference_type' => 'order',
                        'reference_id'   => $orderId,
                        'created_by'     => auth()->id(),
                    ]);

                    $broadcasts[] = [$stock->fresh(), 'outbound', -(int) $qty];
                }
            }

            return $broadcasts;
        });

        foreach ($broadcasts as [$stock, $type, $qty]) {
            $this->broadcastStockChange($stock, $type, $qty);
        }
    }
}
