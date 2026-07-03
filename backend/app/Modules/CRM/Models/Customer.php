<?php

namespace App\Modules\CRM\Models;

use App\Modules\Foundation\StoresIntegrations\Scopes\StoreScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\CustomerFactory::new();
    }

    protected $fillable = [
        'store_id',
        'phone_number',
        'name',
        'email',
        'address',
        'city',
        'governorate',
        'follow_up_status',
        'last_order_date',
        'total_purchases',
        'orders_count',
        'is_blacklisted',
        'blacklist_reason',
    ];

    protected $casts = [
        'total_purchases' => 'decimal:2',
        'orders_count' => 'integer',
        'last_order_date' => 'datetime',
        'is_blacklisted' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new StoreScope());
    }

    /**
     * Find or create customer by phone number
     */
    public static function findOrCreateByPhone(int $storeId, string $phone, array $data = []): self
    {
        $customer = static::where('store_id', $storeId)
            ->where('phone_number', $phone)
            ->first();

        if (!$customer) {
            $customer = static::create(array_merge([
                'store_id' => $storeId,
                'phone_number' => $phone,
            ], $data));
        }

        return $customer;
    }

    /**
     * Update customer statistics
     */
    public function updateStatistics(): void
    {
        $this->orders_count = $this->orders()->count();
        $this->total_purchases = $this->orders()
            ->whereIn('current_status', ['delivered', 'shipped'])
            ->sum('total_amount');
        $this->last_order_date = $this->orders()
            ->orderBy('created_at', 'desc')
            ->value('created_at');
        $this->save();
    }

    /**
     * Get the store that owns this customer
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }

    /**
     * Get all orders for this customer
     */
    public function orders(): HasMany
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\Order::class);
    }

    /**
     * Get all follow-ups for this customer
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(\App\Modules\CRM\Models\FollowUp::class);
    }

    /**
     * Scope to filter by store
     */
    public function scopeByStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Scope to filter by governorate
     */
    public function scopeByGovernorate($query, $governorate)
    {
        return $query->where('governorate', $governorate);
    }

    /**
     * Scope to search by phone, name, or email
     */
    public function scopeSearch($query, string $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('phone_number', 'like', "%{$searchTerm}%")
              ->orWhere('name', 'like', "%{$searchTerm}%")
              ->orWhere('email', 'like', "%{$searchTerm}%");
        });
    }
}
