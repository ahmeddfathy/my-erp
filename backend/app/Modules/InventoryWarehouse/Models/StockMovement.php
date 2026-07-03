<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'stock_id', 'movement_type', 'qty_change', 'reference_type', 'reference_id', 'notes', 'created_by'
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class);
    }
}
