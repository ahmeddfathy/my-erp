<?php

namespace App\Modules\ReturnsExchanges\Models;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturnItem extends Model
{
    protected $table = 'return_items';

    protected $fillable = [
        'order_return_id',
        'variant_id',
        'quantity',
        'unit_price',
        'refund_amount',
        'returned_to_stock',
        'condition',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'returned_to_stock' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the return record
     */
    public function returnRecord(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    /**
     * Get the variant
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Calculate refund amount
     */
    public function calculateRefund(): float
    {
        return $this->unit_price * $this->quantity;
    }
}
