<?php

namespace App\Modules\OrdersOperations\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class OrderStatusLog extends Model
{
    protected $fillable = ['order_id', 'from_status', 'to_status', 'changed_by'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
