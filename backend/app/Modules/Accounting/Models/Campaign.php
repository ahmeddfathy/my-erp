<?php

namespace App\Modules\Accounting\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    public const PLATFORM_FACEBOOK = 'facebook';

    public const PLATFORM_INSTAGRAM = 'instagram';

    public const PLATFORM_GOOGLE = 'google';

    public const PLATFORM_TIKTOK = 'tiktok';

    public const PLATFORM_OTHER = 'other';

    protected $fillable = [
        'name',
        'product_id',
        'store_id',
        'platform',
        'budget',
        'start_date',
        'end_date',
        'duration_days',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'budget'      => 'decimal:2',
        'start_date'  => 'date',
        'end_date'    => 'date',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Inclusive day span between start and end (falls back to stored duration_days).
     */
    public function getDurationAttribute(): int
    {
        if ($this->start_date && $this->end_date) {
            return $this->start_date->diffInDays($this->end_date) + 1;
        }

        return (int) ($this->duration_days ?? 0);
    }
}
