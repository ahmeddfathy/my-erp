<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryRecord extends Model
{
    const TYPE_INBOUND = 'inbound';
    const TYPE_OUTBOUND = 'outbound';
    const TYPE_RESERVED = 'reserved';
    const TYPE_UNRESERVED = 'unreserved';
    const TYPE_INVENTORY = 'inventory';

    protected $fillable = [
        'product_id',
        'product_variant_id',
        'type',
        'quantity',
        'reference_type',
        'reference_id',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the product for this record
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalog\Models\Product::class);
    }

    /**
     * Get the product variant for this record
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalog\Models\ProductVariant::class);
    }

    /**
     * Get the user who recorded this
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by');
    }

    /**
     * Get the polymorphic reference (order, shipment, etc.)
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope to filter by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter by reference
     */
    public function scopeByReference($query, $referenceType, $referenceId)
    {
        return $query->where('reference_type', $referenceType)
                     ->where('reference_id', $referenceId);
    }

    /**
     * Scope to filter by variant
     */
    public function scopeByVariant($query, $variantId)
    {
        return $query->where('product_variant_id', $variantId);
    }
}
