<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    protected $fillable = ['name', 'display_order', 'created_by', 'updated_by'];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
