<?php

namespace App\Modules\OrdersOperations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrderDistributionItem extends Model
{
    protected $fillable = [
        'distribution_id',
        'order_id',
        'user_id',
        'method',
        'value',
    ];

    public function distribution()
    {
        return $this->belongsTo(OrderDistribution::class, 'distribution_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
