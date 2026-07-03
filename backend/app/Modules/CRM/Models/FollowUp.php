<?php

namespace App\Modules\CRM\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_RECEIVED_NOT_FOLLOWED = 'received_not_followed';
    const STATUS_LATE = 'late';
    const STATUS_NOT_RETURNED = 'not_returned';
    const STATUS_RETARGETABLE = 'retargetable';

    const TYPE_PRE_CONFIRMATION = 'pre_confirmation';
    const TYPE_FOLLOW_UP = 'follow_up';
    const TYPE_POST_SHIPPING = 'post_shipping';
    const TYPE_POST_DELIVERY = 'post_delivery';

    protected $fillable = [
        'customer_id',
        'order_id',
        'type',
        'status',
        'scheduled_date',
        'completed_date',
        'notes',
        'assigned_to',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'completed_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the customer for this follow-up
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the order for this follow-up
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\InventoryWarehouse\Models\Order::class);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter pending follow-ups
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING)
                     ->where('scheduled_date', '<=', now());
    }
}
