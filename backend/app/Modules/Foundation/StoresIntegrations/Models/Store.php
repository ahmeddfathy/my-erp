<?php

namespace App\Modules\Foundation\StoresIntegrations\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\StoreFactory::new();
    }
    /**
     * PHASE FIX: Auto-generate slug from name if not provided.
     * Prevents NOT NULL constraint failures in tests and API calls.
     */
    protected static function booted(): void
    {
        static::creating(function (self $store) {
            if (empty($store->slug)) {
                $base = \Illuminate\Support\Str::slug($store->name);
                $slug = $base ?: 'store';
                $i    = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $store->slug = $slug;
            }
        });
    }

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'is_active',
        'woocommerce_url',
        'woocommerce_consumer_key',
        'woocommerce_consumer_secret',
        'woocommerce_webhook_secret',
        'is_woocommerce_linked',
        'created_by',
        'updated_by',
    ];

    /**
     * PHASE 4 FIX: Hide sensitive API token from JSON serialization.
     */
    protected $hidden = [
        'woocommerce_consumer_key',
        'woocommerce_consumer_secret',
    ];

    protected $casts = [
        'is_active'             => 'boolean',
        'is_woocommerce_linked' => 'boolean',
        'created_at'            => 'datetime',
        'updated_at'            => 'datetime',
    ];

    /**
     * Get all products for this store
     */
    public function products(): HasMany
    {
        return $this->hasMany(\App\Modules\Catalog\Models\Product::class);
    }

    /**
     * Get all orders for this store
     */
    public function orders(): HasMany
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\Order::class);
    }

    /**
     * Get all customers for this store
     */
    public function customers(): HasMany
    {
        return $this->hasMany(\App\Modules\CRM\Models\Customer::class);
    }

    /**
     * Get all expenses for this store
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(\App\Modules\Accounting\Models\Expense::class);
    }

    /**
     * Get all collections for this store
     */
    public function collections(): HasMany
    {
        return $this->hasMany(\App\Modules\Accounting\Models\Collection::class);
    }

    /**
     * Get all employees for this store
     */
    public function employees(): HasMany
    {
        return $this->hasMany(\App\Modules\HR\Models\Employee::class);
    }

    /**
     * Get all users assigned to this store
     */
    public function users(): HasMany
    {
        return $this->hasMany(\App\Models\User::class, 'assigned_store_id');
    }

    /**
     * Get the user who created this store
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this store
     */
    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }
}
