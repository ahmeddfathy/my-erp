<?php

namespace App\Modules\Foundation\StoresIntegrations\Services;

use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\CRM\Models\Customer;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class WooCommerceService
{
    private function http(Store $store)
    {
        $url = rtrim($store->woocommerce_url, '/');
        $key = $store->woocommerce_consumer_key;
        $secret = $store->woocommerce_consumer_secret;

        if (!$url || !$key || !$secret) {
            throw new \Exception('WooCommerce credentials not configured for this store.');
        }

        return Http::withBasicAuth($key, $secret)
            ->baseUrl("{$url}/wp-json/wc/v3")
            ->timeout(60);
    }

    public function testConnection(Store $store): array
    {
        try {
            $response = $this->http($store)->get('/system_status');

            if ($response->successful()) {
                $store->update(['is_woocommerce_linked' => true]);
                
                return [
                    'connected' => true,
                    'message' => 'WooCommerce connection successful',
                    'version' => $response->json('environment.version') ?? 'Unknown',
                ];
            }

            return [
                'connected' => false,
                'message' => 'Connection failed: ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'connected' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    public function syncProducts(Store $store, int $page = 1): array
    {
        $response = $this->http($store)->get('/products', [
            'page' => $page,
            'per_page' => 100,
        ]);

        if (!$response->successful()) {
            throw new \Exception("WooCommerce API error: " . $response->body());
        }

        $products = $response->json();
        $synced = 0;

        DB::beginTransaction();
        try {
            foreach ($products as $wcProduct) {
                $product = Product::updateOrCreate(
                    ['sku' => $wcProduct['sku'] ?: 'WC-' . $wcProduct['id']],
                    [
                        'name' => $wcProduct['name'],
                        'description' => strip_tags($wcProduct['description'] ?? ''),
                        'is_active' => $wcProduct['status'] === 'publish',
                        'store_id' => $store->id,
                    ]
                );

                if ($wcProduct['type'] === 'variable' && !empty($wcProduct['variations'])) {
                    $this->syncProductVariations($store, $product, $wcProduct['id']);
                } else {
                    ProductVariant::updateOrCreate(
                        ['sku' => $wcProduct['sku'] ?: 'WC-' . $wcProduct['id']],
                        [
                            'product_id' => $product->id,
                            'selling_price' => (float) ($wcProduct['price'] ?? 0),
                            'is_active' => true,
                        ]
                    );
                }

                $synced++;
            }

            DB::commit();

            return [
                'status' => 'success',
                'synced' => $synced,
                'total' => count($products),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function syncProductVariations(Store $store, Product $product, int $wcProductId): void
    {
        $response = $this->http($store)->get("/products/{$wcProductId}/variations", [
            'per_page' => 100,
        ]);

        if (!$response->successful()) {
            return;
        }

        foreach ($response->json() as $variation) {
            ProductVariant::updateOrCreate(
                ['sku' => $variation['sku'] ?: "WC-V-{$variation['id']}"],
                [
                    'product_id' => $product->id,
                    'selling_price' => (float) ($variation['price'] ?? 0),
                    'is_active' => $variation['status'] === 'publish',
                ]
            );
        }
    }

    public function syncOrders(Store $store, int $page = 1): array
    {
        $response = $this->http($store)->get('/orders', [
            'page' => $page,
            'per_page' => 100,
            'orderby' => 'date',
            'order' => 'desc',
        ]);

        if (!$response->successful()) {
            throw new \Exception("WooCommerce API error: " . $response->body());
        }

        $orders = $response->json();
        $imported = 0;
        $updated = 0;

        foreach ($orders as $wcOrder) {
            $result = $this->upsertOrderFromWooCommerce($store, $wcOrder);
            
            if ($result['created']) {
                $imported++;
            } elseif ($result['updated']) {
                $updated++;
            }
        }

        return [
            'status' => 'success',
            'imported' => $imported,
            'updated' => $updated,
            'total' => count($orders),
        ];
    }

    public function importWebhookPayload(Store $store, array $payload): array
    {
        $result = $this->upsertOrderFromWooCommerce($store, $payload);

        return [
            'status' => 'success',
            'imported' => $result['created'] ? 1 : 0,
            'updated' => $result['updated'] ? 1 : 0,
            'order_number' => $result['order_number'],
        ];
    }

    private function upsertOrderFromWooCommerce(Store $store, array $wcOrder): array
    {
        $orderId = (string) $wcOrder['id'];
        $orderNumber = $wcOrder['number'] ?? $orderId;

        $existing = Order::where('store_id', $store->id)
            ->where('order_number', $orderNumber)
            ->first();

        $status = $this->mapWooCommerceStatus($wcOrder['status']);
        
        $firstName = $wcOrder['billing']['first_name'] ?? '';
        $lastName = $wcOrder['billing']['last_name'] ?? '';
        $fullName = trim($firstName . ' ' . $lastName) ?: 'عميل WooCommerce';
        
        $shippingCost = (float) ($wcOrder['shipping_total'] ?? 0);
        $discountAmount = (float) ($wcOrder['discount_total'] ?? 0);
        // Total from WC is grand total (products + shipping - discount). 
        // We set total_amount as products only to match the system's logic everywhere else.
        $totalAmount = (float) ($wcOrder['total'] ?? 0) - $shippingCost + $discountAmount;

        $orderData = [
            'order_number' => $orderNumber,
            'store_id' => $store->id,
            'source' => 'woocommerce',
            'current_status' => $status,
            'customer_name' => $fullName,
            'customer_phone' => $wcOrder['billing']['phone'] ?? '000',
            'customer_address' => $wcOrder['billing']['address_1'] ?? '',
            'governorate' => $wcOrder['billing']['state'] ?? '',
            'region' => $wcOrder['billing']['city'] ?? '',
            'total_amount' => $totalAmount,
            'shipping_cost' => $shippingCost,
            'discount_amount' => $discountAmount,
            'remaining_amount' => max(0, $totalAmount + $shippingCost - $discountAmount),
        ];

        DB::beginTransaction();
        try {
            if ($existing) {
                $existing->update($orderData);
                $order = $existing;
                $created = false;
                $updated = true;
            } else {
                $order = Order::create($orderData);
                $created = true;
                $updated = false;
            }

            $order->items()->delete();

            foreach (($wcOrder['line_items'] ?? []) as $item) {
                $variant = ProductVariant::where('sku', $item['sku'] ?? '')->first();

                if (!$variant) {
                    Log::warning('WooCommerce item SKU not found', [
                        'order_id' => $orderId,
                        'sku' => $item['sku'] ?? 'N/A',
                    ]);
                    continue;
                }

                $order->items()->create([
                    'variant_id' => $variant->id,
                    'qty' => (int) ($item['quantity'] ?? 1),
                    'unit_price' => (float) ($item['price'] ?? 0),
                ]);
            }

            $phone = trim($wcOrder['billing']['phone'] ?? '');
            if ($phone && $phone !== '000') {
                try {
                    $customer = Customer::lockForUpdate()->firstOrCreate(
                        ['phone_number' => $phone],
                        [
                            'name' => $fullName,
                            'address' => $orderData['customer_address'],
                            'governorate' => $orderData['governorate'],
                            'store_id' => $store->id,
                            'created_by' => null,
                        ]
                    );

                    $order->update(['customer_id' => $customer->id]);

                    if ($created) {
                        $customer->increment('total_orders');
                        $customer->increment('total_spent', $orderData['total_amount']);
                        $customer->update(['last_order_at' => now()]);
                    }
                } catch (\Throwable $crm) {
                    Log::warning('WooCommerce CRM auto-link failed', [
                        'order_id' => $orderId,
                        'phone' => $phone,
                        'error' => $crm->getMessage(),
                    ]);
                }
            }

            DB::commit();

            return [
                'created' => $created,
                'updated' => $updated,
                'order_number' => $orderNumber,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WooCommerce order upsert failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function mapWooCommerceStatus(string $wcStatus): string
    {
        // Direct 1:1 mapping - keep WooCommerce statuses as-is
        return $wcStatus;
    }

    /**
     * Map internal status to WooCommerce status (1:1 mapping)
     */
    private function mapToWooCommerceStatus(string $internalStatus): string
    {
        // Direct 1:1 mapping - no conversion needed
        return $internalStatus;
    }

    /**
     * Update order status in WooCommerce
     */
    public function updateOrderStatus(Store $store, string $orderNumber, string $newStatus): array
    {
        try {
            // Get WooCommerce order ID from order number
            $response = $this->http($store)->get('/orders', [
                'number' => $orderNumber,
                'per_page' => 1,
            ]);

            if (!$response->successful() || empty($response->json())) {
                return [
                    'success' => false,
                    'message' => 'Order not found in WooCommerce',
                ];
            }

            $wcOrder = $response->json()[0];
            $wcOrderId = $wcOrder['id'];
            $wcStatus = $this->mapToWooCommerceStatus($newStatus);

            // Update status in WooCommerce
            $updateResponse = $this->http($store)->put("/orders/{$wcOrderId}", [
                'status' => $wcStatus,
            ]);

            if ($updateResponse->successful()) {
                Log::info('WooCommerce order status updated', [
                    'order_number' => $orderNumber,
                    'wc_order_id' => $wcOrderId,
                    'internal_status' => $newStatus,
                    'wc_status' => $wcStatus,
                ]);

                return [
                    'success' => true,
                    'message' => 'Status updated in WooCommerce',
                    'wc_status' => $wcStatus,
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to update WooCommerce: ' . $updateResponse->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('WooCommerce status update failed', [
                'order_number' => $orderNumber,
                'status' => $newStatus,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }
}
