<?php

namespace Tests\Feature\Reports;

use App\Models\User;
use App\Modules\Accounting\Models\Collection as AccountingCollection;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Catalog\Models\Color;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Size;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\OrdersOperations\Models\OrderStatusLog;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\ReturnsExchanges\Models\OrderReturnItem;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingCompany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    // ── helpers ───────────────────────────────────────────────────────────────

    private function makeOrder(array $attrs = []): Order
    {
        return Order::create(array_merge([
            'order_number'    => 'ORD-' . uniqid(),
            'source'          => 'manual',
            'current_status'  => 'new',
            'customer_name'   => 'Test Customer',
            'customer_phone'  => '01000000000',
            'customer_address'=> 'Test Address',
            'governorate'     => 'Cairo',
            'total_amount'    => 200,
            'discount_amount' => 0,
            'deposit_amount'  => 0,
            'remaining_amount'=> 200,
        ], $attrs));
    }

    private function makeVariant(string $sku): ProductVariant
    {
        $product = Product::create(['name' => 'Product ' . $sku, 'is_active' => true]);
        $color   = Color::create(['name' => 'Color-' . $sku, 'hex_code' => '#AABBCC']);
        $size    = Size::create(['name' => 'Size-' . $sku, 'display_order' => 1]);
        return ProductVariant::create([
            'product_id'    => $product->id,
            'color_id'      => $color->id,
            'size_id'       => $size->id,
            'sku'           => $sku,
            'selling_price' => 100,
            'cost_price'    => 50,
        ]);
    }

    // ── 14.1 التقارير التشغيلية وأداء الفريق ─────────────────────────────────

    /** @test */
    public function operational_report_returns_orders_by_status_store_governorate_and_follow_up()
    {
        $store = Store::create(['name' => 'Test Store', 'is_active' => true]);

        $this->makeOrder(['current_status' => 'new', 'store_id' => $store->id, 'governorate' => 'Cairo']);
        $this->makeOrder(['current_status' => 'new', 'store_id' => $store->id, 'governorate' => 'Cairo']);
        $this->makeOrder(['current_status' => 'new', 'store_id' => $store->id, 'governorate' => 'Cairo']);
        $this->makeOrder(['current_status' => 'confirmed', 'store_id' => $store->id, 'governorate' => 'Giza']);
        $this->makeOrder(['current_status' => 'confirmed', 'store_id' => $store->id, 'governorate' => 'Giza']);
        $this->makeOrder([
            'current_status' => 'postponed_by_customer',
            'auto_return_at' => now()->addDays(2),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/operational');

        $response->assertOk()
            ->assertJsonStructure([
                'by_status',
                'by_store',
                'by_governorate',
                'need_follow_up',
                'total_orders',
            ]);

        $this->assertEquals(1, $response->json('need_follow_up'));
        $this->assertEquals(6, $response->json('total_orders'));
    }

    /** @test */
    public function operational_report_supports_date_filtering()
    {
        $old = $this->makeOrder(['current_status' => 'new']);
        $old->created_at = now()->subDays(10);
        $old->save();

        $this->makeOrder(['current_status' => 'new']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/operational?date_from=' . now()->subDays(1)->toDateString()
                . '&date_to=' . now()->toDateString());

        $response->assertOk();
        $this->assertEquals(1, $response->json('total_orders'));
    }

    /** @test */
    public function team_performance_report_returns_confirmed_and_cancelled_with_performance_rate()
    {
        $member = User::factory()->create();
        $member->assignRole('confirmation');

        $order1 = $this->makeOrder(['current_status' => 'confirmed']);
        $order2 = $this->makeOrder(['current_status' => 'cancelled_before_shipping']);

        OrderStatusLog::create(['order_id' => $order1->id, 'to_status' => 'confirmed', 'changed_by' => $member->id]);
        OrderStatusLog::create(['order_id' => $order2->id, 'to_status' => 'cancelled_before_shipping', 'changed_by' => $member->id]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/team-performance');

        $response->assertOk()
            ->assertJsonStructure([
                'confirmed_by_user',
                'cancelled_by_user',
            ]);

        $confirmed = collect($response->json('confirmed_by_user'));
        $memberRow = $confirmed->firstWhere('user_id', $member->id);
        $this->assertNotNull($memberRow);
        $this->assertEquals(1, $memberRow['confirmed_count']);
        $this->assertArrayHasKey('performance_rate', $memberRow);
        // 1 confirmed out of 2 handled = 50%
        $this->assertEquals(50.0, $memberRow['performance_rate']);
    }

    /** @test */
    public function team_performance_report_supports_date_filtering()
    {
        $member = User::factory()->create();
        $member->assignRole('confirmation');

        $order = $this->makeOrder(['current_status' => 'confirmed']);
        $log = OrderStatusLog::create([
            'order_id'   => $order->id,
            'to_status'  => 'confirmed',
            'changed_by' => $member->id,
        ]);
        // Backdate the log
        $log->created_at = now()->subDays(30);
        $log->save();

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/team-performance?date_from=' . now()->subDays(1)->toDateString());

        $response->assertOk();
        $confirmed = collect($response->json('confirmed_by_user'));
        $this->assertNull($confirmed->firstWhere('user_id', $member->id));
    }

    // ── 14.2 تقارير المخزون والمرتجعات ───────────────────────────────────────

    /** @test */
    public function inventory_report_returns_top_selling_least_moving_low_stock_and_need_purchase()
    {
        $variant   = $this->makeVariant('SKU-RPT-001');
        $warehouse = Warehouse::create(['name' => 'Main', 'is_active' => true]);
        Stock::create([
            'variant_id'        => $variant->id,
            'warehouse_id'      => $warehouse->id,
            'qty'               => 0,
            'low_stock_threshold'=> 5,
        ]);

        $order = $this->makeOrder(['current_status' => 'delivered']);
        OrderItem::create(['order_id' => $order->id, 'variant_id' => $variant->id, 'qty' => 3, 'unit_price' => 100]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/inventory');

        $response->assertOk()
            ->assertJsonStructure([
                'top_selling',
                'least_moving',
                'low_stock',
                'need_purchase',
            ]);

        $needPurchase = collect($response->json('need_purchase'));
        $this->assertTrue($needPurchase->contains('sku', 'SKU-RPT-001'));

        $lowStock = collect($response->json('low_stock'));
        $this->assertTrue($lowStock->contains('sku', 'SKU-RPT-001'));
    }

    /** @test */
    public function returns_report_returns_rate_reasons_top_products_and_exchanges()
    {
        $variant = $this->makeVariant('SKU-RPT-002');
        $order   = $this->makeOrder(['current_status' => 'delivered']);

        $return = OrderReturn::create([
            'order_id'        => $order->id,
            'type'            => 'partial',
            'reason'          => 'Wrong size',
            'reason_category' => 'size',
            'status'          => 'approved',
        ]);
        OrderReturnItem::create([
            'order_return_id'   => $return->id,
            'variant_id'        => $variant->id,
            'quantity'          => 1,
            'returned_to_stock' => false,
            'condition'         => 'good',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/returns');

        $response->assertOk()
            ->assertJsonStructure([
                'total_returns',
                'return_rate',
                'by_reason',
                'top_returned_products',
                'total_exchanges',
            ]);

        $this->assertEquals(1, $response->json('total_returns'));
        $byReason = collect($response->json('by_reason'));
        $this->assertTrue($byReason->contains('reason_category', 'size'));
    }

    // ── 14.3 التقارير المالية وربحية المنتج ──────────────────────────────────

    /** @test */
    public function financial_report_returns_all_required_fields()
    {
        Revenue::create(['type' => 'order_payment', 'amount' => 500, 'collected_at' => now()]);
        Expense::create(['category' => 'logistics', 'amount' => 100, 'expense_date' => now()->toDateString(), 'description' => 'Test expense']);

        $company = ShippingCompany::create(['name' => 'DHL', 'is_active' => true]);
        $order   = $this->makeOrder(['current_status' => 'delivered']);
        Shipment::create([
            'waybill_number'      => 'WB260408TEST1',
            'order_id'            => $order->id,
            'shipping_company_id' => $company->id,
            'type'                => 'manual',
            'status'              => 'delivered',
            'shipping_cost'       => 30,
            'actual_cost'         => 35,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/financial');

        $response->assertOk()
            ->assertJsonStructure([
                'total_revenue',
                'total_expenses',
                'net_profit',
                'total_shipping_cost',
                'remaining_on_customers',
                'paid_to_companies',
                'paid_to_delegates',
                'expenses_by_category',
            ]);

        $this->assertEquals(500, $response->json('total_revenue'));
        $this->assertEquals(100, $response->json('total_expenses'));
        $this->assertEquals(30, $response->json('total_shipping_cost'));
        $this->assertEquals(35, $response->json('paid_to_companies'));
        $this->assertEquals(0, $response->json('paid_to_delegates'));
    }

    /** @test */
    public function product_profitability_report_returns_array_with_required_fields()
    {
        $variant = $this->makeVariant('SKU-PROF-001');
        $order   = $this->makeOrder(['current_status' => 'delivered', 'total_amount' => 200, 'discount_amount' => 0]);
        OrderItem::create(['order_id' => $order->id, 'variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 100]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/product-profitability');

        $response->assertOk();
        $results = $response->json();
        $this->assertIsArray($results);

        if (count($results) > 0) {
            $this->assertArrayHasKey('product_id', $results[0]);
            $this->assertArrayHasKey('revenue', $results[0]);
            $this->assertArrayHasKey('net_profit', $results[0]);
            $this->assertArrayHasKey('margin', $results[0]);
        }
    }

    /** @test */
    public function product_profitability_report_calls_profitability_service_for_product()
    {
        $variant = $this->makeVariant('SKU-PROF-002');
        $order   = $this->makeOrder(['current_status' => 'collected_accounting', 'total_amount' => 300]);
        OrderItem::create(['order_id' => $order->id, 'variant_id' => $variant->id, 'qty' => 3, 'unit_price' => 100]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/product-profitability');

        $response->assertOk();
        $results = collect($response->json());
        $productId = $variant->product_id;
        $row = $results->firstWhere('product_id', $productId);
        $this->assertNotNull($row);
        $this->assertEquals(300, $row['revenue']);
    }

    // ── 14.4 تقارير الأوردرات المعلقة ─────────────────────────────────────────
    public function pending_orders_report_returns_reserved_confirmed_late_preparation_and_awaiting_collection()
    {
        $this->makeOrder(['current_status' => 'reserved_confirmed']);

        $this->makeOrder([
            'current_status'       => 'confirmed',
            'preparation_deadline' => now()->subHours(2),
        ]);

        $this->makeOrder(['current_status' => 'delivered']);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/pending-orders');

        $response->assertOk()
            ->assertJsonStructure([
                'reserved_confirmed',
                'reserved_count',
                'late_preparation',
                'late_count',
                'awaiting_collection',
                'awaiting_count',
            ]);

        $this->assertEquals(1, $response->json('reserved_count'));
        $this->assertEquals(1, $response->json('late_count'));
        $this->assertEquals(1, $response->json('awaiting_count'));
    }

    /** @test */
    public function pending_orders_report_excludes_delivered_orders_with_collection()
    {
        $order = $this->makeOrder(['current_status' => 'delivered']);
        AccountingCollection::create([
            'order_id'         => $order->id,
            'financial_status' => 'collected',
            'collected_amount' => 200,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/api/reports/pending-orders');

        $response->assertOk();
        $this->assertEquals(0, $response->json('awaiting_count'));
    }

    // ── حماية الـ Endpoints ───────────────────────────────────────────────────

    /** @test */
    public function reports_require_authentication()
    {
        $this->getJson('/api/reports/operational')->assertUnauthorized();
        $this->getJson('/api/reports/team-performance')->assertUnauthorized();
        $this->getJson('/api/reports/inventory')->assertUnauthorized();
        $this->getJson('/api/reports/returns')->assertUnauthorized();
        $this->getJson('/api/reports/financial')->assertUnauthorized();
        $this->getJson('/api/reports/product-profitability')->assertUnauthorized();
        $this->getJson('/api/reports/delegates')->assertUnauthorized();
        $this->getJson('/api/reports/pending-orders')->assertUnauthorized();
    }

    /** @test */
    public function reports_require_reports_view_permission()
    {
        $user = User::factory()->create();
        $user->assignRole('moderation'); // no reports.view

        $this->actingAs($user)
            ->getJson('/api/reports/operational')
            ->assertForbidden();
    }
}
