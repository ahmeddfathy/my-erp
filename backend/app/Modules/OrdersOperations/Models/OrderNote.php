<?php

namespace App\Modules\OrdersOperations\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class OrderNote extends Model
{
    protected $fillable = ['order_id', 'body', 'created_by'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
