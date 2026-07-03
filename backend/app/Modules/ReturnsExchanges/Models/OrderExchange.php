<?php

namespace App\Modules\ReturnsExchanges\Models;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderExchange extends Model
{
    protected $table = 'exchanges';

    // Exchange statuses
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_WAREHOUSE_RECEIVED = 'warehouse_received';
    const STATUS_ACCOUNTANT_APPROVED = 'accountant_approved';
    const STATUS_REPLACEMENT_FAILED = 'replacement_failed';
    const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'order_return_id',
        'order_id',
        'new_order_id',
        'new_variant_id',
        'quantity',
        'price_difference',
        'refund_amount',
        'refund_status',
        'warehouse_received_at',
        'accountant_approved_at',
        'accountant_approved_by',
        'refund_approved_at',
        'refund_approved_by',
        'cash_account_id',
        'refund_paid_at',
        'reason',
        'reason_category',
        'notes',
        'shipping_fee',
        'return_waybill',
        'shipping_company_id',
        'delegate_id',
        'actual_shipping_cost',
        'shipping_fee_bearer',
        'loss_amount',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_difference' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'actual_shipping_cost' => 'decimal:2',
        'loss_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'warehouse_received_at' => 'datetime',
        'accountant_approved_at' => 'datetime',
        'refund_approved_at' => 'datetime',
        'refund_paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($exchange) {
            if (empty($exchange->status)) {
                $exchange->status = self::STATUS_PENDING;
            }
        });
    }

    /**
     * Get the return record
     */
    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    /**
     * Get the original order
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the new order
     */
    public function newOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'new_order_id');
    }

    /**
     * Get the new variant
     */
    public function newVariant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalog\Models\ProductVariant::class, 'new_variant_id');
    }

    /**
     * Get exchange items
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderExchangeItem::class, 'exchange_id');
    }

    /**
     * Get the approver
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the creator
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the accountant approver
     */
    public function accountantApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accountant_approved_by');
    }

    /**
     * Get the refund approver
     */
    public function refundApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_approved_by');
    }

    /**
     * Get the cash account
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Accounting\Models\CashAccount::class, 'cash_account_id');
    }

    /**
     * Get the customer refund record
     */
    public function customerRefund(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CustomerRefund::class, 'exchange_id');
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Shipping\Models\ShippingCompany::class, 'shipping_company_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    /**
     * Approve the exchange
     */
    public function approve(): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->status = self::STATUS_APPROVED;
        $this->approved_by = auth()->id();
        $this->approved_at = now();
        
        return $this->save();
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
