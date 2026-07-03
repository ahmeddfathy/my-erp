<?php

namespace App\Modules\CRM\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FollowupType extends Model
{
    protected $fillable = [
        'store_id',
        'name',
        'description',
        'default_message',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the store that owns the followup type
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }

    /**
     * Get the user who created the type
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get all followups of this type
     */
    public function followups(): HasMany
    {
        return $this->hasMany(CustomerFollowup::class);
    }

    /**
     * Scope for active types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
