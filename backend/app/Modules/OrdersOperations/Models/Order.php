<?php

namespace App\Modules\OrdersOperations\Models;

use App\Models\User;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\Foundation\StoresIntegrations\Scopes\StoreScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\OrderFactory::new();
    }
    // Order statuses
    const STATUS_NEW = 'new';
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_PREPARING = 'preparing';
    const STATUS_READY_TO_SHIP = 'ready_to_ship';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_RETURNED = 'returned';

    // Order sources
    const SOURCE_MANUAL = 'manual';
    const SOURCE_MESSAGE = 'message';
    const SOURCE_STORE = 'store';
    const SOURCE_EASY_ORDER = 'easy_order';

    protected $fillable = [
        'order_number',
        'store_id',
        'source',
        'customer_id',
        'current_status',
        'current_owner_id',
        'assigned_at',
        'customer_name',
        'customer_phone',
        'customer_address',
        'governorate',
        'region',
        'total_amount',
        'discount_amount',
        'deposit_amount',
        'shipping_cost',
        'remaining_amount',
        'preparation_deadline',
        'auto_return_at',
        'preparation_alert_sent',
        'shipping_company_id',
        'delegate_id',
        'shipment_id',
        'created_by',
        'updated_by',
        'customer_phones',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'preparation_deadline' => 'datetime',
        'auto_return_at' => 'datetime',
        'preparation_alert_sent' => 'boolean',
        'customer_phones' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'collection_status',
        'financial_status',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new StoreScope());

        // Auto-generate order number if not provided
        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber($order->store_id);
            }

            // Set default status
            if (empty($order->current_status)) {
                $order->current_status = self::STATUS_NEW;
            }

            // Set default source
            if (empty($order->source)) {
                $order->source = self::SOURCE_MANUAL;
            }
        });

        // Log status changes and sync to WooCommerce
        static::updated(function ($order) {
            if ($order->wasChanged('current_status')) {
                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => $order->getOriginal('current_status'),
                    'to_status' => $order->current_status,
                    'changed_by' => auth()->id() ?? null,
                    'notes' => null,
                ]);

                // Sync status to WooCommerce if order is from WooCommerce
                if ($order->source === 'woocommerce' && $order->store) {
                    try {
                        $store = $order->store;
                        
                        // Check if WooCommerce is configured
                        if ($store->woocommerce_url && $store->woocommerce_consumer_key) {
                            $service = app(\App\Modules\Foundation\StoresIntegrations\Services\WooCommerceService::class);
                            $service->updateOrderStatus($store, $order->order_number, $order->current_status);
                        }
                    } catch (\Throwable $e) {
                        \Log::warning('Failed to sync order status to WooCommerce', [
                            'order_id' => $order->id,
                            'order_number' => $order->order_number,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Generate unique order number for store
     */
    public static function generateOrderNumber(?int $storeId = null): string
    {
        $store = $storeId ? Store::find($storeId) : null;
        $slug   = $store ? trim($store->slug) : '';
        $prefix = $slug ? strtoupper(substr($slug, 0, 3)) : 'ORD';
        
        // Get the last order number for this store
        $lastOrder = static::withoutGlobalScopes()
            ->when($storeId, fn ($query) => $query->where('store_id', $storeId))
            ->where('order_number', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastOrder && preg_match('/' . $prefix . '-(\d+)/', $lastOrder->order_number, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public static function generateMessageOrderNumber(): string
    {
        $prefix = "MSG";

        $lastOrder = static::withoutGlobalScopes()
            ->where('order_number', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastOrder && preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', $lastOrder->order_number, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . $nextNumber;
    }

    public static function generateExchangeOrderNumber(self $originalOrder): string
    {
        $baseNumber = 'EXC-' . $originalOrder->order_number;
        $candidateNumber = $baseNumber;
        $suffix = 2;
        while (static::withoutGlobalScopes()->where('order_number', $candidateNumber)->exists()) {
            $candidateNumber = $baseNumber . '-' . $suffix++;
        }
        return $candidateNumber;
    }

    /**
     * Validate status transition for WooCommerce statuses.
     * All WooCommerce statuses can transition to any other status.
     */
    public function canTransitionTo(string $newStatus): bool
    {
        // All real system statuses — manual override allowed from any state
        $allStatuses = [
            'new', 'confirmed', 'duplicate', 'cancelled_before_shipping',
            'postponed_by_customer', 'on_hold', 'reserved_confirmed',
            'preparing', 'ready_for_shipping', 'shipment_created',
            'shipped', 'out_for_delivery', 'delivered',
            'exchange', 'refund', 'exchanged', 'refunded',
            'returned', 'not_delivered_return',
            'return_approved', 'return_completed', 'exchange_approved',
            'exchange_completed',
        ];

        return in_array($newStatus, $allStatuses);
    }

    /**
     * Get order items
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get order notes
     */
    public function notes()
    {
        return $this->hasMany(OrderNote::class);
    }

    /**
     * Get order follow-ups
     */
    public function followUps()
    {
        return $this->hasMany(OrderFollowUp::class);
    }

    /**
     * Get status logs
     */
    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    /**
     * Get the store
     */
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the customer
     */
    public function customer()
    {
        return $this->belongsTo(\App\Modules\CRM\Models\Customer::class);
    }

    /**
     * Get the current owner
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'current_owner_id');
    }

    /**
     * Get returns
     */
    public function returns()
    {
        return $this->hasMany(\App\Modules\ReturnsExchanges\Models\OrderReturn::class);
    }

    /**
     * Get exchanges
     */
    public function exchanges()
    {
        return $this->hasMany(\App\Modules\ReturnsExchanges\Models\OrderExchange::class);
    }

    public function exchangeSource()
    {
        return $this->hasOne(\App\Modules\ReturnsExchanges\Models\OrderExchange::class, 'new_order_id');
    }

    /**
     * Get WhatsApp message logs
     */
    public function messageLogs()
    {
        return $this->hasMany(\App\Modules\Messaging\Models\OrderMessageLog::class);
    }

    /**
     * Get collection
     */
    public function collection()
    {
        return $this->hasOne(\App\Modules\Accounting\Models\Collection::class);
    }

    /**
     * Get shipment
     */
    public function shipment()
    {
        return $this->belongsTo(\App\Modules\Shipping\Models\Shipment::class);
    }

    public function delegate()
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    public function shippingCompany()
    {
        return $this->belongsTo(\App\Modules\Shipping\Models\ShippingCompany::class, 'shipping_company_id');
    }

    /**
     * Get warehouse task
     */
    public function warehouseTask()
    {
        return $this->hasOne(\App\Modules\InventoryWarehouse\Models\WarehouseTask::class);
    }

    /**
     * Get reservations
     */
    public function reservations()
    {
        return $this->hasMany(\App\Modules\InventoryWarehouse\Models\Reservation::class);
    }

    /**
     * Calculate order total
     */
    public function calculateTotal(): float
    {
        $itemsTotal = $this->items->sum(function ($item) {
            return $item->qty * $item->unit_price;
        });

        return $itemsTotal - $this->discount_amount;
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('current_status', $status);
    }

    /**
     * Scope to filter by source
     */
    public function scopeBySource($query, $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Scope to filter by owner
     */
    public function scopeByOwner($query, $ownerId)
    {
        return $query->where('current_owner_id', $ownerId);
    }

    public function getCollectionStatusAttribute()
    {
        if ($this->relationLoaded('collection')) {
            return $this->collection ? 'collected' : 'not_collected';
        }

        return $this->collection()->exists() ? 'collected' : 'not_collected';
    }

    public function getFinancialStatusAttribute()
    {
        if ($this->relationLoaded('collection') && $this->collection) {
            return $this->collection->financial_status;
        }

        $col = $this->collection()->first(['financial_status']);
        return $col ? $col->financial_status : 'uncollected';
    }
}
