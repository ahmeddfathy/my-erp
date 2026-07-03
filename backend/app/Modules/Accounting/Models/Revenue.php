<?php

namespace App\Modules\Accounting\Models;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revenue extends Model
{
    public const TYPE_ORDER_PAYMENT = 'order_payment';

    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_COLLECTION = 'collection';

    public const TYPE_OTHER = 'other';

    public const PAYMENT_CASH = 'cash';

    public const PAYMENT_VISA = 'visa';

    public const PAYMENT_VODAFONE_CASH = 'vodafone_cash';

    public const PAYMENT_INSTAPAY = 'instapay';

    public const PAYMENT_BANK_TRANSFER = 'bank_transfer';

    protected $fillable = [
        'order_id',
        'category_id',
        'cash_account_id',
        'type',
        'amount',
        'payment_method',
        'notes',
        'revenue_scope',
        'collected_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'collected_at' => 'datetime',
        'amount'       => 'decimal:2',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RevenueCategory::class, 'category_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
