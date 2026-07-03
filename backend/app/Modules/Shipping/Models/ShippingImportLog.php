<?php

namespace App\Modules\Shipping\Models;

use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Model;

class ShippingImportLog extends Model
{
    protected $table = 'shipping_import_logs';

    protected $fillable = [
        'import_id', 'row_number', 'tracking_number', 'shipment_id', 'order_id',
        'old_data', 'new_data', 'warnings', 'confidence', 'result', 'failure_reason', 'reverted', 'reverted_at',
    ];

    protected $casts = [
        'old_data'     => 'array',
        'new_data'     => 'array',
        'warnings'     => 'array',
        'reverted'     => 'boolean',
        'reverted_at'  => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
