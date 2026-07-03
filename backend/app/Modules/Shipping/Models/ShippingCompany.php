<?php

namespace App\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingCompany extends Model
{
    use HasFactory;

    protected static function newFactory(): \Database\Factories\ShippingCompanyFactory
    {
        return \Database\Factories\ShippingCompanyFactory::new();
    }

    protected $fillable = ['name', 'phone', 'is_active', 'created_by', 'updated_by'];

    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }
}
