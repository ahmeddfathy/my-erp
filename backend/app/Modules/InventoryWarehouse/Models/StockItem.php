<?php

namespace App\Modules\InventoryWarehouse\Models;

use App\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    protected $fillable = [
        'qr_code', 'variant_id', 'warehouse_id', 'unit_cost', 'status',
        'order_id', 'is_printed', 'printed_at', 'print_count', 'created_by',
    ];

    protected $casts = [
        'unit_cost'   => 'decimal:2',
        'is_printed'  => 'boolean',
        'printed_at'  => 'datetime',
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements()
    {
        return $this->hasMany(StockItemMovement::class)->latest('created_at');
    }
}
