<?php

namespace App\Modules\CRM\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowupLog extends Model
{
    protected $fillable = [
        'customer_followup_id',
        'action_type',
        'contact_details',
        'message_content',
        'response',
        'status',
        'created_by',
    ];

    protected $casts = [
        'contact_details' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the followup that owns the log
     */
    public function followup(): BelongsTo
    {
        return $this->belongsTo(CustomerFollowup::class, 'customer_followup_id');
    }

    /**
     * Get the user who created the log
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
