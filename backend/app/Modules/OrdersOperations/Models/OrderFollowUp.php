<?php

namespace App\Modules\OrdersOperations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class OrderFollowUp extends Model
{
    // Follow-up types
    const TYPE_PRE_CONFIRMATION = 'pre_confirmation';
    const TYPE_POST_DELIVERY = 'post_delivery';

    // Follow-up statuses
    const STATUS_PENDING = 'pending';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'order_id',
        'follow_up_at',
        'type',
        'status',
        'assigned_to',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'follow_up_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($followUp) {
            if (empty($followUp->status)) {
                $followUp->status = self::STATUS_PENDING;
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
     * Get the assigned user
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the creator
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get follow-up messages
     */
    public function messages(): HasMany
    {
        return $this->hasMany(\App\Modules\CRM\Models\FollowUpMessage::class, 'follow_up_id');
    }

    /**
     * Mark as completed
     */
    public function markCompleted(string $notes = null): bool
    {
        $this->status = self::STATUS_COMPLETED;
        if ($notes) {
            $this->notes = $notes;
        }
        return $this->save();
    }

    /**
     * Check if overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING 
            && $this->follow_up_at 
            && $this->follow_up_at->isPast();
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

    /**
     * Scope to filter pending
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope to filter overdue
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('follow_up_at', '<', now());
    }
}
