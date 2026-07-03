<?php

namespace App\Modules\OrdersOperations\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Catalog\Models\ProductVariant;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'variant_id',
        'qty',
        'unit_price',
    ];

    protected $casts = [
        'qty' => 'integer',
        'unit_price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the order
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the variant
     */
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Calculate line total
     */
    public function getLineTotalAttribute(): float
    {
        return $this->qty * $this->unit_price;
    }
}

