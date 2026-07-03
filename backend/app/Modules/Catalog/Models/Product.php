<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Foundation\StoresIntegrations\Scopes\StoreScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'sku',
        'cost_price',
        'selling_price',
        'images',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'images' => 'array',
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new StoreScope());

        // Auto-generate SKU if not provided
        static::creating(function ($product) {
            if (empty($product->sku)) {
                $product->sku = static::generateSku($product->store_id);
            }
        });

        // Record price history on update
        static::updating(function ($product) {
            if ($product->isDirty(['cost_price', 'selling_price'])) {
                $product->recordPriceHistory();
            }
        });
    }

    /**
     * Generate unique SKU for product.
     * store_id is optional — uses 'PRD' prefix if not provided.
     */
    protected static function generateSku(?int $storeId): string
    {
        $prefix = $storeId ? 'PRD-' . $storeId : 'PRD';
        do {
            $sku = $prefix . '-' . strtoupper(Str::random(8));
        } while (static::where('sku', $sku)->exists());

        return $sku;
    }

    /**
     * Record price history when prices change
     */
    protected function recordPriceHistory(): void
    {
        \App\Modules\Catalog\Models\ProductPriceHistory::create([
            'product_id' => $this->id,
            'variant_id' => null,
            'old_price' => $this->getOriginal('selling_price'),
            'new_price' => $this->selling_price,
            'old_cost' => $this->getOriginal('cost_price'),
            'new_cost' => $this->cost_price,
            'changed_by' => auth()->id(),
        ]);
    }

    /**
     * Get the store that owns this product
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Foundation\StoresIntegrations\Models\Store::class);
    }

    /**
     * Get all variants for this product
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Get all inventory records for this product
     */
    public function inventoryRecords(): HasMany
    {
        return $this->hasMany(\App\Modules\InventoryWarehouse\Models\InventoryRecord::class);
    }

    /**
     * Get price history for this product
     */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(\App\Modules\Catalog\Models\ProductPriceHistory::class);
    }

    /**
     * Get profit margin accessor
     */
    public function getProfitMarginAttribute(): float
    {
        return $this->selling_price - $this->cost_price;
    }

    /**
     * Scope to search products by name, SKU, or description
     */
    public function scopeSearch($query, string $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('name', 'like', "%{$searchTerm}%")
              ->orWhere('sku', 'like', "%{$searchTerm}%")
              ->orWhere('description', 'like', "%{$searchTerm}%");
        });
    }

    /**
     * Duplicate product to another store
     */
    public function duplicateToStore($targetStoreId)
    {
        $newProduct = $this->replicate();
        $newProduct->store_id = $targetStoreId;
        $newProduct->sku = null; // Will be auto-generated
        $newProduct->save();

        // Duplicate all variants
        foreach ($this->variants as $variant) {
            $newVariant = $variant->replicate();
            $newVariant->product_id = $newProduct->id;
            $newVariant->sku = null; // Will be auto-generated
            $newVariant->save();
        }

        return $newProduct;
    }

    /**
     * Override delete to check for active orders/inventory
     */
    public function delete()
    {
        // Check if product has active orders
        $hasActiveOrders = \App\Modules\OrdersOperations\Models\OrderItem::whereHas('order', function ($query) {
            $query->whereIn('current_status', ['new', 'pending', 'confirmed', 'preparing', 'ready_to_ship', 'shipped']);
        })->whereHas('variant', function ($query) {
            $query->where('product_id', $this->id);
        })->exists();

        if ($hasActiveOrders) {
            throw new \Exception('Cannot delete product with active orders');
        }

        // Check if product has inventory
        $hasInventory = $this->variants()->whereHas('stock', function ($query) {
            $query->where('available_quantity', '>', 0)
                  ->orWhere('reserved_quantity', '>', 0);
        })->exists();

        if ($hasInventory) {
            throw new \Exception('Cannot delete product with existing inventory');
        }

        // Soft delete if safe
        return parent::delete();
    }
}
