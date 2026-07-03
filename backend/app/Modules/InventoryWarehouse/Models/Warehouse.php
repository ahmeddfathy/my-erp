<?php

namespace App\Modules\InventoryWarehouse\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = ['name', 'location', 'is_active', 'store_id', 'created_by', 'updated_by'];

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function store()
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }
}
