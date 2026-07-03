<?php

namespace App\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\BostaWebhookEvent;

class Shipment extends Model
{
    use HasFactory;

    /** Shipment created from an ERP order (normal flow). */
    public const LINK_SOURCE_ORDER = 'order';

    /** Shipment imported from Bosta only — no local order row. */
    public const LINK_SOURCE_BOSTA_EXTERNAL = 'bosta_external';

    protected static function newFactory(): \Database\Factories\ShipmentFactory
    {
        return \Database\Factories\ShipmentFactory::new();
    }

    protected $fillable = [
        'waybill_number',
        'link_source',
        'bosta_id',
        'bosta_tracking_number',
        'bosta_state',
        'bosta_type',
        'bosta_brand_name',
        'bosta_cod',
        'bosta_shipping_fees',
        'bosta_vat',
        'bosta_opening_package_fees',
        'bosta_total_fees',
        'bosta_net_value',
        'bosta_cashout_id',
        'bosta_payment_status',
        'bosta_completed_at',
        'bosta_confirmed_at',
        'bosta_paid_at',
        'bosta_financial_status',
        'bosta_financial_payload',
        'bosta_financial_reconciled_at',
        'bosta_event_at',
        'bosta_delivery_promise_date',
        'bosta_attempts',
        'bosta_exception_code',
        'bosta_exception_reason',
        'bosta_confirmed_delivery',
        'bosta_last_payload',
        'bosta_last_synced_at',
        'external_waybill',
        'provider_name',
        'provider_tracking_number',
        'provider_status_code',
        'provider_status_label',
        'provider_event_at',
        'provider_last_payload',
        'order_id',
        'shipping_company_id',
        'batch_id',
        'type',
        'status',
        'governorate',
        'financial_settlement_status',
        'settled_cod_amount',
        'settled_shipping_fee',
        'settled_return_amount',
        'settled_exchange_amount',
        'settled_company_due',
        'settlement_adjustment_amount',
        'settlement_difference_amount',
        'settlement_last_import_id',
        'settlement_last_row_id',
        'settlement_last_reconciled_at',
        'shipped_at',
        'delivered_at',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'shipped_at'                  => 'datetime',
        'delivered_at'                => 'datetime',
        'bosta_cod'                   => 'float',
        'bosta_shipping_fees'         => 'decimal:2',
        'bosta_vat'                   => 'decimal:2',
        'bosta_opening_package_fees'  => 'decimal:2',
        'bosta_total_fees'            => 'decimal:2',
        'bosta_net_value'             => 'decimal:2',
        'bosta_completed_at'          => 'datetime',
        'bosta_confirmed_at'          => 'datetime',
        'bosta_paid_at'               => 'datetime',
        'bosta_financial_payload'     => 'array',
        'bosta_financial_reconciled_at' => 'datetime',
        'bosta_event_at'              => 'datetime',
        'bosta_delivery_promise_date' => 'date',
        'bosta_confirmed_delivery'    => 'boolean',
        'bosta_last_payload'          => 'array',
        'bosta_last_synced_at'        => 'datetime',
        'provider_event_at'           => 'datetime',
        'provider_last_payload'       => 'array',
        'settled_cod_amount'          => 'float',
        'settled_shipping_fee'        => 'float',
        'settled_return_amount'       => 'float',
        'settled_exchange_amount'     => 'float',
        'settled_company_due'         => 'float',
        'settlement_adjustment_amount'=> 'float',
        'settlement_difference_amount'=> 'float',
        'settlement_last_reconciled_at' => 'datetime',
    ];

    // Status flow: created → out_for_delivery → delivered | returned | failed | exception
    const STATUSES = ['created', 'in_transit', 'out_for_delivery', 'delivered', 'returned', 'failed', 'exception'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function company()
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

    public function webhookEvents()
    {
        return $this->hasMany(BostaWebhookEvent::class);
    }

    public function isBostaManaged(): bool
    {
        return $this->type === 'integrated'
            || !empty($this->bosta_id)
            || !empty($this->bosta_tracking_number)
            || $this->link_source === self::LINK_SOURCE_BOSTA_EXTERNAL;
    }

    public function delegate()
    {
        return $this->hasOneThrough(
            \App\Models\User::class,
            \App\Modules\OrdersOperations\Models\Order::class,
            'id', // Foreign key on the orders table...
            'id', // Foreign key on the users table...
            'order_id', // Local key on the shipments table...
            'delegate_id' // Local key on the orders table...
        );
    }
}
