<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    protected $fillable = ['name', 'hex_code', 'created_by', 'updated_by'];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
