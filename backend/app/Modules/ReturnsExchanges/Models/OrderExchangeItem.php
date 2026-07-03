<?php

namespace App\Modules\ReturnsExchanges\Models;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;

class OrderExchangeItem extends Model
{
    protected $table = 'order_exchange_items';

    protected $fillable = [
        'exchange_id',
        'direction',        // returned, replacement
        'variant_id',
        'qty',
        'unit_price',
        'returned_to_stock',
        'condition',
    ];

    protected $casts = [
        'returned_to_stock' => 'boolean',
    ];

    public function exchange()
    {
        return $this->belongsTo(OrderExchange::class, 'exchange_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
