<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Notifications\Models\InternalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

/**
 * Phase 2 Fixes Test Suite
 *
 * Tests for all Phase 2 fixes:
 * 1. UserController syntax fix (duplicate destroy method)
 * 2. NotificationService bulk insert (N+1 fix)
 * 3. OrderController status transition validation
 * 4. OrderController per_page limit (5000 → 200)
 * 5. InventoryController adjust race condition fix
 * 6. ReturnExchangeController authorization
 * 7. ReturnExchangeController state validation
 * 8. PayrollCalculationService double-calculation guard
 * 9. Global exception handler JSON responses
 * 10. AuthorizesOrderAccess::authorizeOrderEdit
 */
class Phase2FixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $confirmationUser;
    protected User $warehouseManager;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles and permissions
        $adminRole   = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $confirmationRole = Role::firstOrCreate(['name' => 'confirmation', 'guard_name' => 'web']);
        $whRole      = Role::firstOrCreate(['name' => 'warehouse_manager', 'guard_name' => 'web']);

        $permissions = [
            'orders.view_all', 'orders.view_own', 'orders.create', 'orders.edit',
            'orders.cancel', 'orders.assign', 'orders.confirm', 'orders.add_notes',
            'inventory.view', 'inventory.manage',
            'returns.view', 'returns.manage',
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'hr.view', 'hr.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole->syncPermissions($permissions);
        $confirmationRole->syncPermissions(['orders.view_own', 'orders.create', 'orders.edit', 'orders.add_notes']);
        $whRole->syncPermissions(['inventory.view', 'inventory.manage']);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->confirmationUser = User::factory()->create(['is_active' => true]);
        $this->confirmationUser->assignRole('confirmation');

        $this->warehouseManager = User::factory()->create(['is_active' => true]);
        $this->warehouseManager->assignRole('warehouse_manager');
    }

    // =========================================================================
    // FIX 1: UserController — duplicate destroy method syntax fix
    // =========================================================================

    /** @test */
    public function user_controller_destroy_method_works_without_syntax_error(): void
    {
        $userToDelete = User::factory()->create(['is_active' => true]);
        $userToDelete->assignRole('confirmation');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/users/{$userToDelete->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'User deleted successfully']);

        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }

    /** @test */
    public function user_cannot_delete_their_own_account(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/users/{$this->admin->id}");

        $response->assertStatus(403);
    }

    // =========================================================================
    // FIX 2: NotificationService — bulk insert (N+1 fix)
    // =========================================================================

    /** @test */
    public function notification_service_uses_bulk_insert_for_role_notifications(): void
    {
        // Create 5 confirmation users
        for ($i = 0; $i < 5; $i++) {
            $u = User::factory()->create(['is_active' => true]);
            $u->assignRole('confirmation');
        }

        $service = app(NotificationService::class);

        // Count queries — should be 2 (1 select users, 1 bulk insert)
        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $count = $service->notifyRole(
            'confirmation',
            'test_type',
            'Test Title',
            'Test Body',
            ['key' => 'value']
        );

        // Should have notified all 5 confirmation users + the one from setUp
        $this->assertGreaterThanOrEqual(5, $count);

        // Verify notifications were created
        $this->assertDatabaseCount('internal_notifications', $count);

        // Verify bulk insert was used (query count should be low, not N+1)
        // 1 query to get users + 1 bulk insert = 2 queries max
        $this->assertLessThanOrEqual(3, $queryCount,
            "Expected bulk insert (≤3 queries), got {$queryCount} queries — N+1 problem detected!"
        );
    }

    /** @test */
    public function notification_service_notifies_empty_role_gracefully(): void
    {
        $service = app(NotificationService::class);

        // 'accountant' role has no users
        $count = $service->notifyRole('accountant', 'test', 'Title', 'Body');

        $this->assertEquals(0, $count);
        $this->assertDatabaseCount('internal_notifications', 0);
    }

    // =========================================================================
    // FIX 3: OrderController — status transition validation
    // =========================================================================

    /** @test */
    public function order_status_update_validates_transition(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->admin->id,
        ]);

        // Valid transition: new → confirmed
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'current_status' => 'confirmed']);
    }

    /** @test */
    public function order_status_update_rejects_invalid_transition(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->admin->id,
        ]);

        // Invalid transition: new → delivered (skipping steps)
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'delivered']);

        $response->assertStatus(422)
            ->assertJsonPath('errors.status.0', fn($msg) => str_contains($msg, 'new'));
    }

    /** @test */
    public function order_status_update_rejects_transition_from_terminal_state(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'cancelled',
            'current_owner_id' => $this->admin->id,
        ]);

        // Cannot transition from cancelled
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'new']);

        $response->assertStatus(422);
    }

    // =========================================================================
    // FIX 4: OrderController — per_page limit
    // =========================================================================

    /** @test */
    public function order_index_caps_per_page_at_200(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();

        // Create 10 orders
        Order::factory()->count(10)->create(['store_id' => $store->id]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/orders?per_page=9999');

        $response->assertStatus(200);

        // per_page should be capped at 200
        $data = $response->json();
        $this->assertLessThanOrEqual(200, $data['per_page'] ?? 200);
    }

    // =========================================================================
    // FIX 5: InventoryController — adjust race condition fix
    // =========================================================================

    /** @test */
    public function inventory_adjust_prevents_negative_stock(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);
        $stock     = Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 5,
        ]);

        // Try to deduct more than available
        $response = $this->actingAs($this->warehouseManager, 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => -10, // More than available (5)
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, 'سالب'));

        // Stock should remain unchanged
        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'qty' => 5]);
    }

    /** @test */
    public function inventory_adjust_creates_stock_movement_log(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);
        $stock     = Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $response = $this->actingAs($this->warehouseManager, 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => 5,
                'notes'        => 'Test adjustment',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'qty' => 15]);
        $this->assertDatabaseHas('stock_movements', [
            'stock_id'      => $stock->id,
            'qty_change'    => 5,
            'movement_type' => 'intake',
        ]);
    }

    // =========================================================================
    // FIX 6 & 7: ReturnExchangeController — authorization + state validation
    // =========================================================================

    /** @test */
    public function return_creation_requires_order_ownership_or_admin(): void
    {
        $store   = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        // Order owned by admin, not confirmation user
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'delivered',
            'current_owner_id' => $this->admin->id,
        ]);

        // Confirmation user tries to create return for order they don't own
        $response = $this->actingAs($this->confirmationUser, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'Customer changed mind',
                'reason_category' => 'customer_changed_mind',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => true,
                        'condition'         => 'good',
                    ],
                ],
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function return_creation_fails_for_non_delivered_order(): void
    {
        $store   = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        // Order in 'new' status — not returnable
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'full',
                'reason'          => 'Test',
                'reason_category' => 'other',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => false,
                        'condition'         => 'good',
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, 'new'));
    }

    /** @test */
    public function admin_can_create_return_for_any_delivered_order(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);
        Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'delivered',
            'current_owner_id' => $this->confirmationUser->id,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 1,
            'unit_price' => 100,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/returns', [
                'order_id'        => $order->id,
                'type'            => 'partial',
                'reason'          => 'Quality issue',
                'reason_category' => 'quality',
                'items'           => [
                    [
                        'variant_id'        => $variant->id,
                        'qty'               => 1,
                        'returned_to_stock' => true,
                        'condition'         => 'good',
                    ],
                ],
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('order_returns', ['order_id' => $order->id]);
    }

    // =========================================================================
    // FIX 8: PayrollCalculationService — double-calculation guard
    // =========================================================================

    /** @test */
    public function payroll_calculation_rejects_finalized_period(): void
    {
        $period = \App\Modules\HR\Models\PayrollPeriod::factory()->create([
            'status' => 'finalized',
        ]);

        $service = app(\App\Modules\HR\Services\PayrollCalculationService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('finalized');

        $service->calculateForPeriod($period);
    }

    /** @test */
    public function payroll_calculation_rejects_paid_period(): void
    {
        $period = \App\Modules\HR\Models\PayrollPeriod::factory()->create([
            'status' => 'paid',
        ]);

        $service = app(\App\Modules\HR\Services\PayrollCalculationService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('paid');

        $service->calculateForPeriod($period);
    }

    // =========================================================================
    // FIX 9: Global Exception Handler — JSON responses
    // =========================================================================

    /** @test */
    public function unauthenticated_api_request_returns_json_401(): void
    {
        $response = $this->getJson('/api/orders');

        $response->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    /** @test */
    public function model_not_found_returns_json_404(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/orders/99999999');

        $response->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    // =========================================================================
    // FIX 10: AuthorizesOrderAccess::authorizeOrderEdit
    // =========================================================================

    /** @test */
    public function confirmation_user_cannot_edit_order_not_assigned_to_them(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->admin->id, // Owned by admin, not confirmation user
        ]);

        $response = $this->actingAs($this->confirmationUser, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $response->assertStatus(403);
    }

    /** @test */
    public function confirmation_user_can_edit_order_assigned_to_them(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->confirmationUser->id,
        ]);

        $response = $this->actingAs($this->confirmationUser, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $response->assertStatus(200);
    }

    /** @test */
    public function admin_can_edit_any_order(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $this->confirmationUser->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/orders/{$order->id}/status", ['status' => 'confirmed']);

        $response->assertStatus(200);
    }

    // =========================================================================
    // Order Model — canTransitionTo comprehensive tests
    // =========================================================================

    /** @test */
    public function order_model_validates_all_valid_transitions(): void
    {
        $validTransitions = [
            'new'                    => ['pending', 'confirmed', 'cancelled', 'duplicate'],
            'confirmed'              => ['preparing', 'cancelled', 'cancelled_before_shipping'],
            'preparing'              => ['ready_for_shipping', 'cancelled', 'cancelled_before_shipping'],
            'ready_for_shipping'     => ['shipped', 'cancelled', 'cancelled_before_shipping'],
            'shipped'                => ['delivered', 'returned'],
            'delivered'              => ['returned', 'collected_accounting', 'exchanged'],
        ];

        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();

        foreach ($validTransitions as $from => $toStatuses) {
            $order = Order::factory()->make(['current_status' => $from, 'store_id' => $store->id]);

            foreach ($toStatuses as $to) {
                $this->assertTrue(
                    $order->canTransitionTo($to),
                    "Expected valid transition: {$from} → {$to}"
                );
            }
        }
    }

    /** @test */
    public function order_model_rejects_invalid_transitions(): void
    {
        $invalidTransitions = [
            'new'       => ['delivered', 'shipped', 'preparing'],
            'delivered' => ['new', 'confirmed', 'preparing'],
            'cancelled' => ['new', 'confirmed', 'delivered'],
        ];

        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();

        foreach ($invalidTransitions as $from => $toStatuses) {
            $order = Order::factory()->make(['current_status' => $from, 'store_id' => $store->id]);

            foreach ($toStatuses as $to) {
                $this->assertFalse(
                    $order->canTransitionTo($to),
                    "Expected invalid transition: {$from} → {$to}"
                );
            }
        }
    }
}
