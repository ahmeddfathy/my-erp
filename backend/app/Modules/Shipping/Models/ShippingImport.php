<?php

namespace App\Modules\Shipping\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ShippingImport extends Model
{
    protected $table = 'shipping_imports';

    protected $fillable = [
        'original_filename', 'file_path', 'shipping_company', 'provider_key', 'batch_id',
        'column_mapping', 'status_mapping', 'tracking_column_type', 'force_unsafe',
        'total_rows', 'success_rows', 'warning_rows', 'skipped_rows', 'failed_rows',
        'status', 'import_type', 'notes', 'created_by', 'reverted_at', 'reverted_by',
    ];

    protected $casts = [
        'column_mapping' => 'array',
        'status_mapping' => 'array',
        'reverted_at'    => 'datetime',
        'force_unsafe'   => 'boolean',
    ];

    public function logs()
    {
        return $this->hasMany(ShippingImportLog::class, 'import_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revertedBy()
    {
        return $this->belongsTo(User::class, 'reverted_by');
    }

    public function canBeReverted(): bool
    {
        return $this->status === 'completed' && is_null($this->reverted_at);
    }
}
