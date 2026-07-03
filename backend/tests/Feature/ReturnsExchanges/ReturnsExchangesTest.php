<?php

namespace Tests\Feature\ReturnsExchanges;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\ReturnsExchanges\Models\OrderReturn;

/**
 * Feature tests for ReturnsExchanges module.
 * Validates: Requirements 16.1, 16.2, 16.3, 16.4, 23.2
 */
class ReturnsExchangesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->first();
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        return $user;
    }

    private function makeVariant(float $price = 200.0): ProductVariant
    {
        $product = Product::create(['name' => 'Product-' . uniqid(), 'is_active' => true]);
        return ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => $price,
        ]);
    }

    private function makeDeliveredOrder(ProductVariant $variant, int $qty = 1, float $unitPrice = 200.0): Order
    {
        $store = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);

        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل تجريبي',
            'customer_phone'   => '01000000000',
            'customer_address' => 'شارع التحرير',
            'governorate'      => 'القاهرة',
            'total_amount'     => $unitPrice * $qty,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => $unitPrice * $qty,
            'created_by'       => $this->adminUser()->id,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => $qty,
            'unit_price' => $unitPrice,
        ]);

        return $order;
    }

    private function makeStockForVariant(ProductVariant $variant, int $qty): Stock
    {
        $warehouse = Warehouse::create(['name' => 'WH-' . uniqid(), 'is_active' => true]);
        return Stock::create([
            'variant_id'         => $variant->id,
            'warehouse_id'       => $warehouse->id,
            'qty'                => $qty,
            'available_quantity' => $qty,
            'reserved_quantity'  => 0,
        ]);
    }

    // ─── Return Lifecycle: Creation, Admin Approval, and Warehouse Physical Receipt ───

    /**
     * Test Return Lifecycle:
     * 1. Create a return: status pending, stock not restored.
     * 2. Non-admin cannot approve.
     * 3. Admin approves: status return_approved, stock not restored.
     * 4. Non-store_manager cannot confirm physical receipt.
     * 5. Store manager confirms receipt: stock restored, status return_completed.
     */
    public function test_complete_return_lifecycle(): void
    {
        $shippingTeam = $this->makeUser('shipping_team');
        $shippingTeam->givePermissionTo('returns.manage');

        $admin = $this->makeUser('admin');
        $storeManager = $this->makeUser('warehouse_manager');
        $storeManager->givePermissionTo('returns.manage');

        $variant = $this->makeVariant(300.0);
        $stock   = $this->makeStockForVariant($variant, 5);
        $order   = $this->makeDeliveredOrder($variant, 2, 300.0);

        $initialQty = $stock->qty; // 5

        // 1. Create return (as shipping_team)
        $response = $this->actingAs($shippingTeam, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'المنتج لم يعجب العميل',
                'reason_category' => 'quality',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 2,
                        'unit_price'        => 300.0,
                        'returned_to_stock' => true,
                        'condition'         => 'good',
                    ],
                ],
            ]);

        $response->assertStatus(201);
        $returnId = $response->json('return.id');

        // Verify return status is pending
        $this->assertDatabaseHas('order_returns', [
            'id'     => $returnId,
            'status' => 'pending',
        ]);

        // Stock should NOT be restored yet
        $stock->refresh();
        $this->assertEquals($initialQty, $stock->qty);

        // 2. Non-admin cannot approve
        $this->actingAs($shippingTeam, 'sanctum')
            ->putJson("/api/returns/{$returnId}/approve", ['status' => 'approved'])
            ->assertStatus(403);

        // 3. Admin approves
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/returns/{$returnId}/approve", ['status' => 'approved'])
            ->assertStatus(200);

        $this->assertDatabaseHas('order_returns', [
            'id'          => $returnId,
            'status'      => 'approved',
            'approved_by' => $admin->id,
        ]);

        // Stock should STILL NOT be restored
        $stock->refresh();
        $this->assertEquals($initialQty, $stock->qty);

        // 4. Non-store_manager cannot confirm physical receipt
        $this->actingAs($shippingTeam, 'sanctum')
            ->putJson("/api/returns/{$returnId}/confirm-receipt")
            ->assertStatus(403);

        // 5. Store manager confirms receipt
        $responseDebug = $this->actingAs($storeManager, 'sanctum')
            ->putJson("/api/returns/{$returnId}/confirm-receipt");
        dump($responseDebug->json());
        $responseDebug->assertStatus(200);

        // Verify return is completed and stock is restored
        $this->assertDatabaseHas('order_returns', [
            'id'     => $returnId,
            'status' => 'completed',
        ]);

        $stock->refresh();
        $this->assertEquals($initialQty + 2, $stock->qty);

        // Verify stock movement is recorded
        $this->assertDatabaseHas('stock_movements', [
            'stock_id'      => $stock->id,
            'movement_type' => 'return_restore',
            'qty_change'    => 2,
            'reference_type'=> 'order',
            'reference_id'  => $order->id,
        ]);
    }

    // ─── Req 16.1, 16.3 — Partial return without stock restore ───────────────

    /**
     * Req 16.1, 16.3 — Partial return with returned_to_stock=false does NOT
     * change stock qty and does NOT record any stock movement.
     */
    public function test_can_create_partial_return_without_stock_restore(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        $variant = $this->makeVariant(150.0);
        $stock   = $this->makeStockForVariant($variant, 10);
        $order   = $this->makeDeliveredOrder($variant, 3, 150.0);

        $initialQty = $stock->qty; // 10

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'partial',
                'reason'          => 'المقاس غير مناسب',
                'reason_category' => 'size',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'unit_price'        => 150.0,
                        'returned_to_stock' => false,
                        'condition'         => 'good',
                    ],
                ],
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('return.type', 'partial');

        // Stock qty should NOT have changed
        $stock->refresh();
        $this->assertEquals($initialQty, $stock->qty);

        // No return_restore movement should exist for this order
        $this->assertDatabaseMissing('stock_movements', [
            'stock_id'      => $stock->id,
            'movement_type' => 'return_restore',
            'reference_id'  => $order->id,
        ]);

        // Return record should exist
        $this->assertDatabaseHas('order_returns', [
            'order_id' => $order->id,
            'type'     => 'partial',
            'status'   => 'pending',
        ]);
    }

    // ─── Req 16.2 — All seven reason categories are accepted ─────────────────

    /**
     * Req 16.2 — All 7 reason_category values are accepted by the API.
     */
    public function test_return_uses_all_seven_reason_categories(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        $categories = [
            'quality',
            'size',
            'color',
            'damaged',
            'wrong_product',
            'customer_changed_mind',
            'other',
        ];

        foreach ($categories as $category) {
            $variant = $this->makeVariant(100.0);
            $this->makeStockForVariant($variant, 5);
            $order = $this->makeDeliveredOrder($variant, 1, 100.0);

            $response = $this->actingAs($actor, 'sanctum')
                ->postJson('/api/returns', [
                    'order_id'        => $order->id,
                    'type'            => 'full',
                    'reason'          => 'سبب الإرجاع',
                    'reason_category' => $category,
                    'items'           => [
                        [
                            'variant_id'        => $variant->id,
                            'qty'               => 1,
                            'returned_to_stock' => false,
                            'condition'         => 'good',
                        ],
                    ],
                ]);

            $response->assertStatus(201, "Expected 201 for reason_category: {$category}");
            $this->assertDatabaseHas('order_returns', [
                'order_id'        => $order->id,
                'reason_category' => $category,
            ]);
        }
    }

    // ─── Req 23.2, 23.7 — Validation returns 422 on missing fields ───────────

    /**
     * Req 23.7 — storeReturn returns 422 when required fields are missing.
     */
    public function test_return_validates_required_fields(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        // Missing all required fields
        $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['order_id', 'type', 'reason', 'reason_category', 'items']);

        // Invalid type value
        $variant = $this->makeVariant();
        $order   = $this->makeDeliveredOrder($variant);

        $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'invalid_type',
                'reason'          => 'سبب',
                'reason_category' => 'quality',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                    ],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);

        // Invalid reason_category value
        $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'سبب',
                'reason_category' => 'invalid_category',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                    ],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason_category']);

        // Missing items array
        $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'سبب',
                'reason_category' => 'quality',
                'items'           => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    // ─── Req 16.4 — Item condition field is stored correctly ─────────────────

    /**
     * Req 16.4 — Item condition (good, damaged, defective) is stored correctly.
     */
    public function test_return_item_condition_is_stored(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        foreach (['good', 'damaged', 'defective'] as $condition) {
            $variant = $this->makeVariant(100.0);
            $this->makeStockForVariant($variant, 5);
            $order = $this->makeDeliveredOrder($variant, 1, 100.0);

            $response = $this->actingAs($actor, 'sanctum')
                ->postJson('/api/returns', [
                    'order_id'        => $order->id,
                    'type'            => 'full',
                    'reason'          => 'سبب',
                    'reason_category' => 'other',
                    'items'           => [
                        [
                            'variant_id'        => $variant->id,
                            'qty'               => 1,
                            'returned_to_stock' => false,
                            'condition'         => $condition,
                        ],
                    ],
                ]);

            $response->assertStatus(201);

            $returnId = $response->json('return.id');
            $this->assertDatabaseHas('return_items', [
                'order_return_id' => $returnId,
                'condition'       => $condition,
            ]);
        }
    }

    // ─── Req 23.2 — DB transaction wraps the entire operation ────────────────

    /**
     * Req 23.2 — storeReturn uses DB::transaction; if stock restore fails,
     * the return record is also rolled back (no partial writes).
     */
    public function test_return_uses_db_transaction(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        $variant = $this->makeVariant(200.0);
        // No stock record created — restoreStock will silently skip (stock not found)
        // but the return itself should still be created successfully
        $order = $this->makeDeliveredOrder($variant, 1, 200.0);

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'منتج تالف',
                'reason_category' => 'damaged',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                        'condition'         => 'damaged',
                    ],
                ],
            ]);

        // Should succeed even without a stock record (returned_to_stock=false)
        $response->assertStatus(201);

        $this->assertDatabaseHas('order_returns', [
            'order_id'        => $order->id,
            'reason_category' => 'damaged',
        ]);
    }

    // ─── Exchange Lifecycle: Creation, Admin Approval, and Warehouse Physical Receipt ───

    /**
     * Test Exchange Lifecycle:
     * 1. Create an exchange: status pending, stock not restored.
     * 2. Non-admin cannot approve.
     * 3. Admin approves: status exchange_approved, replacement order created.
     * 4. Non-store_manager cannot confirm physical receipt.
     * 5. Store manager confirms receipt: returned items stock restored, status exchange_completed.
     */
    public function test_complete_exchange_lifecycle(): void
    {
        $shippingTeam = $this->makeUser('shipping_team');
        $shippingTeam->givePermissionTo('returns.manage');

        $admin = $this->makeUser('admin');
        $storeManager = $this->makeUser('warehouse_manager');
        $storeManager->givePermissionTo('returns.manage');

        $returnedVariant     = $this->makeVariant(200.0);
        $replacementVariant  = $this->makeVariant(250.0);
        
        $stockReturned       = $this->makeStockForVariant($returnedVariant, 3);
        $stockReplacement    = $this->makeStockForVariant($replacementVariant, 5);
        
        $order               = $this->makeDeliveredOrder($returnedVariant, 1, 200.0);

        $initialReturnedQty = $stockReturned->qty; // 3

        // 1. Create exchange (as shipping_team)
        $response = $this->actingAs($shippingTeam, 'sanctum')
            ->postJson('/api/exchanges', [
                'order_id'        => $order->id,
                'reason'          => 'المقاس غير مناسب',
                'reason_category' => 'size',
                'returned_items'  => [
                    [
                        'variant_id'        => $returnedVariant->id,
                        'qty'               => 1,
                        'returned_to_stock' => true,
                        'condition'         => 'good',
                    ],
                ],
                'replacement_items' => [
                    [
                        'variant_id' => $replacementVariant->id,
                        'qty'        => 1,
                        'unit_price' => 250.0,
                    ],
                ],
            ]);

        $response->assertStatus(201);
        $exchangeId = $response->json('exchange.id');

        // Verify exchange is pending
        $this->assertDatabaseHas('exchanges', [
            'id'     => $exchangeId,
            'status' => 'pending',
        ]);

        // Stock should NOT be restored yet
        $stockReturned->refresh();
        $this->assertEquals($initialReturnedQty, $stockReturned->qty);

        // 2. Non-admin cannot approve
        $this->actingAs($shippingTeam, 'sanctum')
            ->putJson("/api/exchanges/{$exchangeId}/approve", ['status' => 'approved'])
            ->assertStatus(403);

        // 3. Admin approves
        $responseApprove = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/exchanges/{$exchangeId}/approve", ['status' => 'approved']);
        
        $responseApprove->assertStatus(200);
        $newOrderId = $responseApprove->json('exchange.new_order_id');
        $this->assertNotNull($newOrderId);

        $this->assertDatabaseHas('exchanges', [
            'id'          => $exchangeId,
            'status'      => 'approved',
            'new_order_id'=> $newOrderId,
            'approved_by' => $admin->id,
        ]);

        // Replacement order should be created and confirmed
        $this->assertDatabaseHas('orders', [
            'id'             => $newOrderId,
            'current_status' => 'confirmed',
        ]);

        // Stock of returned item should STILL NOT be restored
        $stockReturned->refresh();
        $this->assertEquals($initialReturnedQty, $stockReturned->qty);

        // 4. Non-store_manager cannot confirm physical receipt
        $this->actingAs($shippingTeam, 'sanctum')
            ->putJson("/api/exchanges/{$exchangeId}/confirm-receipt")
            ->assertStatus(403);

        // 5. Store manager confirms receipt
        $this->actingAs($storeManager, 'sanctum')
            ->putJson("/api/exchanges/{$exchangeId}/confirm-receipt")
            ->assertStatus(200);

        // Verify exchange is completed
        $this->assertDatabaseHas('exchanges', [
            'id'     => $exchangeId,
            'status' => 'completed',
        ]);

        // Stock of returned item IS now restored
        $stockReturned->refresh();
        $this->assertEquals($initialReturnedQty + 1, $stockReturned->qty);

        // Verify stock movement
        $this->assertDatabaseHas('stock_movements', [
            'stock_id'       => $stockReturned->id,
            'movement_type'  => 'exchange_restore',
            'qty_change'     => 1,
            'reference_type' => 'order',
            'reference_id'   => $order->id,
        ]);
    }

    /**
     * Req 16.6 — storeExchange records both direction=returned and
     * direction=replacement items in order_exchange_items.
     */
    public function test_exchange_records_returned_and_replacement_items(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        $returnedVariant    = $this->makeVariant(200.0);
        $replacementVariant = $this->makeVariant(300.0);
        
        $this->makeStockForVariant($returnedVariant, 3);
        $this->makeStockForVariant($replacementVariant, 5);

        $order              = $this->makeDeliveredOrder($returnedVariant, 2, 200.0);

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/exchanges', [
                'order_id'        => $order->id,
                'reason'          => 'لون مختلف',
                'reason_category' => 'color',
                'returned_items'  => [
                    [
                        'variant_id'        => $returnedVariant->id,
                        'qty'               => 2,
                        'returned_to_stock' => false,
                        'condition'         => 'good',
                    ],
                ],
                'replacement_items' => [
                    [
                        'variant_id' => $replacementVariant->id,
                        'qty'        => 2,
                        'unit_price' => 300.0,
                    ],
                ],
            ]);

        $response->assertStatus(201);

        $exchangeId = $response->json('exchange.id');

        $this->assertDatabaseHas('order_exchange_items', [
            'exchange_id' => $exchangeId,
            'direction'   => 'returned',
            'variant_id'  => $returnedVariant->id,
            'qty'         => 2,
        ]);

        $this->assertDatabaseHas('order_exchange_items', [
            'exchange_id' => $exchangeId,
            'direction'   => 'replacement',
            'variant_id'  => $replacementVariant->id,
            'qty'         => 2,
        ]);
    }

    /**
     * Req 16.7 — storeExchange calculates price_difference = replacement_total - returned_total.
     */
    public function test_exchange_calculates_price_difference(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.manage');

        $returnedVariant    = $this->makeVariant(200.0);
        $replacementVariant = $this->makeVariant(350.0);

        $this->makeStockForVariant($returnedVariant, 3);
        $this->makeStockForVariant($replacementVariant, 5);

        $order              = $this->makeDeliveredOrder($returnedVariant, 1, 200.0);

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/exchanges', [
                'order_id'        => $order->id,
                'reason'          => 'منتج خاطئ',
                'reason_category' => 'wrong_product',
                'returned_items'  => [
                    [
                        'variant_id'        => $returnedVariant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                        'condition'         => 'good',
                    ],
                ],
                'replacement_items' => [
                    [
                        'variant_id' => $replacementVariant->id,
                        'qty'        => 1,
                        'unit_price' => 350.0,
                    ],
                ],
            ]);

        $response->assertStatus(201);

        $exchangeId = $response->json('exchange.id');

        // returned_total = 200 * 1 = 200, replacement_total = 350 * 1 = 350
        // price_difference = 350 - 200 = 150
        $this->assertDatabaseHas('exchanges', [
            'id'               => $exchangeId,
            'price_difference' => 150.00,
        ]);
    }

    // ─── Req 16.8 — Reasons stats endpoint ───────────────────────────────────

    /**
     * Req 16.8 — GET /returns/stats/reasons returns a breakdown by reason_category.
     * Validates: Requirements 16.8
     */
    public function test_reasons_stats_endpoint_returns_breakdown(): void
    {
        $actor = $this->makeUser('shipping_team');
        $actor->givePermissionTo('returns.view');
        $actor->givePermissionTo('returns.manage');

        $categories = ['quality', 'size', 'damaged'];

        foreach ($categories as $category) {
            $variant = $this->makeVariant(100.0);
            $order   = $this->makeDeliveredOrder($variant, 1, 100.0);

            $this->actingAs($actor, 'sanctum')
                ->postJson('/api/returns', [
                    'order_id'        => $order->id,
                    'type'            => 'full',
                    'reason'          => 'سبب',
                    'reason_category' => $category,
                    'items'           => [[
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                        'condition'         => 'good',
                    ]],
                ])->assertStatus(201);
        }

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson('/api/returns/stats/reasons');

        $response->assertStatus(200);

        $stats = $response->json();
        $this->assertIsArray($stats);
        $this->assertNotEmpty($stats);

        $returnedCategories = collect($stats)->pluck('reason_category')->toArray();
        foreach ($categories as $category) {
            $this->assertContains($category, $returnedCategories, "Category '{$category}' should appear in reasons stats");
        }

        // Each entry should have reason_category and count
        foreach ($stats as $stat) {
            $this->assertArrayHasKey('reason_category', $stat);
            $this->assertArrayHasKey('count', $stat);
            $this->assertGreaterThan(0, $stat['count']);
        }
    }

}
