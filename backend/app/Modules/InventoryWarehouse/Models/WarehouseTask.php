<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;

class WarehouseTask extends Model
{
    protected $appends = [
        'task_type',
    ];

    protected $fillable = [
        'order_id', 'return_id', 'exchange_id', 'status', 'assigned_to', 'completed_by',
        'notes', 'completed_at', 'created_by',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function getTaskTypeAttribute(): string
    {
        if (!empty($this->exchange_id)) {
            return 'exchange_receipt';
        }

        if (!empty($this->return_id)) {
            return 'return_receipt';
        }

        return 'preparation';
    }
}
