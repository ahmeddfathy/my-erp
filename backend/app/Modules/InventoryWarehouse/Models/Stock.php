<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Stock model — matches the actual 'stocks' table schema.
 *
 * Table columns (from migration 02_catalog_procurement/create_stock_tables.php):
 *   - variant_id (FK → product_variants.id)
 *   - warehouse_id (FK → warehouses.id)
 *   - qty (integer, default 0)
 *   - unit_cost (decimal)
 *   - low_stock_threshold (integer, nullable)
 *   - created_by, updated_by
 */
class Stock extends Model
{
    protected $table = 'stocks';

    protected $fillable = [
        'variant_id',
        'warehouse_id',
        'qty',
        'available_quantity',
        'reserved_quantity',
        'unit_cost',
        'low_stock_threshold',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'qty'                 => 'integer',
        'available_quantity'  => 'integer',
        'reserved_quantity'   => 'integer',
        'unit_cost'           => 'decimal:2',
        'low_stock_threshold' => 'integer',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'stock_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isLowStock(?int $threshold = null): bool
    {
        $limit = $threshold ?? $this->low_stock_threshold ?? 5;
        return $this->available_quantity <= $limit;
    }

    /**
     * Atomically decrease qty with pessimistic lock.
     * Returns false if insufficient stock.
     */
    public function decreaseQty(int $quantity): bool
    {
        return DB::transaction(function () use ($quantity) {
            $updated = DB::table('stocks')
                ->where('id', $this->id)
                ->where('qty', '>=', $quantity)
                ->lockForUpdate()
                ->decrement('qty', $quantity);

            if ($updated) {
                $this->qty -= $quantity;
            }

            return $updated > 0;
        });
    }

    /**
     * Atomically increase qty.
     */
    public function increaseQty(int $quantity): void
    {
        DB::table('stocks')
            ->where('id', $this->id)
            ->increment('qty', $quantity);

        $this->qty += $quantity;
    }
}
