<?php

namespace App\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Model;

class BostaWebhookEvent extends Model
{
    protected $fillable = [
        'shipment_id',
        'bosta_id',
        'tracking_number',
        'state',
        'type',
        'business_reference',
        'payload',
        'processing_status',
        'processing_error',
        'event_at',
    ];

    protected $casts = [
        'payload'  => 'array',
        'event_at' => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }
}
