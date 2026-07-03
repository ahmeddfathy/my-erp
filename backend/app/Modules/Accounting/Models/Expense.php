<?php

namespace App\Modules\Accounting\Models;

use App\Models\User;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Expense extends Model
{
    use HasFactory;

    public const SCOPE_BUSINESS = 'business';

    protected static function newFactory()
    {
        return \Database\Factories\ExpenseFactory::new();
    }

    protected $fillable = [
        'category_id',
        'category',
        'sub_category',
        'amount',
        'description',
        'store_id',
        'reference_type',
        'reference_id',
        'expense_scope',
        'cash_account_id',
        'expense_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'expense_date'   => 'date',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    public function scopeBusinessOperational(Builder $query): Builder
    {
        return $query;
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }
}
