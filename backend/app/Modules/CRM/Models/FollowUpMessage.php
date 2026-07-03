<?php

namespace App\Modules\CRM\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpMessage extends Model
{
    protected $fillable = [
        'follow_up_id',
        'message_content',
        'sent_at',
        'delivery_status',
        'response_received_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'response_received_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the follow-up
     */
    public function followUp(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\OrdersOperations\Models\OrderFollowUp::class, 'follow_up_id');
    }

    /**
     * Check if delivered
     */
    public function isDelivered(): bool
    {
        return $this->delivery_status === 'delivered';
    }

    /**
     * Check if response received
     */
    public function hasResponse(): bool
    {
        return !is_null($this->response_received_at);
    }
}
