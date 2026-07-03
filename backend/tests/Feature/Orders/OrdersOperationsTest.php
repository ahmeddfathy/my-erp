<?php

namespace Tests\Feature\Orders;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\Notifications\Models\InternalNotification;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\OrdersOperations\Models\OrderStatusLog;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\InventoryWarehouse\Models\WarehouseTask;

/**
 * Feature tests for OrdersOperations module.
 * Validates: Requirements 9.1, 9.2, 9.3, 9.4, 9.5, 9.6, 9.7, 10.8, 12.4, 23.4
 */
class OrdersOperationsTest extends TestCase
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

    private function makeStore(): Store
    {
        return Store::create(['name' => 'Test Store ' . uniqid(), 'is_active' => true]);
    }

    private function makeVariant(float $price = 100.0): ProductVariant
    {
        $product = Product::create(['name' => 'Product ' . uniqid(), 'is_active' => true]);
        return ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => $price,
        ]);
    }

    private function makeWarehouseWithStock(ProductVariant $variant, int $qty): Warehouse
    {
        $warehouse = Warehouse::create(['name' => 'WH-' . uniqid(), 'is_active' => true]);
        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => $qty,
        ]);
        return $warehouse;
    }

    private function makeOrder(array $overrides = []): Order
    {
        $store   = $this->makeStore();
        $variant = $this->makeVariant(150.0);

        $order = Order::create(array_merge([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'customer_name'    => 'عميل تجريبي',
            'customer_phone'   => '01000000000',
            'customer_address' => 'شارع التحرير',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ], $overrides));

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 2,
            'unit_price' => 150.0,
        ]);

        return $order;
    }

    // ─── 7.1: إنشاء الأوردرات اليدوية ────────────────────────────────────────

    /** Req 9.1 — create manual order with all required fields */
    public function test_create_manual_order_with_all_required_fields(): void
    {
        $store   = $this->makeStore();
        $variant = $this->makeVariant(200.0);
        $creator = $this->makeUser('moderation');

        $response = $this->actingAs($creator, 'sanctum')
            ->postJson('/api/orders', [
                'store_id'         => $store->id,
                'customer_name'    => 'أحمد محمد',
                'customer_phone'   => '01012345678',
                'customer_address' => '15 شارع النيل، المعادي',
                'governorate'      => 'القاهرة',
                'region'           => 'المعادي',
                'discount_amount'  => 50,
                'deposit_amount'   => 100,
                'shipping_cost'    => 35,
                'items'            => [
                    ['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 200],
                ],
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('order.customer_name', 'أحمد محمد')
                 ->assertJsonPath('order.customer_phone', '01012345678')
                 ->assertJsonPath('order.governorate', 'القاهرة')
                 ->assertJsonPath('order.region', 'المعادي')
                 ->assertJsonPath('order.shipping_cost', '35.00')
                 ->assertJsonPath('order.source', 'message')
                 ->assertJsonPath('order.current_status', 'new');

        $this->assertMatchesRegularExpression('/^MSG-\d{2}-\d{4}$/', $response->json('order.order_number'));

        $this->assertDatabaseHas('orders', [
            'customer_name'  => 'أحمد محمد',
            'customer_phone' => '01012345678',
            'store_id'       => $store->id,
            'source'         => 'message',
            'shipping_cost'  => 35,
        ]);
    }

    /** Req 9.1 — create order fails without required customer fields */
    public function test_create_order_fails_without_required_fields(): void
    {
        $creator = $this->makeUser('moderation');

        $this->actingAs($creator, 'sanctum')
            ->postJson('/api/orders', [
                'store_id' => $this->makeStore()->id,
                // missing customer_name, customer_phone, customer_address, governorate, items
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name', 'customer_phone', 'customer_address', 'governorate', 'items']);
    }

    /** Req 9.7 — remaining_amount = total_amount + shipping_cost - discount_amount - deposit_amount */
    public function test_remaining_amount_calculated_correctly(): void
    {
        $store   = $this->makeStore();
        $variant = $this->makeVariant(300.0);
        $creator = $this->makeUser('moderation');

        $response = $this->actingAs($creator, 'sanctum')
            ->postJson('/api/orders', [
                'store_id'         => $store->id,
                'customer_name'    => 'فاطمة علي',
                'customer_phone'   => '01098765432',
                'customer_address' => 'شارع الهرم',
                'governorate'      => 'الجيزة',
                'discount_amount'  => 100,
                'deposit_amount'   => 200,
                'shipping_cost'    => 40,
                'items'            => [
                    ['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 300],
                ],
            ]);

        $response->assertStatus(201);

        // total = 600, shipping = 40, discount = 100, deposit = 200 → remaining = 340
        $this->assertEquals(600.0, $response->json('order.total_amount'));
        $this->assertEquals(100.0, $response->json('order.discount_amount'));
        $this->assertEquals(200.0, $response->json('order.deposit_amount'));
        $this->assertEquals(40.0, $response->json('order.shipping_cost'));
        $this->assertEquals(340.0, $response->json('order.remaining_amount'));
    }

    /** Req 9.7 — remaining_amount never goes below zero */
    public function test_remaining_amount_never_negative(): void
    {
        $store   = $this->makeStore();
        $variant = $this->makeVariant(100.0);
        $creator = $this->makeUser('moderation');

        $response = $this->actingAs($creator, 'sanctum')
            ->postJson('/api/orders', [
                'store_id'         => $store->id,
                'customer_name'    => 'خالد سعيد',
                'customer_phone'   => '01111111111',
                'customer_address' => 'شارع الجمهورية',
                'governorate'      => 'الإسكندرية',
                'discount_amount'  => 200,  // discount > total
                'deposit_amount'   => 0,
                'items'            => [
                    ['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100],
                ],
            ]);

        $response->assertStatus(201);
        $this->assertEquals(0.0, $response->json('order.remaining_amount'));
    }

    /** Req 9.2 — new_order notification sent to all admin users on creation */
    public function test_new_order_notification_sent_to_admins(): void
    {
        $store      = $this->makeStore();
        $variant    = $this->makeVariant(150.0);
        $creator    = $this->makeUser('moderation');
        $admin      = $this->adminUser();

        $this->actingAs($creator, 'sanctum')
            ->postJson('/api/orders', [
                'store_id'         => $store->id,
                'customer_name'    => 'مريم حسن',
                'customer_phone'   => '01222222222',
                'customer_address' => 'شارع الأزهر',
                'governorate'      => 'القاهرة',
                'items'            => [
                    ['variant_id' => $variant->id, 'qty' => 1],
                ],
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $admin->id,
            'type'    => 'new_order',
        ]);
    }

    /** Req 23.4 — orders index returns paginated response */
    public function test_orders_index_returns_paginated_response(): void
    {
        $this->makeOrder();
        $this->makeOrder();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/orders');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);

        $this->assertGreaterThanOrEqual(2, $response->json('total'));
    }

    /** Regression: /orders/{order} must resolve by internal id before any displayed number. */
    public function test_order_show_prefers_internal_id_when_order_number_collides(): void
    {
        $oldOrder = $this->makeOrder([
            'order_number' => '2',
            'current_status' => 'returned',
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);

        $currentOrder = $this->makeOrder([
            'order_number' => 'ORD-CURRENT-ID-2',
            'current_status' => 'new',
        ]);

        $this->assertSame(1, $oldOrder->id);
        $this->assertSame(2, $currentOrder->id);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/orders/2');

        $response->assertStatus(200)
            ->assertJsonPath('id', $currentOrder->id)
            ->assertJsonPath('order_number', 'ORD-CURRENT-ID-2');
    }

    /** Req 23.4 â€” orders index supports filtering by status */
    public function test_orders_index_filters_by_status(): void
    {
        $this->makeOrder(['current_status' => 'new']);
        $this->makeOrder(['current_status' => 'confirmed']);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        foreach ($response->json('data') as $order) {
            $this->assertEquals('confirmed', $order['current_status']);
        }
    }

    // ─── 7.2: توزيع الأوردرات ────────────────────────────────────────────────

    /** Req 9.3 — unassigned orders list returns only unassigned orders */
    public function test_unassigned_orders_returns_only_unassigned(): void
    {
        $admin      = $this->adminUser();
        $member     = $this->makeUser('confirmation');

        $unassigned = $this->makeOrder(['current_owner_id' => null, 'current_status' => 'new']);
        $assigned   = $this->makeOrder(['current_owner_id' => $member->id, 'current_status' => 'new']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/team-operations/unassigned-orders');

        $response->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertContains($unassigned->id, $ids);
        $this->assertNotContains($assigned->id, $ids);
    }

    /** Req 9.4 — bulk assign multiple orders to one user */
    public function test_bulk_assign_multiple_orders_to_user(): void
    {
        $admin      = $this->adminUser();
        $member     = $this->makeUser('confirmation');

        $order1 = $this->makeOrder(['current_owner_id' => null]);
        $order2 = $this->makeOrder(['current_owner_id' => null]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/team-operations/assign', [
                'order_ids' => [$order1->id, $order2->id],
                'user_id'   => $member->id,
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Orders assigned successfully.');

        $this->assertDatabaseHas('orders', ['id' => $order1->id, 'current_owner_id' => $member->id]);
        $this->assertDatabaseHas('orders', ['id' => $order2->id, 'current_owner_id' => $member->id]);
    }

    /** Req 9.5 — order_assigned notification sent to assigned user on bulk assign */
    public function test_order_assigned_notification_sent_on_bulk_assign(): void
    {
        $admin      = $this->adminUser();
        $member     = $this->makeUser('confirmation');

        $order = $this->makeOrder(['current_owner_id' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/team-operations/assign', [
                'order_ids' => [$order->id],
                'user_id'   => $member->id,
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $member->id,
            'type'    => 'order_assigned',
        ]);
    }

    /** Req 9.5 — order_assigned notification sent on single order assign */
    public function test_order_assigned_notification_sent_on_single_assign(): void
    {
        $admin      = $this->adminUser();
        $member     = $this->makeUser('confirmation');

        $order = $this->makeOrder(['current_owner_id' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/orders/{$order->id}/assign", [
                'user_id' => $member->id,
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $member->id,
            'type'    => 'order_assigned',
        ]);
    }

    // ─── 7.3: تعديل الأوردر ──────────────────────────────────────────────────

    /** Req 9.6 — addItems adds new items and recalculates total */
    public function test_add_items_to_order_recalculates_total(): void
    {
        $admin      = $this->adminUser();
        $order      = $this->makeOrder(); // total = 300 (2 × 150)
        $newVariant = $this->makeVariant(200.0);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/orders/{$order->id}/items", [
                'items' => [
                    ['variant_id' => $newVariant->id, 'qty' => 1, 'unit_price' => 200],
                ],
            ]);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals(500.0, $order->total_amount); // 300 + 200
    }

    /** Req 9.6 — addItems merges qty if variant already exists */
    public function test_add_items_merges_existing_variant_qty(): void
    {
        $admin      = $this->adminUser();
        $order      = $this->makeOrder(); // has 1 variant with qty=2

        $existingItem = $order->items()->first();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/orders/{$order->id}/items", [
                'items' => [
                    ['variant_id' => $existingItem->variant_id, 'qty' => 3],
                ],
            ])
            ->assertStatus(200);

        $existingItem->refresh();
        $this->assertEquals(5, $existingItem->qty); // 2 + 3
    }

    /** Req 9.6 — removeItem removes item and recalculates total */
    public function test_remove_item_recalculates_total(): void
    {
        $admin      = $this->adminUser();
        $order      = $this->makeOrder(); // total = 300

        // Add a second item
        $variant2 = $this->makeVariant(100.0);
        $item2    = $order->items()->create([
            'variant_id' => $variant2->id,
            'qty'        => 1,
            'unit_price' => 100.0,
        ]);
        $order->total_amount     = 400.0;
        $order->remaining_amount = 400.0;
        $order->save();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/orders/{$order->id}/items/{$item2->id}");

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals(300.0, $order->total_amount);
    }

    /** Req 9.6 — update order discount and deposit recalculates remaining */
    public function test_update_order_discount_recalculates_remaining(): void
    {
        $admin      = $this->adminUser();
        $order      = $this->makeOrder([
            'total_amount'     => 500.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'shipping_cost'    => 30.0,
            'remaining_amount' => 530.0,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}", [
                'discount_amount' => 100,
                'deposit_amount'  => 50,
            ]);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals(100.0, $order->discount_amount);
        $this->assertEquals(50.0, $order->deposit_amount);
        $this->assertEquals(380.0, $order->remaining_amount); // 500 + 30 - 100 - 50
    }

    /** Req 9.6 — removeItem returns 403 if item doesn't belong to order */
    public function test_remove_item_returns_403_if_wrong_order(): void
    {
        $admin      = $this->adminUser();
        $order1     = $this->makeOrder();
        $order2     = $this->makeOrder();

        $itemFromOrder2 = $order2->items()->first();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/orders/{$order1->id}/items/{$itemFromOrder2->id}")
            ->assertStatus(403);
    }

    // ─── 7.4: Observer تسجيل حالات الأوردر ───────────────────────────────────

    /** Req 10.8 — status change is logged in order_status_logs */
    public function test_status_change_logged_in_order_status_logs(): void
    {
        $admin = $this->adminUser();
        $order = $this->makeOrder(['current_status' => 'new']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", [
                'status' => 'confirmed',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('order_status_logs', [
            'order_id'    => $order->id,
            'from_status' => 'new',
            'to_status'   => 'confirmed',
        ]);
    }

    /** Req 10.8 — status log records changed_by and created_at */
    public function test_status_log_records_changed_by(): void
    {
        $admin = $this->adminUser();
        $order = $this->makeOrder(['current_status' => 'new']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", [
                'status' => 'confirmed',
            ]);

        $log = OrderStatusLog::where('order_id', $order->id)->latest()->first();

        $this->assertNotNull($log);
        $this->assertEquals($admin->id, $log->changed_by);
        $this->assertNotNull($log->created_at);
        $this->assertEquals('new', $log->from_status);
        $this->assertEquals('confirmed', $log->to_status);
    }

    /** Req 12.4 — GET /api/orders/{id}/status-log returns status logs */
    public function test_status_log_endpoint_returns_logs(): void
    {
        $admin = $this->adminUser();
        $order = $this->makeOrder(['current_status' => 'new']);

        // Trigger a status change to create a log
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/orders/{$order->id}/status-log");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => ['id', 'order_id', 'from_status', 'to_status', 'changed_by', 'created_at'],
                 ]);

        $this->assertGreaterThanOrEqual(1, count($response->json()));
    }

    /** Req 10.8 — multiple status changes create multiple log entries */
    public function test_multiple_status_changes_create_multiple_logs(): void
    {
        $admin = $this->adminUser();
        $order = $this->makeOrder(['current_status' => 'new']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'preparing']);

        $logCount = OrderStatusLog::where('order_id', $order->id)->count();
        $this->assertEquals(2, $logCount);
    }

    /** Req 10.8 — no log created if status doesn't change */
    public function test_no_log_created_if_status_unchanged(): void
    {
        $admin = $this->adminUser();
        $order = $this->makeOrder(['current_status' => 'new']);

        // Update customer name only (no status change)
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}", [
                'customer_name' => 'اسم جديد',
            ]);

        $logCount = OrderStatusLog::where('order_id', $order->id)->count();
        $this->assertEquals(0, $logCount);
    }

    // ─── 8.1: التأكيد وحالة reserved_confirmed ───────────────────────────────

    /** Req 10.1 — confirmOrder with sufficient stock → confirmed + warehouse task created */
    public function test_confirm_order_with_sufficient_stock_sets_confirmed_and_creates_task(): void
    {
        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 10);

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => $confirmer->id,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        $response = $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('status', 'confirmed');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'current_status' => 'confirmed']);
        $this->assertDatabaseHas('warehouse_tasks', ['order_id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'to_status' => 'confirmed']);
    }

    /** Req 10.2 — confirmOrder with insufficient stock → reserved_confirmed + no warehouse task */
    public function test_confirm_order_with_insufficient_stock_sets_reserved_confirmed(): void
    {
        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 1); // only 1 in stock, order needs 2

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => $confirmer->id,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        $response = $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('status', 'reserved_confirmed');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'current_status' => 'reserved_confirmed']);
        $this->assertDatabaseMissing('warehouse_tasks', ['order_id' => $order->id]);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'to_status' => 'reserved_confirmed']);
    }

    public function test_confirmation_user_must_claim_order_before_confirming(): void
    {
        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 10);

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => null,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'current_status' => 'new']);
    }

    public function test_confirmation_user_must_claim_order_before_direct_status_change(): void
    {
        $confirmer = $this->makeUser('confirmation');
        $order = $this->makeOrder([
            'current_status' => 'new',
            'current_owner_id' => null,
        ]);

        $this->actingAs($confirmer, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertStatus(403);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'current_status' => 'new']);
    }

    // ─── 8.2: المتابعة والإرجاع التلقائي ─────────────────────────────────────

    /** Req 10.3 — setFollowUp sets auto_return_at = follow_up_at + 4 days */
    public function test_set_follow_up_sets_auto_return_at_plus_4_days(): void
    {
        $confirmer  = $this->makeUser('confirmation');
        $order      = $this->makeOrder(['current_owner_id' => $confirmer->id]);
        $followUpAt = now()->addDays(2)->toDateTimeString();

        $response = $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/set-follow-up/{$order->id}", [
                'follow_up_at' => $followUpAt,
            ]);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('postponed_by_customer', $order->current_status);

        $expectedAutoReturn = \Carbon\Carbon::parse($followUpAt)->addDays(4);
        $this->assertEquals(
            $expectedAutoReturn->toDateString(),
            $order->auto_return_at->toDateString()
        );
    }

    /** Req 10.5 — AutoReturnExpiredFollowUps returns order to new, clears owner, sends notification */
    public function test_auto_return_expired_follow_ups_command(): void
    {
        $admin      = $this->adminUser();
        $member     = $this->makeUser('confirmation');

        $order = $this->makeOrder([
            'current_status'   => 'postponed_by_customer',
            'current_owner_id' => $member->id,
            'auto_return_at'   => now()->subDay(), // expired yesterday
        ]);

        $this->artisan('orders:auto-return-expired')->assertSuccessful();

        $order->refresh();
        $this->assertEquals('new', $order->current_status);
        $this->assertNull($order->current_owner_id);
        $this->assertNull($order->auto_return_at);

        // Req 10.5 — notification sent to admin
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $admin->id,
            'type'    => 'order_auto_returned',
        ]);
    }

    /** Req 10.5 — orders not yet expired are NOT auto-returned */
    public function test_auto_return_does_not_affect_non_expired_orders(): void
    {
        $member = $this->makeUser('confirmation');

        $order = $this->makeOrder([
            'current_status'   => 'postponed_by_customer',
            'current_owner_id' => $member->id,
            'auto_return_at'   => now()->addDays(2), // not expired yet
        ]);

        $this->artisan('orders:auto-return-expired')->assertSuccessful();

        $order->refresh();
        $this->assertEquals('postponed_by_customer', $order->current_status);
        $this->assertEquals($member->id, $order->current_owner_id);
    }

    // ─── 8.4: إلغاء الأوردر وتحرير المخزون ──────────────────────────────────

    /** Req 10.6 — cancelOrder releases stock reservation and sets cancelled_before_shipping */
    public function test_cancel_confirmed_order_releases_stock(): void
    {
        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 10);

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => $confirmer->id,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        // First confirm to reserve stock
        $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $stockAfterConfirm = Stock::where('variant_id', $variant->id)->first()->qty;
        $this->assertEquals(8, $stockAfterConfirm); // 10 - 2

        // Now cancel
        $canceller = $this->makeUser('confirmation');
        $canceller->givePermissionTo('orders.cancel');

        $response = $this->actingAs($canceller, 'sanctum')
            ->postJson("/api/team-operations/cancel/{$order->id}");

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('cancelled_before_shipping', $order->current_status);

        // Stock should be restored
        $stockAfterCancel = Stock::where('variant_id', $variant->id)->first()->qty;
        $this->assertEquals(10, $stockAfterCancel); // restored back to 10
    }

    /** Req 23.2 — cancelOrder uses DB transaction */
    public function test_cancel_order_sets_cancelled_status(): void
    {
        $canceller = $this->makeUser('confirmation');
        $canceller->givePermissionTo('orders.cancel');

        $order = $this->makeOrder(['current_status' => 'new']);

        $response = $this->actingAs($canceller, 'sanctum')
            ->postJson("/api/team-operations/cancel/{$order->id}");

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'cancelled_before_shipping',
        ]);
    }

    // ─── 8.5: قاعدة الساعة 3 مساءً ──────────────────────────────────────────

    /** Req 11.1 — confirmation before 15:00 sets preparation_deadline to same day 23:59:59 */
    public function test_confirm_before_3pm_sets_deadline_to_same_day(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::today()->setTime(10, 0, 0)); // 10:00 AM

        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 10);

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => $confirmer->id,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $order->refresh();
        $this->assertNotNull($order->preparation_deadline);
        $this->assertEquals(\Carbon\Carbon::today()->toDateString(), $order->preparation_deadline->toDateString());
        $this->assertEquals('23:59:59', $order->preparation_deadline->format('H:i:s'));

        \Carbon\Carbon::setTestNow(); // reset
    }

    /** Req 11.2 — confirmation at/after 15:00 sets preparation_deadline to next day 23:59:59 */
    public function test_confirm_at_or_after_3pm_sets_deadline_to_next_day(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::today()->setTime(16, 0, 0)); // 4:00 PM

        $confirmer = $this->makeUser('confirmation');
        $variant   = $this->makeVariant(150.0);
        $this->makeWarehouseWithStock($variant, 10);

        $store = $this->makeStore();
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'current_owner_id' => $confirmer->id,
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'customer_address' => 'عنوان',
            'governorate'      => 'القاهرة',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
            'created_by'       => $this->adminUser()->id,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 150.0]);

        $this->actingAs($confirmer, 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $order->refresh();
        $this->assertNotNull($order->preparation_deadline);
        $this->assertEquals(\Carbon\Carbon::today()->addDay()->toDateString(), $order->preparation_deadline->toDateString());
        $this->assertEquals('23:59:59', $order->preparation_deadline->format('H:i:s'));

        \Carbon\Carbon::setTestNow(); // reset
    }

    /** Req 11.3 — AlertLatePreparations sends late_preparation notification to admin */
    public function test_alert_late_preparations_sends_notification_to_admin(): void
    {
        $admin = $this->adminUser();

        // Create a confirmed order with expired deadline
        $order = $this->makeOrder([
            'current_status'       => 'confirmed',
            'preparation_deadline' => now()->subHour(),
            'preparation_alert_sent' => false,
        ]);

        $this->artisan('orders:alert-late-preparations')->assertSuccessful();

        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $admin->id,
            'type'    => 'late_preparation',
        ]);

        $order->refresh();
        $this->assertTrue($order->preparation_alert_sent);
    }

    /** Req 11.4 — reserved_confirmed orders are excluded from late preparation alerts */
    public function test_alert_late_preparations_excludes_reserved_confirmed(): void
    {
        $admin = $this->adminUser();

        // Create a reserved_confirmed order with expired deadline
        $order = $this->makeOrder([
            'current_status'         => 'reserved_confirmed',
            'preparation_deadline'   => now()->subHour(),
            'preparation_alert_sent' => false,
        ]);

        $this->artisan('orders:alert-late-preparations')->assertSuccessful();

        // No notification should be sent for reserved_confirmed
        $this->assertDatabaseMissing('internal_notifications', [
            'type'    => 'late_preparation',
        ]);

        $order->refresh();
        $this->assertFalse($order->preparation_alert_sent);
    }

    /** Req 11.3 — preparation_alert_sent is set to true after alert is sent */
    public function test_alert_late_preparations_sets_alert_sent_flag(): void
    {
        $this->makeOrder([
            'current_status'         => 'confirmed',
            'preparation_deadline'   => now()->subHour(),
            'preparation_alert_sent' => false,
        ]);

        $this->artisan('orders:alert-late-preparations')->assertSuccessful();

        // All late confirmed orders should have preparation_alert_sent = true
        $this->assertDatabaseMissing('orders', [
            'current_status'         => 'confirmed',
            'preparation_alert_sent' => false,
        ]);
    }

    // ─── 8.7: ملاحظات الأوردر وسجل النشاط ───────────────────────────────────

    /** Req 12.1 — addNote records body, created_by, created_at */
    public function test_add_note_records_body_and_created_by(): void
    {
        $user  = $this->makeUser('confirmation');
        $order = $this->makeOrder();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/notes", [
                'body' => 'ملاحظة تجريبية',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('note.body', 'ملاحظة تجريبية');

        $this->assertDatabaseHas('order_notes', [
            'order_id'   => $order->id,
            'body'       => 'ملاحظة تجريبية',
            'created_by' => $user->id,
        ]);

        $note = $order->notes()->first();
        $this->assertNotNull($note->created_at);
    }

    /** Req 12.2 — addNote fails without body */
    public function test_add_note_fails_without_body(): void
    {
        $user  = $this->makeUser('confirmation');
        $order = $this->makeOrder();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/notes", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    /** Req 12.3 — deleteNote removes the note */
    public function test_delete_note_removes_it(): void
    {
        $user  = $this->makeUser('confirmation');
        $order = $this->makeOrder();

        $note = $order->notes()->create([
            'body'       => 'ملاحظة للحذف',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/orders/{$order->id}/notes/{$note->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('order_notes', ['id' => $note->id]);
    }

    /** Req 12.3 — deleteNote returns 404 for non-existent note */
    public function test_delete_note_returns_404_for_nonexistent(): void
    {
        $user  = $this->makeUser('confirmation');
        $order = $this->makeOrder();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/orders/{$order->id}/notes/99999")
            ->assertStatus(404);
    }

    // ─── Property 5: كل أوردر له سجل حالة ────────────────────────────────────

    /**
     * Property 5: COUNT(order_status_logs WHERE order_id) >= 1 for every order
     * that has had a status change.
     * Validates: Requirement 10.8
     */
    public function test_property5_every_status_change_creates_at_least_one_log(): void
    {
        $admin = $this->adminUser();

        // Generate multiple orders and change their statuses
        $statuses = [
            ['from' => 'new', 'to' => 'confirmed'],
            ['from' => 'new', 'to' => 'cancelled_before_shipping'],
            ['from' => 'new', 'to' => 'postponed_by_customer'],
        ];

        foreach ($statuses as $transition) {
            $order = $this->makeOrder(['current_status' => $transition['from']]);

            $this->actingAs($admin, 'sanctum')
                ->putJson("/api/orders/{$order->id}/status", ['status' => $transition['to']]);

            $logCount = OrderStatusLog::where('order_id', $order->id)->count();

            $this->assertGreaterThanOrEqual(
                1,
                $logCount,
                "Order {$order->id} should have at least 1 status log after status change"
            );

            $log = OrderStatusLog::where('order_id', $order->id)->first();
            $this->assertEquals($transition['from'], $log->from_status);
            $this->assertEquals($transition['to'], $log->to_status);
        }
    }
}
