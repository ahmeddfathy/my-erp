<?php

namespace App\Modules\HR\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollEntry extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'base_salary',
        'bonuses',
        'deductions',
        'total_amount',
        'is_paid',
        'paid_at',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'bonuses' => 'decimal:2',
        'deductions' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_paid' => 'boolean',
        'paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::saving(function ($entry) {
            // Auto-calculate total if not set
            if (is_null($entry->total_amount)) {
                $entry->total_amount = $entry->calculateTotal();
            }
        });
    }

    /**
     * Calculate total amount
     */
    public function calculateTotal(): float
    {
        return $this->base_salary 
            + $this->bonuses 
            - $this->deductions;
    }

    /**
     * Get the employee for this payroll entry
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the payroll period for this entry
     */
    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    /**
     * Mark as paid
     */
    public function markPaid(): bool
    {
        $this->is_paid = true;
        $this->paid_at = now();
        return $this->save();
    }

    /**
     * Scope to filter unpaid entries
     */
    public function scopeUnpaid($query)
    {
        return $query->where('is_paid', false);
    }

    /**
     * Scope to filter paid entries
     */
    public function scopePaid($query)
    {
        return $query->where('is_paid', true);
    }
}
