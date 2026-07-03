<?php

namespace App\Modules\InventoryWarehouse\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StockItemMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stock_item_id', 'action', 'reference_type',
        'reference_id', 'notes', 'created_by', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
