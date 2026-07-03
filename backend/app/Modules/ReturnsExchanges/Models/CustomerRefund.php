<?php

namespace App\Modules\ReturnsExchanges\Models;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerRefund extends Model
{
    protected $table = 'customer_refunds';

    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';

    protected $fillable = [
        'order_id',
        'order_return_id',
        'amount',
        'status',
        'paid_by',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\ReturnsExchanges\Models\OrderExchange::class, 'exchange_id');
    }

    public function paidByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
