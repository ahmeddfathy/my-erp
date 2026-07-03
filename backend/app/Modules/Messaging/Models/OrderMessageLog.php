<?php

namespace App\Modules\Messaging\Models;

use Illuminate\Database\Eloquent\Model;

class OrderMessageLog extends Model
{
    protected $fillable = [
        'order_id',
        'template_id',
        'template_name',
        'message_body',
        'phone',
        'sent_by',
    ];

    public function order()
    {
        return $this->belongsTo(\App\Modules\OrdersOperations\Models\Order::class);
    }

    public function sender()
    {
        return $this->belongsTo(\App\Models\User::class, 'sent_by');
    }

    public function template()
    {
        return $this->belongsTo(WhatsAppTemplate::class);
    }
}
