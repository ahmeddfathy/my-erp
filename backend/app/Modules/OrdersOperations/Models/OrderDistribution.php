<?php

namespace App\Modules\OrdersOperations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrderDistribution extends Model
{
    protected $fillable = [
        'assigned_by',
        'total_orders',
        'distribution_data',
    ];

    protected $casts = [
        'distribution_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function items()
    {
        return $this->hasMany(OrderDistributionItem::class, 'distribution_id');
    }
}
