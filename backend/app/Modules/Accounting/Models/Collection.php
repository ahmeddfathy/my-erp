<?php

namespace App\Modules\Accounting\Models;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Collection extends Model
{
    use HasFactory;

    public const STATUS_COLLECTED = 'collected';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_EXCHANGED = 'exchanged';

    protected static function newFactory()
    {
        return \Database\Factories\CollectionFactory::new();
    }

    protected $fillable = [
        'order_id',
        'shipment_id',
        'collection_type',
        'reference_type',
        'reference_id',
        'financial_status',
        'source',
        'external_reference',
        'collected_amount',
        'gross_cod_amount',
        'net_collected_amount',
        'shipping_cost',
        'shipping_cost_diff',
        'provider_total_fees',
        'provider_payload',
        'reconciled_at',
        'notes',
        'approved_by',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'approved_at'          => 'datetime',
        'collected_amount'     => 'decimal:2',
        'gross_cod_amount'     => 'decimal:2',
        'net_collected_amount' => 'decimal:2',
        'shipping_cost'        => 'decimal:2',
        'shipping_cost_diff'   => 'decimal:2',
        'provider_total_fees'  => 'decimal:2',
        'provider_payload'     => 'array',
        'reconciled_at'        => 'datetime',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Shipping\Models\Shipment::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
