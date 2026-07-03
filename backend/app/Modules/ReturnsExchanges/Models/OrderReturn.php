<?php

namespace App\Modules\ReturnsExchanges\Models;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderReturn extends Model
{
    protected $table = 'order_returns';

    // Return types
    const TYPE_FULL = 'full';
    const TYPE_PARTIAL = 'partial';
    const TYPE_EXCHANGE = 'exchange';
    const TYPE_NOT_DELIVERED = 'not_delivered'; // مرتجع - العميل مستلمش

    // Return statuses
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_WAREHOUSE_RECEIVED = 'warehouse_received';
    const STATUS_REFUND_APPROVED = 'refund_approved';
    const STATUS_PICKUP_FAILED = 'pickup_failed';
    const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'order_id',
        'type',
        'status',
        'reason',
        'reason_category',
        'notes',
        'shipping_fee',
        'return_waybill',
        'shipping_company_id',
        'delegate_id',
        'actual_shipping_cost',
        'shipping_fee_bearer',
        'total_amount',
        'loss_amount',
        'processed_at',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'shipping_fee' => 'decimal:2',
        'actual_shipping_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'loss_amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($return) {
            if (empty($return->status)) {
                $return->status = self::STATUS_PENDING;
            }
        });
    }

    /**
     * Get the order
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get return items
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class, 'order_return_id');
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
     * Get the customer refund record
     */
    public function customerRefund(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CustomerRefund::class, 'order_return_id');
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
     * Calculate loss amount
     */
    public function calculateLoss(): float
    {
        $loss = 0;
        
        foreach ($this->items as $item) {
            $variant = $item->variant;
            $sellingPrice = $variant->selling_price ?: $variant->product->selling_price;
            $costPrice = $variant->cost_price ?: $variant->product->cost_price;
            $loss += ($sellingPrice - $costPrice) * $item->quantity;
        }

        return $loss;
    }

    /**
     * Calculate refund amount
     */
    public function calculateRefund(): float
    {
        $refund = 0;
        
        foreach ($this->items as $item) {
            $refund += $item->unit_price * $item->quantity;
        }

        return $refund;
    }

    /**
     * Approve the return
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
     * Process the return
     */
    public function process(): bool
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return false;
        }

        $this->status = self::STATUS_COMPLETED;
        $this->processed_at = now();

        // Loss = order.shipping_cost + return.actual_shipping_cost − shipping_fee
        // For not_delivered: loss = order.shipping_cost + actual_shipping_cost − order.deposit_amount
        $order = $this->order;
        $shippingCost = $order ? (float) $order->shipping_cost : 0;
        if ($this->type === self::TYPE_NOT_DELIVERED) {
            $depositAmount = $order ? (float) $order->deposit_amount : 0;
            $this->loss_amount = max(0, $shippingCost + (float) $this->actual_shipping_cost - $depositAmount);
        } else {
            $this->loss_amount = max(0, $shippingCost + (float) $this->actual_shipping_cost - (float) $this->shipping_fee);
        }
        
        return $this->save();
    }

    /**
     * Scope to filter by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
