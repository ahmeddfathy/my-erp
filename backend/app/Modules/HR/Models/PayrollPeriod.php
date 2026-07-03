<?php

namespace App\Modules\HR\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    const STATUS_DRAFT = 'draft';
    const STATUS_CALCULATED = 'calculated';
    const STATUS_FINALIZED = 'finalized';
    const STATUS_PAID = 'paid';

    protected $fillable = [
        'store_id',
        'start_date',
        'end_date',
        'status',
        'total_amount',
        'notes',
        'finalized_by',
        'finalized_at',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_amount' => 'decimal:2',
        'finalized_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the store
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }

    /**
     * Get payroll entries
     */
    public function entries(): HasMany
    {
        return $this->hasMany(PayrollEntry::class);
    }

    /**
     * Get the finalizer
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * Get the creator
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Calculate total from entries
     */
    public function calculateTotal(): float
    {
        return $this->entries()->sum('total_amount');
    }

    /**
     * Finalize the payroll period
     */
    public function finalize(): bool
    {
        if ($this->status === self::STATUS_FINALIZED) {
            return false;
        }

        $this->status = self::STATUS_FINALIZED;
        $this->finalized_by = auth()->id();
        $this->finalized_at = now();
        $this->total_amount = $this->calculateTotal();
        
        return $this->save();
    }

    /**
     * Check if can be edited
     */
    public function canBeEdited(): bool
    {
        return $this->status === self::STATUS_DRAFT || $this->status === self::STATUS_CALCULATED;
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
