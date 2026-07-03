<?php

namespace App\Modules\Accounting\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAccount extends Model
{
    public const TYPE_CASH = 'cash';

    public const TYPE_BANK = 'bank';

    public const TYPE_E_WALLET = 'e_wallet';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'name',
        'account_type',
        'institution',
        'account_identifier',
        'bank_account_number',
        'iban',
        'branch',
        'current_balance',
        'is_active',
        'sort_order',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'is_active'       => 'boolean',
        'sort_order'      => 'integer',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashAccountTransaction::class);
    }
}
