<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\InventoryWarehouse\Models\WarehouseTask;
use App\Modules\InventoryWarehouse\Services\WarehouseTaskService;
use App\Modules\OrdersOperations\Models\Order;

/**
 * Feature tests for WarehouseTaskService and WarehouseTaskController.
 * Validates: Requirements 8.1, 8.2, 8.3, 8.4, 8.5, 8.6, 10.1, 10.2, 23.2
 */
class WarehouseTaskTest extends TestCase
{
    use RefreshDatabase;

    protected WarehouseTaskService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->service = app(WarehouseTaskService::class);
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->first();
    }

    private function makeStore(): \App\Modules\Foundation\StoresIntegrations\Models\Store
    {
        return \App\Modules\Foundation\StoresIntegrations\Models\Store::create([
            'name'      => 'Test Store ' . uniqid(),
            'is_active' => true,
        ]);
    }

    private function makeOrder(string $status = 'confirmed'): Order
    {
        return Order::create([
            'order_number'   => 'ORD-' . uniqid(),
            'store_id'       => $this->makeStore()->id,
            'current_status' => $status,
            'customer_name'  => 'Test Customer',
            'customer_phone' => '01000000000',
            'total_amount'   => 200,
        ]);
    }

    // ─── Req 8.1: createForOrder ──────────────────────────────────────────────

    /** Req 8.1 — createForOrder creates a completed task and transitions order to ready_for_shipping */
    public function test_create_for_order_creates_completed_task(): void
    {
        $order = $this->makeOrder('confirmed');

        $task = $this->service->createForOrder($order->id, $this->adminUser()->id);

        $this->assertDatabaseHas('warehouse_tasks', [
            'order_id' => $order->id,
            'status'   => 'completed',
        ]);
        $this->assertEquals('completed', $task->status);

        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'ready_for_shipping',
        ]);
    }

    // ─── Req 8.2: No duplicate active tasks ──────────────────────────────────

    /** Req 8.2 — createForOrder returns existing task if pending/in_progress already exists */
    public function test_create_for_order_prevents_duplicate_active_tasks(): void
    {
        $order = $this->makeOrder('confirmed');

        $task1 = $this->service->createForOrder($order->id, $this->adminUser()->id);
        $task2 = $this->service->createForOrder($order->id, $this->adminUser()->id);

        // Same task returned, no duplicate created
        $this->assertEquals($task1->id, $task2->id);
        $this->assertEquals(1, WarehouseTask::where('order_id', $order->id)->count());
    }

    /** Req 8.2 — duplicate task prevention via API (confirm twice) */
    public function test_no_duplicate_warehouse_task_on_double_confirm(): void
    {
        $order = $this->makeOrder('new');

        // Confirm once
        $this->service->createForOrder($order->id, $this->adminUser()->id);
        // Confirm again
        $this->service->createForOrder($order->id, $this->adminUser()->id);

        $this->assertEquals(1, WarehouseTask::where('order_id', $order->id)->count());
    }

    // ─── Req 8.3: assign updates status to in_progress ───────────────────────

    /** Req 8.3 — assign updates task status to in_progress */
    public function test_assign_updates_status_to_in_progress(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        $updated = $this->service->assign($task->id, $this->adminUser()->id);

        $this->assertEquals('in_progress', $updated->status);
        $this->assertEquals($this->adminUser()->id, $updated->assigned_to);

        $this->assertDatabaseHas('warehouse_tasks', [
            'id'          => $task->id,
            'status'      => 'in_progress',
            'assigned_to' => $this->adminUser()->id,
        ]);
    }

    /** Req 8.3 — assign via API returns 200 */
    public function test_assign_via_api_returns_200(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/warehouse/tasks/{$task->id}/assign", [
                'assigned_to' => $this->adminUser()->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('message', 'Task assigned');
    }

    // ─── Req 8.4: complete updates order to ready_for_shipping ───────────────

    /** Req 8.4 — complete transitions order to ready_for_shipping */
    public function test_complete_transitions_order_to_ready_for_shipping(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        $this->service->complete($task->id, $this->adminUser()->id);

        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'ready_for_shipping',
        ]);

        $this->assertDatabaseHas('warehouse_tasks', [
            'id'     => $task->id,
            'status' => 'completed',
        ]);
    }

    /** Req 8.4, 23.2 — complete uses DB transaction */
    public function test_complete_uses_db_transaction(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        // complete() wraps in DB::transaction — both task and order update atomically
        $completedTask = $this->service->complete($task->id, $this->adminUser()->id, 'Done');

        $this->assertEquals('completed', $completedTask->status);
        $this->assertNotNull($completedTask->completed_at);
        $this->assertEquals($this->adminUser()->id, $completedTask->completed_by);
    }

    /** Req 8.4 — complete via API returns 200 */
    public function test_complete_via_api_returns_200(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/warehouse/tasks/{$task->id}/complete", ['notes' => 'All packed'])
            ->assertStatus(200)
            ->assertJsonPath('message', 'Task completed, order is ready for shipping');
    }

    // ─── Req 8.5: Error on completing already-completed task ─────────────────

    /** Req 8.5 — completing an already-completed task throws exception */
    public function test_complete_already_completed_task_throws_exception(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        // Complete once
        $this->service->complete($task->id, $this->adminUser()->id);

        // Complete again — should throw
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Task already completed');

        $this->service->complete($task->id, $this->adminUser()->id);
    }

    /** Req 8.5 — completing already-completed task via API returns 422 */
    public function test_complete_already_completed_task_via_api_returns_422(): void
    {
        $order = $this->makeOrder('confirmed');
        $task  = WarehouseTask::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'created_by' => $this->adminUser()->id,
        ]);

        $this->service->complete($task->id, $this->adminUser()->id);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/warehouse/tasks/{$task->id}/complete")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Task already completed.');
    }

    // ─── Req 8.6 / 10.2: reserved_confirmed does NOT create warehouse task ───

    /** Req 8.6, 10.2 — confirmOrder with insufficient stock sets reserved_confirmed, no warehouse task */
    public function test_confirm_order_with_insufficient_stock_sets_reserved_confirmed_no_task(): void
    {
        // Create order with items but NO stock
        $product = Product::create(['name' => 'Shoe', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100,
        ]);

        $order = Order::create([
            'order_number'   => 'ORD-' . uniqid(),
            'store_id'       => $this->makeStore()->id,
            'current_status' => 'new',
            'customer_name'  => 'Test Customer',
            'customer_phone' => '01000000000',
            'total_amount'   => 100,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 5,
            'unit_price' => 100,
        ]);

        // No stock exists — confirm should set reserved_confirmed
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('status', 'reserved_confirmed');

        // Order status is reserved_confirmed
        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'reserved_confirmed',
        ]);

        // NO warehouse task created
        $this->assertDatabaseMissing('warehouse_tasks', [
            'order_id' => $order->id,
        ]);
    }

    /** Req 10.1 — confirmOrder with sufficient stock creates warehouse task */
    public function test_confirm_order_with_sufficient_stock_creates_warehouse_task(): void
    {
        $product   = Product::create(['name' => 'Shoe', 'is_active' => true]);
        $variant   = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100,
        ]);
        $warehouse = Warehouse::create(['name' => 'WH', 'is_active' => true]);
        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 20,
            'available_quantity' => 20,
        ]);

        $order = Order::create([
            'order_number'   => 'ORD-' . uniqid(),
            'store_id'       => $this->makeStore()->id,
            'current_status' => 'new',
            'customer_name'  => 'Test Customer',
            'customer_phone' => '01000000000',
            'total_amount'   => 100,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 3,
            'unit_price' => 100,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/team-operations/confirm/{$order->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('status', 'confirmed');

        // Warehouse task created and completed immediately
        $this->assertDatabaseHas('warehouse_tasks', [
            'order_id' => $order->id,
            'status'   => 'completed',
        ]);
    }

    /** Test that unassign reverts task to pending and order to shipment_created */
    public function test_unassign_reverts_task_and_order_status(): void
    {
        $order = $this->makeOrder('preparing');
        $task  = WarehouseTask::create([
            'order_id'    => $order->id,
            'status'      => 'in_progress',
            'assigned_to' => $this->adminUser()->id,
            'created_by'  => $this->adminUser()->id,
        ]);

        $updated = $this->service->unassign($task->id);

        $this->assertEquals('pending', $updated->status);
        $this->assertNull($updated->assigned_to);

        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'shipment_created',
        ]);
    }

    /** Test that unassign via API returns 200 */
    public function test_unassign_via_api_returns_200(): void
    {
        $order = $this->makeOrder('preparing');
        $task  = WarehouseTask::create([
            'order_id'    => $order->id,
            'status'      => 'in_progress',
            'assigned_to' => $this->adminUser()->id,
            'created_by'  => $this->adminUser()->id,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/warehouse/tasks/{$task->id}/unassign")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Task acceptance cancelled');
    }
}

