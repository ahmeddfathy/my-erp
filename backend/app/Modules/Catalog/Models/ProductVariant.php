<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'color_id',
        'size_id',
        'sku',
        'barcode',
        'qr_code',
        'cost_price',
        'selling_price',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        // Auto-generate SKU if not provided
        static::creating(function ($variant) {
            if (empty($variant->sku)) {
                $variant->sku = static::generateSku($variant);
            }

            // Validate unique color/size combination
            static::validateUniqueAttributes($variant);
        });

        // Record price history on update
        static::updating(function ($variant) {
            if ($variant->isDirty(['cost_price', 'selling_price'])) {
                $variant->recordPriceHistory();
            }

            // Validate unique color/size combination on update
            if ($variant->isDirty(['product_id', 'color_id', 'size_id'])) {
                static::validateUniqueAttributes($variant);
            }
        });
    }

    /**
     * Generate unique SKU for variant
     */
    protected static function generateSku($variant): string
    {
        $product = $variant->product;
        $colorCode = $variant->color ? strtoupper(substr($variant->color->name, 0, 3)) : 'NOC';
        $sizeCode = $variant->size ? strtoupper(substr($variant->size->name, 0, 3)) : 'NOS';
        
        do {
            $sku = $product->sku . '-' . $colorCode . '-' . $sizeCode . '-' . strtoupper(Str::random(4));
        } while (static::where('sku', $sku)->exists());

        return $sku;
    }

    /**
     * Validate unique color/size combination for product
     */
    protected static function validateUniqueAttributes($variant): void
    {
        $query = static::where('product_id', $variant->product_id)
            ->where('color_id', $variant->color_id)
            ->where('size_id', $variant->size_id);

        if ($variant->exists) {
            $query->where('id', '!=', $variant->id);
        }

        if ($query->exists()) {
            throw new \Exception('A variant with this color and size combination already exists for this product');
        }
    }

    /**
     * Record price history when prices change
     */
    protected function recordPriceHistory(): void
    {
        ProductPriceHistory::create([
            'product_id' => $this->product_id,
            'variant_id' => $this->id,
            'old_price' => $this->getOriginal('selling_price'),
            'new_price' => $this->selling_price,
            'old_cost' => $this->getOriginal('cost_price'),
            'new_cost' => $this->cost_price,
            'changed_by' => auth()->id(),
        ]);
    }

    /**
     * Get the product that owns this variant
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the color for this variant
     */
    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    /**
     * Get the size for this variant
     */
    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    /**
     * Get all inventory records for this variant
     */
    public function inventoryRecords(): HasMany
    {
        return $this->hasMany(\App\Modules\InventoryWarehouse\Models\InventoryRecord::class, 'product_variant_id');
    }

    /**
     * Get stocks for this variant (one per warehouse).
     * PHASE 4 FIX: Corrected foreign key from 'product_variant_id' to 'variant_id'
     * to match the actual stocks table schema.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(\App\Modules\InventoryWarehouse\Models\Stock::class, 'variant_id');
    }

    /**
     * Get the primary stock record (first warehouse).
     * PHASE 4 FIX: Corrected foreign key.
     */
    public function stock(): HasOne
    {
        return $this->hasOne(\App\Modules\InventoryWarehouse\Models\Stock::class, 'variant_id');
    }

    /**
     * Get price history for this variant
     */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class, 'variant_id');
    }

    /**
     * Get order items for this variant.
     * PHASE 4 FIX: Added missing relation used in ProductController::destroy checks.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(\App\Modules\OrdersOperations\Models\OrderItem::class, 'variant_id');
    }

    /**
     * Get available quantity (total - reserved)
     */
    public function getAvailableQuantityAttribute()
    {
        $stock = $this->stock;
        return $stock ? $stock->available_quantity : 0;
    }

    /**
     * Get reserved quantity
     */
    public function getReservedQuantityAttribute()
    {
        $stock = $this->stock;
        return $stock ? $stock->reserved_quantity : 0;
    }

    /**
     * Get total quantity
     */
    public function getTotalQuantityAttribute()
    {
        $stock = $this->stock;
        return $stock ? ($stock->available_quantity + $stock->reserved_quantity) : 0;
    }

    /**
     * Get profit margin accessor
     */
    public function getProfitMarginAttribute(): float
    {
        $sellingPrice = $this->selling_price ?: $this->product->selling_price;
        $costPrice = $this->cost_price ?: $this->product->cost_price;
        return $sellingPrice - $costPrice;
    }
}
