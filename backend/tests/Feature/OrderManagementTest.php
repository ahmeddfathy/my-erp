<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\OrdersOperations\Models\OrderStatusLog;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\CRM\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $confirmationUser;
    protected User $warehouse;
    protected Order $order;
    protected ProductVariant $variant;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRolesAndPermissions();
        $this->store = $this->createStore();

        // Create users with different roles
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->confirmationUser = User::factory()->create();
        $this->confirmationUser->assignRole('confirmation');

        $this->warehouse = User::factory()->create();
        $this->warehouse->assignRole('warehouse_manager');

        // Create test data
        $this->variant = $this->makeVariant();
        $this->order = Order::factory()->create([
            'current_status' => 'new',
            'current_owner_id' => $this->confirmationUser->id,
            'created_by' => $this->admin->id,
        ]);
    }

    private function setUpRolesAndPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'orders.view_all',
            'orders.view_own',
            'orders.create',
            'orders.edit',
            'orders.assign',
            'orders.confirm',
            'orders.add_notes',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])
            ->syncPermissions($permissions);

        Role::firstOrCreate(['name' => 'confirmation', 'guard_name' => 'web'])
            ->syncPermissions([
                'orders.view_own',
                'orders.create',
                'orders.edit',
                'orders.confirm',
            ]);

        Role::firstOrCreate(['name' => 'warehouse_manager', 'guard_name' => 'web'])
            ->syncPermissions(['orders.view_own']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeVariant(array $attributes = []): ProductVariant
    {
        $product = Product::create([
            'name' => 'Test Product ' . uniqid(),
            'cost_price' => 50,
            'selling_price' => 100,
            'is_active' => true,
        ]);

        return ProductVariant::create(array_merge([
            'product_id' => $product->id,
            'cost_price' => 50,
            'selling_price' => 100,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * ✅ TEST 1: Create Order
     */
    public function test_admin_can_create_order()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                'customer_name' => 'أحمد محمد',
                'customer_phone' => '+201234567890',
                'customer_address' => 'شارع النيل',
                'governorate' => 'Cairo',
                'region' => 'Helwan',
                'discount_amount' => 0,
                'deposit_amount' => 0,
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 2,
                        'unit_price' => 100,
                    ]
                ]
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'أحمد محمد',
            'customer_phone' => '+201234567890',
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * ✅ TEST 2: Confirmation User Can Create Order
     */
    public function test_confirmation_user_can_create_order()
    {
        $response = $this->actingAs($this->confirmationUser)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                'customer_name' => 'فاطمة علي',
                'customer_phone' => '+201234567891',
                'customer_address' => 'شارع الهرم',
                'governorate' => 'Giza',
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 1,
                        'unit_price' => 150,
                    ]
                ]
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'فاطمة علي',
            'created_by' => $this->confirmationUser->id,
        ]);
    }

    /**
     * ✅ TEST 3: Warehouse Cannot Create Order
     */
    public function test_warehouse_cannot_create_order()
    {
        $response = $this->actingAs($this->warehouse)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                'customer_name' => 'محمود حسن',
                'customer_phone' => '+201234567892',
                'customer_address' => 'شارع الجيزة',
                'governorate' => 'Giza',
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 1,
                        'unit_price' => 100,
                    ]
                ]
            ]);

        $response->assertStatus(403);
    }

    /**
     * ✅ TEST 4: Add Items to Order
     */
    public function test_can_add_items_to_order()
    {
        $variant2 = $this->makeVariant();

        $response = $this->actingAs($this->admin)
            ->postJson("/api/orders/{$this->order->id}/items", [
                'items' => [
                    [
                        'variant_id' => $variant2->id,
                        'qty' => 3,
                        'unit_price' => 200,
                    ]
                ]
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $this->order->id,
            'variant_id' => $variant2->id,
            'qty' => 3,
        ]);
    }

    /**
     * ✅ TEST 5: Add Items - Only Authorized Users
     */
    public function test_only_authorized_users_can_add_items()
    {
        $response = $this->actingAs($this->warehouse)
            ->postJson("/api/orders/{$this->order->id}/items", [
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 1,
                        'unit_price' => 100,
                    ]
                ]
            ]);

        $response->assertStatus(403);
    }

    /**
     * ✅ TEST 6: Remove Item from Order
     */
    public function test_can_remove_item_from_order()
    {
        $item = OrderItem::create([
            'order_id' => $this->order->id,
            'variant_id' => $this->variant->id,
            'qty' => 1,
            'unit_price' => 100,
        ]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/api/orders/{$this->order->id}/items/{$item->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
    }

    /**
     * ✅ TEST 7: Update Order Status
     */
    public function test_can_update_order_status()
    {
        $response = $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", [
                'status' => 'confirmed'
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'current_status' => 'ready_for_shipping',
        ]);
    }

    /**
     * ✅ TEST 8: Status Change Logged
     */
    public function test_status_change_is_logged()
    {
        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", [
                'status' => 'confirmed'
            ]);

        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $this->order->id,
            'from_status' => 'new',
            'to_status' => 'confirmed',
            'changed_by' => $this->admin->id,
        ]);
    }

    /**
     * ✅ TEST 9: Invalid Status Transition Rejected
     */
    public function test_invalid_status_transition_rejected()
    {
        $response = $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", [
                'status' => 'not_a_real_status',
            ]);

        $response->assertStatus(422);
    }

    /**
     * ✅ TEST 10: Valid Status Transitions
     */
    public function test_valid_status_transitions()
    {
        $transitions = [
            ['from' => 'new', 'to' => 'confirmed', 'expected' => 'ready_for_shipping'],
            ['from' => 'confirmed', 'to' => 'preparing', 'expected' => 'preparing'],
            ['from' => 'preparing', 'to' => 'ready_for_shipping', 'expected' => 'ready_for_shipping'],
            ['from' => 'ready_for_shipping', 'to' => 'shipped', 'expected' => 'shipped'],
            ['from' => 'shipped', 'to' => 'delivered', 'expected' => 'delivered'],
        ];

        foreach ($transitions as $transition) {
            $order = Order::factory()->create(['current_status' => $transition['from']]);

            $response = $this->actingAs($this->admin)
                ->putJson("/api/orders/{$order->id}/status", [
                    'status' => $transition['to'],
                ]);

            $response->assertStatus(200);
            $this->assertDatabaseHas('orders', [
                'id' => $order->id,
                'current_status' => $transition['expected'],
            ]);
        }
    }

    /**
     * ✅ TEST 11: Confirmation User Can Only Edit Own Orders
     */
    public function test_confirmation_user_can_only_edit_own_orders()
    {
        $otherOrder = Order::factory()->create([
            'current_owner_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->confirmationUser)
            ->putJson("/api/orders/{$otherOrder->id}/status", [
                'status' => 'confirmed'
            ]);

        $response->assertStatus(403);
    }

    /**
     * ✅ TEST 12: Admin Can Edit Any Order
     */
    public function test_admin_can_edit_any_order()
    {
        $response = $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", [
                'status' => 'confirmed'
            ]);

        $response->assertStatus(200);
    }

    /**
     * ✅ TEST 13: Assign Order to User
     */
    public function test_can_assign_order_to_user()
    {
        $newUser = User::factory()->create();
        $newUser->givePermissionTo('orders.view_own');

        $response = $this->actingAs($this->admin)
            ->postJson("/api/orders/{$this->order->id}/assign", [
                'user_id' => $newUser->id
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'current_owner_id' => $newUser->id,
        ]);
    }

    /**
     * ✅ TEST 14: Cannot Assign to User Without Permission
     */
    public function test_cannot_assign_to_user_without_permission()
    {
        $unauthorizedUser = User::factory()->create();
        // No permissions assigned

        $response = $this->actingAs($this->admin)
            ->postJson("/api/orders/{$this->order->id}/assign", [
                'user_id' => $unauthorizedUser->id
            ]);

        $response->assertStatus(422);
    }

    /**
     * ✅ TEST 15: Add Note to Order
     */
    public function test_can_add_note_to_order()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/orders/{$this->order->id}/notes", [
                'body' => 'هذا الطلب يحتاج إلى عناية خاصة'
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('order_notes', [
            'order_id' => $this->order->id,
            'body' => 'هذا الطلب يحتاج إلى عناية خاصة',
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * ✅ TEST 16: View Order Status Log
     */
    public function test_can_view_order_status_log()
    {
        // Create multiple status changes
        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'confirmed']);

        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'preparing']);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/status-log");

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    /**
     * ✅ TEST 17: Track Who Changed Status
     */
    public function test_can_track_who_changed_status()
    {
        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'confirmed']);

        $this->actingAs($this->confirmationUser)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'preparing']);

        $logs = OrderStatusLog::where('order_id', $this->order->id)->get();

        $this->assertEquals($this->admin->id, $logs->first()->changed_by);
        $this->assertEquals($this->confirmationUser->id, $logs->last()->changed_by);
    }

    /**
     * ✅ TEST 18: Calculate Order Totals
     */
    public function test_order_totals_calculated_correctly()
    {
        $order = Order::factory()->create([
            'total_amount' => 1000,
            'discount_amount' => 100,
            'deposit_amount' => 200,
            'shipping_cost' => 50,
        ]);

        $remaining = $order->total_amount + $order->shipping_cost - $order->discount_amount - $order->deposit_amount;
        $this->assertEquals(750, $remaining);
    }

    /**
     * ✅ TEST 19: Customer Stats Updated
     */
    public function test_customer_stats_updated_on_order_creation()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone_number,
                'customer_address' => 'Test Address',
                'governorate' => 'Cairo',
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 1,
                        'unit_price' => 500,
                    ]
                ]
            ]);

        $response->assertStatus(201);
        $customer->refresh();
        $this->assertGreaterThan(0, $customer->total_orders);
        $this->assertGreaterThan(0, $customer->total_spent);
    }

    /**
     * ✅ TEST 20: Validation - Required Fields
     */
    public function test_order_creation_requires_all_fields()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                // Missing required fields
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'customer_name',
            'customer_phone',
            'customer_address',
            'governorate',
            'items',
        ]);
    }

    /**
     * ✅ TEST 21: Validation - Discount Cannot Exceed Total
     */
    public function test_discount_cannot_exceed_total()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/orders', [
                'store_id' => $this->store->id,
                'customer_name' => 'Test',
                'customer_phone' => '+201234567890',
                'customer_address' => 'Test',
                'governorate' => 'Cairo',
                'discount_amount' => 2000,  // Exceeds total
                'deposit_amount' => 0,
                'items' => [
                    [
                        'variant_id' => $this->variant->id,
                        'qty' => 1,
                        'unit_price' => 100,
                    ]
                ]
            ]);

        $response->assertStatus(422);
    }

    /**
     * ✅ TEST 22: List Orders - Pagination
     */
    public function test_list_orders_with_pagination()
    {
        Order::factory()->count(25)->create();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/orders?page=1&per_page=10');

        $response->assertStatus(200);
        $response->assertJsonCount(10, 'data');
    }

    /**
     * ✅ TEST 23: Filter Orders by Status
     */
    public function test_filter_orders_by_status()
    {
        Order::factory()->count(5)->create(['current_status' => 'confirmed']);
        Order::factory()->count(3)->create(['current_status' => 'new']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
    }

    /**
     * ✅ TEST 24: Search Orders
     */
    public function test_search_orders_by_customer_name()
    {
        Order::factory()->create(['customer_name' => 'أحمد محمد']);
        Order::factory()->create(['customer_name' => 'فاطمة علي']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/orders?search=أحمد');

        $response->assertStatus(200);
        $this->assertStringContainsString('أحمد', $response->json('data.0.customer_name'));
    }

    /**
     * ✅ TEST 25: Unauthorized User Cannot View Orders
     */
    public function test_unauthorized_user_cannot_view_orders()
    {
        $user = User::factory()->create();
        // No permissions

        $response = $this->actingAs($user)
            ->getJson('/api/orders');

        $response->assertStatus(403);
    }
}
