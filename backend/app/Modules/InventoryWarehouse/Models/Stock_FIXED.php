<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class Stock extends Model
{
    protected $table = 'stocks';

    protected $fillable = [
        'product_variant_id',
        'available_quantity',
        'reserved_quantity',
    ];

    protected $casts = [
        'available_quantity' => 'integer',
        'reserved_quantity' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the variant for this stock
     */
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Get total quantity (available + reserved)
     */
    public function getTotalQuantityAttribute(): int
    {
        return $this->available_quantity + $this->reserved_quantity;
    }

    /**
     * Atomically increase available quantity
     */
    public function increaseAvailable(int $quantity): bool
    {
        return $this->increment('available_quantity', $quantity);
    }

    /**
     * Atomically decrease available quantity
     * ✅ FIXED: Use parameterized query + pessimistic locking
     */
    public function decreaseAvailable(int $quantity): bool
    {
        return DB::transaction(function () use ($quantity) {
            return DB::table('stocks')
                ->where('id', $this->id)
                ->where('available_quantity', '>=', $quantity)
                ->lockForUpdate()  // ✅ PESSIMISTIC LOCK
                ->update([
                    'available_quantity' => DB::raw('available_quantity - ?', [$quantity]),
                    'updated_at' => now(),
                ]) > 0;
        });
    }

    /**
     * Atomically reserve quantity (decrease available, increase reserved)
     * ✅ FIXED: Use parameterized query + pessimistic locking
     */
    public function reserve(int $quantity): bool
    {
        return DB::transaction(function () use ($quantity) {
            return DB::table('stocks')
                ->where('id', $this->id)
                ->where('available_quantity', '>=', $quantity)
                ->lockForUpdate()  // ✅ PESSIMISTIC LOCK
                ->update([
                    'available_quantity' => DB::raw('available_quantity - ?', [$quantity]),
                    'reserved_quantity' => DB::raw('reserved_quantity + ?', [$quantity]),
                    'updated_at' => now(),
                ]) > 0;
        });
    }

    /**
     * Atomically release reservation (increase available, decrease reserved)
     * ✅ FIXED: Use parameterized query + pessimistic locking
     */
    public function releaseReservation(int $quantity): bool
    {
        return DB::transaction(function () use ($quantity) {
            return DB::table('stocks')
                ->where('id', $this->id)
                ->where('reserved_quantity', '>=', $quantity)
                ->lockForUpdate()  // ✅ PESSIMISTIC LOCK
                ->update([
                    'available_quantity' => DB::raw('available_quantity + ?', [$quantity]),
                    'reserved_quantity' => DB::raw('reserved_quantity - ?', [$quantity]),
                    'updated_at' => now(),
                ]) > 0;
        });
    }

    /**
     * Atomically convert reservation to outbound (decrease reserved)
     * ✅ FIXED: Use parameterized query + pessimistic locking
     */
    public function convertReservation(int $quantity): bool
    {
        return DB::transaction(function () use ($quantity) {
            return DB::table('stocks')
                ->where('id', $this->id)
                ->where('reserved_quantity', '>=', $quantity)
                ->lockForUpdate()  // ✅ PESSIMISTIC LOCK
                ->update([
                    'reserved_quantity' => DB::raw('reserved_quantity - ?', [$quantity]),
                    'updated_at' => now(),
                ]) > 0;
        });
    }

    /**
     * Check if quantity is available
     */
    public function hasAvailable(int $quantity): bool
    {
        return $this->available_quantity >= $quantity;
    }

    /**
     * Check if low stock
     */
    public function isLowStock(int $threshold = 5): bool
    {
        return $this->available_quantity <= $threshold;
    }
}
