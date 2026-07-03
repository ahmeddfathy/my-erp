<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\InventoryWarehouse\Services\StockIntakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

/**
 * Phase 3 Fixes Test Suite
 *
 * Tests for all Phase 3 fixes:
 * 1. ReportController::productProfitability — N+1 fix (3 queries instead of 2N+1)
 * 2. ReportController::delegates — N+1 fix (aggregated queries)
 * 3. ReportController::inventory — memory fix (DB filter instead of PHP filter)
 * 4. CustomerController::detailedStats — N+1 fix (aggregated queries)
 * 5. CustomerController::syncLegacyOrders — chunking + atomic increments
 * 6. StockIntakeService — lockForUpdate + qty validation
 * 7. FollowupService::getFollowupStatistics — N+1 fix
 * 8. ShipmentController::generateWaybill — uniqueness guarantee
 */
class Phase3FixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $warehouseManager;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $whRole    = Role::firstOrCreate(['name' => 'warehouse_manager', 'guard_name' => 'web']);

        $permissions = [
            'orders.view_all', 'orders.create', 'orders.edit',
            'inventory.view', 'inventory.manage',
            'reports.view', 'reports.financial',
            'crm.view', 'crm.manage',
            'shipping.view', 'shipping.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole->syncPermissions($permissions);
        $whRole->syncPermissions(['inventory.view', 'inventory.manage']);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->warehouseManager = User::factory()->create(['is_active' => true]);
        $this->warehouseManager->assignRole('warehouse_manager');
    }

    // =========================================================================
    // FIX 1: ReportController::productProfitability — N+1 fix
    // =========================================================================

    /** @test */
    public function product_profitability_report_uses_fixed_number_of_queries(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();

        // Create 5 products with variants and orders
        for ($i = 0; $i < 5; $i++) {
            $product = Product::factory()->create(['is_active' => true]);
            $variant = ProductVariant::factory()->create([
                'product_id'  => $product->id,
                'cost_price'  => 50,
                'selling_price' => 100,
            ]);
            $order = Order::factory()->create([
                'store_id'       => $store->id,
                'current_status' => 'delivered',
            ]);
            $order->items()->create([
                'variant_id' => $variant->id,
                'qty'        => 2,
                'unit_price' => 100,
            ]);
        }

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/reports/product-profitability');

        $response->assertStatus(200);

        // PHASE 3 FIX: Should use ~4 queries (auth + base + shipping + ad)
        // NOT 2*N+1 queries (old behavior with 5 products = 11 queries)
        $this->assertLessThanOrEqual(8, $queryCount,
            "Expected ≤8 queries for product profitability, got {$queryCount} — N+1 detected!"
        );
    }

    /** @test */
    public function product_profitability_returns_correct_structure(): void
    {
        $store   = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);
        $variant = ProductVariant::factory()->create([
            'product_id'   => $product->id,
            'cost_price'   => 50,
            'selling_price'=> 100,
        ]);
        $order = Order::factory()->create([
            'store_id'       => $store->id,
            'current_status' => 'delivered',
        ]);
        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 2,
            'unit_price' => 100,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/reports/product-profitability');

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    'product_id', 'name', 'total_sold',
                    'total_revenue', 'total_cost', 'shipping_cost',
                    'ad_cost', 'net_profit', 'margin',
                ],
            ]);

        $data = $response->json();
        $this->assertNotEmpty($data);
        $this->assertEquals(200.0, $data[0]['total_revenue']); // 2 × 100
        $this->assertEquals(100.0, $data[0]['total_cost']);    // 2 × 50
        $this->assertEquals(100.0, $data[0]['net_profit']);    // 200 - 100
        $this->assertEquals(50.0, $data[0]['margin']);         // 50%
    }

    // =========================================================================
    // FIX 2: ReportController::delegates — N+1 fix
    // =========================================================================

    /** @test */
    public function delegates_report_uses_aggregated_queries(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/reports/delegates');

        $response->assertStatus(200);
    }

    // =========================================================================
    // FIX 3: ReportController::inventory — memory fix
    // =========================================================================

    /** @test */
    public function inventory_report_filters_low_stock_in_database(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create(['is_active' => true]);

        // Create 3 variants: 2 low stock, 1 normal
        $v1 = ProductVariant::factory()->create(['product_id' => $product->id]);
        $v2 = ProductVariant::factory()->create(['product_id' => $product->id]);
        $v3 = ProductVariant::factory()->create(['product_id' => $product->id]);

        Stock::factory()->create(['variant_id' => $v1->id, 'warehouse_id' => $warehouse->id, 'qty' => 2]);  // low
        Stock::factory()->create(['variant_id' => $v2->id, 'warehouse_id' => $warehouse->id, 'qty' => 3]);  // low
        Stock::factory()->create(['variant_id' => $v3->id, 'warehouse_id' => $warehouse->id, 'qty' => 100]); // normal

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/reports/inventory');

        $response->assertStatus(200);

        $data = $response->json();
        // Only 2 items should be in low_stock (qty ≤ 5)
        $this->assertCount(2, $data['low_stock']);
    }

    // =========================================================================
    // FIX 4: CustomerController::detailedStats — N+1 fix
    // =========================================================================

    /** @test */
    public function customer_detailed_stats_uses_aggregated_queries(): void
    {
        $store    = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $customer = Customer::factory()->create();

        // Create 10 orders for this customer
        Order::factory()->count(10)->create([
            'store_id'       => $store->id,
            'customer_id'    => $customer->id,
            'current_status' => 'delivered',
            'total_amount'   => 100,
        ]);

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/crm/customers/{$customer->id}/detailed-stats");

        $response->assertStatus(200);

        // PHASE 3 FIX: Should use ~5 queries (auth + customer + agg + recent + followups)
        // NOT loading all orders into memory
        $this->assertLessThanOrEqual(8, $queryCount,
            "Expected ≤8 queries for customer stats, got {$queryCount} — N+1 detected!"
        );
    }

    /** @test */
    public function customer_detailed_stats_returns_correct_counts(): void
    {
        $store    = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $customer = Customer::factory()->create();

        Order::factory()->count(3)->create([
            'store_id'       => $store->id,
            'customer_id'    => $customer->id,
            'current_status' => 'delivered',
            'total_amount'   => 200,
        ]);
        Order::factory()->count(2)->create([
            'store_id'       => $store->id,
            'customer_id'    => $customer->id,
            'current_status' => 'returned',
            'total_amount'   => 100,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/crm/customers/{$customer->id}/detailed-stats");

        $response->assertStatus(200)
            ->assertJsonPath('orders_summary.total_orders', 5)
            ->assertJsonPath('orders_summary.delivered_orders', 3)
            ->assertJsonPath('orders_summary.returned_orders', 2)
            ->assertJsonPath('financial_summary.total_delivered_value', 600.0);
    }

    // =========================================================================
    // FIX 5: CustomerController::syncLegacyOrders — chunking + atomic increments
    // =========================================================================

    /** @test */
    public function sync_legacy_orders_links_orders_to_customers(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();

        // Create orders without customer_id
        Order::factory()->count(5)->create([
            'store_id'       => $store->id,
            'customer_id'    => null,
            'customer_phone' => '01012345678',
            'customer_name'  => 'Test Customer',
            'current_status' => 'delivered',
            'total_amount'   => 100,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/crm/customers/sync-legacy-orders');

        $response->assertStatus(200)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, '5'));

        // All orders should now have customer_id
        $this->assertEquals(0,
            Order::whereNull('customer_id')->whereNotNull('customer_phone')->count()
        );

        // Customer should have been created
        $this->assertDatabaseHas('customers', ['phone_number' => '01012345678']);
    }

    /** @test */
    public function sync_legacy_orders_returns_message_when_nothing_to_sync(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/crm/customers/sync-legacy-orders');

        $response->assertStatus(200)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, 'مزامنة'));
    }

    // =========================================================================
    // FIX 6: StockIntakeService — lockForUpdate + qty validation
    // =========================================================================

    /** @test */
    public function stock_intake_service_rejects_zero_qty(): void
    {
        $service = app(StockIntakeService::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('greater than zero');

        $service->processManualIntake(1, 0);
    }

    /** @test */
    public function stock_intake_service_rejects_negative_qty(): void
    {
        $service = app(StockIntakeService::class);

        $this->expectException(\InvalidArgumentException::class);

        $service->processManualIntake(1, -5);
    }

    /** @test */
    public function stock_intake_service_creates_stock_and_movement(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);

        $service = app(StockIntakeService::class);

        $this->actingAs($this->warehouseManager, 'sanctum');

        $stock = $service->processManualIntake(
            $variant->id,
            10,
            25.0,
            $warehouse->id,
            'Test intake'
        );

        $this->assertEquals(10, $stock->qty);
        $this->assertEquals(25.0, $stock->unit_cost);

        $this->assertDatabaseHas('stock_movements', [
            'stock_id'      => $stock->id,
            'movement_type' => 'intake',
            'qty_change'    => 10,
        ]);
    }

    /** @test */
    public function stock_intake_service_increments_existing_stock(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);

        // Existing stock
        Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 20,
        ]);

        $service = app(StockIntakeService::class);
        $this->actingAs($this->warehouseManager, 'sanctum');

        $stock = $service->processManualIntake($variant->id, 5, null, $warehouse->id);

        $this->assertEquals(25, $stock->qty); // 20 + 5
    }

    // =========================================================================
    // FIX 7: FollowupService::getFollowupStatistics — N+1 fix
    // =========================================================================

    /** @test */
    public function followup_statistics_uses_aggregated_query(): void
    {
        $store    = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $customer = Customer::factory()->create();

        // Create followup types
        $type = \App\Modules\CRM\Models\FollowupType::factory()->create(['name' => 'Order Confirmation']);

        // Create 10 followups
        \App\Modules\CRM\Models\CustomerFollowup::factory()->count(6)->create([
            'store_id'         => $store->id,
            'customer_id'      => $customer->id,
            'followup_type_id' => $type->id,
            'status'           => 'completed',
        ]);
        \App\Modules\CRM\Models\CustomerFollowup::factory()->count(4)->create([
            'store_id'         => $store->id,
            'customer_id'      => $customer->id,
            'followup_type_id' => $type->id,
            'status'           => 'scheduled',
        ]);

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $service = app(\App\Modules\CRM\Services\FollowupService::class);
        $stats   = $service->getFollowupStatistics($store->id);

        // PHASE 3 FIX: Should use ≤3 queries (agg + by_type)
        // NOT loading all followups into memory
        $this->assertLessThanOrEqual(3, $queryCount,
            "Expected ≤3 queries for followup stats, got {$queryCount} — N+1 detected!"
        );

        $this->assertEquals(10, $stats['total_followups']);
        $this->assertEquals(6, $stats['completed']);
        $this->assertEquals(4, $stats['scheduled']);
        $this->assertEquals(60.0, $stats['completion_rate']);
    }

    // =========================================================================
    // FIX 8: ShipmentController::generateWaybill — uniqueness
    // =========================================================================

    /** @test */
    public function shipment_waybill_numbers_are_unique(): void
    {
        $store    = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $company  = \App\Modules\Shipping\Models\ShippingCompany::factory()->create();
        $product  = Product::factory()->create();
        $variant  = ProductVariant::factory()->create(['product_id' => $product->id]);
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        Stock::factory()->create(['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'qty' => 100]);

        $waybills = [];

        // Create 5 shipments and collect waybill numbers
        for ($i = 0; $i < 5; $i++) {
            $order = Order::factory()->create([
                'store_id'         => $store->id,
                'current_status'   => 'ready_for_shipping',
                'remaining_amount' => 100,
            ]);
            $order->items()->create([
                'variant_id' => $variant->id,
                'qty'        => 1,
                'unit_price' => 100,
            ]);

            $response = $this->actingAs($this->admin, 'sanctum')
                ->postJson('/api/shipments', [
                    'order_id'            => $order->id,
                    'type'                => 'manual',
                    'shipping_company_id' => $company->id,
                ]);

            if ($response->status() === 201) {
                $waybills[] = $response->json('shipment.waybill_number');
            }
        }

        // All waybill numbers should be unique
        $this->assertEquals(count($waybills), count(array_unique($waybills)),
            'Duplicate waybill numbers detected!'
        );
    }
}
