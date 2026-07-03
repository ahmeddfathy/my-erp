<?php

namespace App\Modules\CRM\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerFollowup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'customer_id',
        'order_id',
        'followup_type_id',
        'scheduled_date',
        'completed_date',
        'status',
        'notes',
        'next_followup_date',
        'created_by',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'completed_date' => 'datetime',
        'next_followup_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the store that owns the followup
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }

    /**
     * Get the customer that owns the followup
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the order that owns the followup
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\OrdersOperations\Models\Order::class);
    }

    /**
     * Get the followup type
     */
    public function followupType(): BelongsTo
    {
        return $this->belongsTo(FollowupType::class);
    }

    /**
     * Get the user who created the followup
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get all logs for this followup
     */
    public function logs(): HasMany
    {
        return $this->hasMany(FollowupLog::class);
    }

    /**
     * Check if followup is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'scheduled' && $this->scheduled_date->isPast();
    }

    /**
     * Check if followup is due today
     */
    public function isDueToday(): bool
    {
        return $this->status === 'scheduled' && $this->scheduled_date->isToday();
    }

    /**
     * Complete the followup
     */
    public function complete(?string $notes = null): bool
    {
        $this->completed_date = now();
        $this->status = 'completed';
        if ($notes) {
            $this->notes = $notes;
        }
        return $this->save();
    }

    /**
     * Cancel the followup
     */
    public function cancel(?string $reason = null): bool
    {
        $this->status = 'cancelled';
        if ($reason) {
            $this->notes = $reason;
        }
        return $this->save();
    }

    /**
     * Reschedule the followup
     */
    public function reschedule(\DateTime $newDate, ?string $reason = null): bool
    {
        $this->scheduled_date = $newDate;
        $this->status = 'scheduled';
        if ($reason) {
            $this->notes = $reason;
        }
        return $this->save();
    }

    /**
     * Add a log entry
     */
    public function addLog(string $actionType, array $contactDetails, ?string $messageContent = null, ?string $response = null, string $status = 'successful', int $createdBy = null): FollowupLog
    {
        return $this->logs()->create([
            'action_type' => $actionType,
            'contact_details' => $contactDetails,
            'message_content' => $messageContent,
            'response' => $response,
            'status' => $status,
            'created_by' => $createdBy ?? auth()->id(),
        ]);
    }

    /**
     * Get formatted status
     */
    public function getFormattedStatusAttribute(): string
    {
        return match($this->status) {
            'scheduled' => 'Scheduled',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'missed' => 'Missed',
            default => ucfirst($this->status),
        };
    }

    /**
     * Scope for scheduled followups
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope for overdue followups
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'scheduled')
                    ->where('scheduled_date', '<', now());
    }

    /**
     * Scope for due today
     */
    public function scopeDueToday($query)
    {
        return $query->where('status', 'scheduled')
                    ->whereDate('scheduled_date', today());
    }

    /**
     * Scope for completed followups
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
