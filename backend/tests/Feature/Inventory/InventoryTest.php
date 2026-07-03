<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;

/**
 * Feature tests for InventoryWarehouse module.
 * Validates: Requirements 6.1, 6.2, 6.3, 23.4
 */
class InventoryTest extends TestCase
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

    private function makeVariant(): ProductVariant
    {
        $product = Product::create(['name' => 'Test Product', 'is_active' => true]);
        return ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100,
        ]);
    }

    // ─── Req 6.1: Warehouse CRUD ──────────────────────────────────────────────

    /** Req 6.1 — create warehouse succeeds */
    public function test_create_warehouse_succeeds(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/warehouses', [
                'name'     => 'Main Warehouse',
                'location' => 'Cairo, Egypt',
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('warehouse.name', 'Main Warehouse')
                 ->assertJsonPath('warehouse.location', 'Cairo, Egypt');

        $this->assertDatabaseHas('warehouses', ['name' => 'Main Warehouse']);
    }

    /** Req 6.1 — create warehouse requires name */
    public function test_create_warehouse_requires_name(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/warehouses', ['location' => 'Cairo'])
            ->assertStatus(422);
    }

    /** Req 6.1 — update warehouse succeeds */
    public function test_update_warehouse_succeeds(): void
    {
        $warehouse = Warehouse::create(['name' => 'Old Name', 'is_active' => true]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/warehouses/{$warehouse->id}", [
                'name'      => 'New Name',
                'is_active' => false,
            ])
            ->assertStatus(200)
            ->assertJsonPath('warehouse.name', 'New Name');

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id, 'name' => 'New Name', 'is_active' => false]);
    }

    /** Req 6.1 — delete warehouse with no stock succeeds */
    public function test_delete_warehouse_with_no_stock_succeeds(): void
    {
        $warehouse = Warehouse::create(['name' => 'Empty Warehouse', 'is_active' => true]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/inventory/warehouses/{$warehouse->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('warehouses', ['id' => $warehouse->id]);
    }

    /** Req 6.1 — delete warehouse with stock returns 422 */
    public function test_delete_warehouse_with_stock_returns_422(): void
    {
        $warehouse = Warehouse::create(['name' => 'Stocked Warehouse', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/inventory/warehouses/{$warehouse->id}")
            ->assertStatus(422);
    }

    /** Req 6.1 — list warehouses returns paginated response */
    public function test_list_warehouses_returns_paginated_response(): void
    {
        Warehouse::create(['name' => 'WH-1', 'is_active' => true]);
        Warehouse::create(['name' => 'WH-2', 'is_active' => true]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/warehouses');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);
    }

    /** Req 6.1 — show single warehouse */
    public function test_show_warehouse_returns_warehouse(): void
    {
        $warehouse = Warehouse::create(['name' => 'Show WH', 'is_active' => true]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson("/api/inventory/warehouses/{$warehouse->id}")
            ->assertStatus(200)
            ->assertJsonPath('name', 'Show WH');
    }

    // ─── Req 6.2: Stock Balances with Pagination ─────────────────────────────

    /** Req 6.2, 23.4 — balances endpoint returns paginated response */
    public function test_balances_returns_paginated_response(): void
    {
        $warehouse = Warehouse::create(['name' => 'Balance WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 50,
            'unit_cost'    => 25.00,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/balances');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);

        $this->assertGreaterThanOrEqual(1, $response->json('total'));
    }

    /** Req 6.2 — balances can be filtered by warehouse_id */
    public function test_balances_filtered_by_warehouse_id(): void
    {
        $wh1 = Warehouse::create(['name' => 'WH-Filter-1', 'is_active' => true]);
        $wh2 = Warehouse::create(['name' => 'WH-Filter-2', 'is_active' => true]);

        $v1 = $this->makeVariant();
        $v2 = $this->makeVariant();

        Stock::create(['variant_id' => $v1->id, 'warehouse_id' => $wh1->id, 'qty' => 10]);
        Stock::create(['variant_id' => $v2->id, 'warehouse_id' => $wh2->id, 'qty' => 20]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson("/api/inventory/balances?warehouse_id={$wh1->id}");

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('total'));
    }

    /** Req 6.2 — UNIQUE INDEX prevents duplicate (variant_id, warehouse_id) */
    public function test_unique_index_prevents_duplicate_stock_entry(): void
    {
        $warehouse = Warehouse::create(['name' => 'Unique WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 5,
        ]);
    }

    // ─── Req 23.4: Movements Pagination ──────────────────────────────────────

    /** Req 23.4 — movements endpoint returns paginated response */
    public function test_movements_returns_paginated_response(): void
    {
        $warehouse = Warehouse::create(['name' => 'Movement WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        $stock = Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 100,
        ]);

        StockMovement::create([
            'stock_id'      => $stock->id,
            'movement_type' => 'intake',
            'qty_change'    => 100,
            'created_by'    => $this->adminUser()->id,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/movements');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);
    }

    /** Req 23.4 — movements can be filtered by movement_type */
    public function test_movements_filtered_by_type(): void
    {
        $warehouse = Warehouse::create(['name' => 'Filter Movement WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        $stock = Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 100,
        ]);

        StockMovement::create([
            'stock_id'      => $stock->id,
            'movement_type' => 'intake',
            'qty_change'    => 100,
        ]);

        StockMovement::create([
            'stock_id'      => $stock->id,
            'movement_type' => 'adjustment',
            'qty_change'    => -5,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/movements?movement_type=adjustment');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('total'));
    }

    // ─── Req 6.3: Manual Adjustment ──────────────────────────────────────────

    /** Req 6.3 — adjustment increases stock and logs movement */
    public function test_adjustment_increases_stock_and_logs_movement(): void
    {
        $warehouse = Warehouse::create(['name' => 'Adjust WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => 5,
                'notes'        => 'Manual count correction',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('stock.qty', 15);

        $this->assertDatabaseHas('stocks', [
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 15,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'intake',   // positive qty_change → 'intake'
            'qty_change'    => 5,
            'notes'         => 'Manual count correction',
        ]);
    }

    /** Req 6.3 — adjustment decreases stock and logs movement */
    public function test_adjustment_decreases_stock_and_logs_movement(): void
    {
        $warehouse = Warehouse::create(['name' => 'Decrease WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 20,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => -8,
                'notes'        => 'Damaged goods removal',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('stock.qty', 12);

        $this->assertDatabaseHas('stock_movements', [
            'movement_type' => 'adjustment',
            'qty_change'    => -8,
        ]);
    }

    /** Req 6.3 — adjustment that results in negative stock returns 422 */
    public function test_adjustment_resulting_in_negative_stock_returns_422(): void
    {
        $warehouse = Warehouse::create(['name' => 'Negative WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 5,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => -10,
            ])
            ->assertStatus(422);
    }

    /** Req 6.3 — adjustment with qty_change=0 returns 422 */
    public function test_adjustment_with_zero_qty_change_returns_422(): void
    {
        $warehouse = Warehouse::create(['name' => 'Zero WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => 0,
            ])
            ->assertStatus(422);
    }

    /** Req 6.3 — adjustment creates stock record if not exists */
    public function test_adjustment_creates_stock_if_not_exists(): void
    {
        $warehouse = Warehouse::create(['name' => 'New Stock WH', 'is_active' => true]);
        $variant   = $this->makeVariant();

        $this->assertDatabaseMissing('stocks', [
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [
                'variant_id'   => $variant->id,
                'warehouse_id' => $warehouse->id,
                'qty_change'   => 15,
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('stocks', [
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 15,
        ]);
    }

    /** Req 6.3 — adjustment requires valid variant_id and warehouse_id */
    public function test_adjustment_validates_required_fields(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/adjust', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['variant_id', 'warehouse_id', 'qty_change']);
    }
}
