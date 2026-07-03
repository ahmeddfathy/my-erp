<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    const STATUS_ACTIVE = 'active';
    const STATUS_RELEASED = 'released';
    const STATUS_CONVERTED = 'converted';

    protected $fillable = [
        'product_variant_id',
        'order_id',
        'quantity',
        'status',
        'reserved_at',
        'released_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'reserved_at' => 'datetime',
        'released_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($reservation) {
            $reservation->reserved_at = now();
            $reservation->status = self::STATUS_ACTIVE;
        });
    }

    /**
     * Get the variant for this reservation
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalog\Models\ProductVariant::class, 'product_variant_id');
    }

    /**
     * Get the order for this reservation
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\OrdersOperations\Models\Order::class);
    }

    /**
     * Release this reservation
     */
    public function release(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $this->status = self::STATUS_RELEASED;
        $this->released_at = now();
        return $this->save();
    }

    /**
     * Convert this reservation (for shipment)
     */
    public function convert(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $this->status = self::STATUS_CONVERTED;
        $this->released_at = now();
        return $this->save();
    }

    /**
     * Scope to filter active reservations
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to filter by variant
     */
    public function scopeByVariant($query, $variantId)
    {
        return $query->where('product_variant_id', $variantId);
    }

    /**
     * Scope to filter by order
     */
    public function scopeByOrder($query, $orderId)
    {
        return $query->where('order_id', $orderId);
    }
}
