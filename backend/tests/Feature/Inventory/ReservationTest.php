<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Exceptions\InsufficientStockException;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\InventoryWarehouse\Services\ReservationService;

/**
 * Feature tests for ReservationService.
 * Validates: Requirements 6.7, 10.6, 23.2
 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected ReservationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->service = app(ReservationService::class);
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->first();
    }

    private function makeStockedVariant(int $qty = 20): array
    {
        $product   = Product::create(['name' => 'Test Product ' . uniqid(), 'is_active' => true]);
        $variant   = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100,
        ]);
        $warehouse = Warehouse::create(['name' => 'WH-' . uniqid(), 'is_active' => true]);
        $stock     = Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => $qty,
        ]);

        return compact('variant', 'warehouse', 'stock');
    }

    // ─── Req 6.7: Successful reservation ─────────────────────────────────────

    /** Req 6.7 — successful reserve deducts stock and logs reservation movement */
    public function test_reserve_deducts_stock_and_logs_reservation_movement(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse, 'stock' => $stock] = $this->makeStockedVariant(20);

        $this->actingAs($this->adminUser(), 'sanctum');

        $this->service->reserve(1001, [
            ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 5],
        ]);

        // Stock deducted
        $this->assertDatabaseHas('stocks', [
            'id'  => $stock->id,
            'qty' => 15,
        ]);

        // Reservation movement logged with negative qty_change
        $this->assertDatabaseHas('stock_movements', [
            'stock_id'       => $stock->id,
            'movement_type'  => 'reservation',
            'qty_change'     => -5,
            'reference_type' => 'order',
            'reference_id'   => 1001,
        ]);
    }

    /** Req 6.7 — reserve returns correct result array */
    public function test_reserve_returns_result_array(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse] = $this->makeStockedVariant(10);

        $this->actingAs($this->adminUser(), 'sanctum');

        $result = $this->service->reserve(2001, [
            ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 3],
        ]);

        $this->assertCount(1, $result);
        $this->assertEquals($variant->id, $result[0]['variant_id']);
        $this->assertEquals(3, $result[0]['qty_reserved']);
        $this->assertEquals(7, $result[0]['stock_after']);
    }

    // ─── Req 6.7: Insufficient stock ─────────────────────────────────────────

    /** Req 6.7 — reserve throws InsufficientStockException when stock is insufficient */
    public function test_reserve_throws_insufficient_stock_exception(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse] = $this->makeStockedVariant(3);

        $this->actingAs($this->adminUser(), 'sanctum');

        $this->expectException(InsufficientStockException::class);

        $this->service->reserve(3001, [
            ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 10],
        ]);
    }

    /** Req 6.7, 23.2 — reserve rolls back transaction on insufficient stock (no stock change) */
    public function test_reserve_rolls_back_on_insufficient_stock(): void
    {
        ['variant' => $v1, 'warehouse' => $wh1] = $this->makeStockedVariant(10);
        ['variant' => $v2, 'warehouse' => $wh2] = $this->makeStockedVariant(2);

        $this->actingAs($this->adminUser(), 'sanctum');

        try {
            $this->service->reserve(4001, [
                ['variant_id' => $v1->id, 'warehouse_id' => $wh1->id, 'qty' => 5],
                ['variant_id' => $v2->id, 'warehouse_id' => $wh2->id, 'qty' => 10], // insufficient
            ]);
        } catch (InsufficientStockException $e) {
            // expected
        }

        // First item stock must NOT be changed (transaction rolled back)
        $this->assertDatabaseHas('stocks', ['variant_id' => $v1->id, 'qty' => 10]);

        // No movements logged
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id'   => 4001,
        ]);
    }

    /** Req 6.7 — reserve via API returns 422 on insufficient stock */
    public function test_reserve_api_returns_422_on_insufficient_stock(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse] = $this->makeStockedVariant(2);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/reservations', [
                'order_id' => 5001,
                'items'    => [
                    ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 50],
                ],
            ])
            ->assertStatus(422);

        // Stock unchanged
        $this->assertDatabaseHas('stocks', ['variant_id' => $variant->id, 'qty' => 2]);
    }

    // ─── Req 10.6: Release reservation ───────────────────────────────────────

    /** Req 10.6 — release restores stock and logs release movement */
    public function test_release_restores_stock_and_logs_release_movement(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse, 'stock' => $stock] = $this->makeStockedVariant(20);

        $this->actingAs($this->adminUser(), 'sanctum');

        // First reserve
        $this->service->reserve(6001, [
            ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 8],
        ]);

        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'qty' => 12]);

        // Then release
        $this->service->release(6001);

        // Stock restored
        $this->assertDatabaseHas('stocks', ['id' => $stock->id, 'qty' => 20]);

        // Release movement logged with positive qty_change
        $this->assertDatabaseHas('stock_movements', [
            'stock_id'       => $stock->id,
            'movement_type'  => 'release',
            'qty_change'     => 8,
            'reference_type' => 'order',
            'reference_id'   => 6001,
        ]);
    }

    /** Req 10.6 — release for order with no reservations does nothing (no exception) */
    public function test_release_for_order_with_no_reservations_does_nothing(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum');

        // Should not throw
        $this->service->release(9999);

        // No movements created
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id'   => 9999,
        ]);
    }

    /** Req 10.6 — release via API returns 200 */
    public function test_release_api_returns_200(): void
    {
        ['variant' => $variant, 'warehouse' => $warehouse] = $this->makeStockedVariant(15);

        $this->actingAs($this->adminUser(), 'sanctum');

        $this->service->reserve(7001, [
            ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 5],
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/reservations/7001/release')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Reservation released successfully');
    }

    // ─── Req 23.2: DB::transaction usage ─────────────────────────────────────

    /** Req 23.2 — reserve uses DB transaction (partial failure rolls back all) */
    public function test_reserve_transaction_rolls_back_all_on_failure(): void
    {
        ['variant' => $v1, 'warehouse' => $wh1] = $this->makeStockedVariant(10);
        ['variant' => $v2, 'warehouse' => $wh2] = $this->makeStockedVariant(1);

        $this->actingAs($this->adminUser(), 'sanctum');

        try {
            $this->service->reserve(8001, [
                ['variant_id' => $v1->id, 'warehouse_id' => $wh1->id, 'qty' => 5],
                ['variant_id' => $v2->id, 'warehouse_id' => $wh2->id, 'qty' => 5], // will fail
            ]);
        } catch (InsufficientStockException $e) {
            // expected
        }

        // Both stocks must remain unchanged
        $this->assertDatabaseHas('stocks', ['variant_id' => $v1->id, 'qty' => 10]);
        $this->assertDatabaseHas('stocks', ['variant_id' => $v2->id, 'qty' => 1]);

        // Zero movements
        $this->assertEquals(0, StockMovement::where('reference_id', 8001)->count());
    }
}
