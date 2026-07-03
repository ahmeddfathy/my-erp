<?php

namespace Tests\Feature\Accounting;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Accounting\Models\Campaign;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;

/**
 * Feature tests for ProfitabilityService.
 * Validates: Requirements 20.1, 20.2, 20.3, 20.4, 20.5
 * Properties: 12 (net_profit = revenue - costs), 13 (margin bounds), 14 (return_rate bounds)
 */
class ProfitabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function accountant(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('accountant');
        return $user;
    }

    private function makeStore(): Store
    {
        return Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);
    }

    private function makeVariant(float $costPrice = 50.0): ProductVariant
    {
        $product = Product::create(['name' => 'Product-' . uniqid(), 'is_active' => true]);
        return ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200.0,
            'cost_price'    => $costPrice,
        ]);
    }

    private function makeOrder(Store $store, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل تجريبي',
            'customer_phone'   => '01000000000',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 300.0,
        ], $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // forOrder() — Req 20.1, 20.4 / Property 12, 13
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function for_order_returns_required_fields()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(50.0);

        $order = $this->makeOrder($store, [
            'total_amount'    => 300.0,
            'discount_amount' => 20.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 140.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        $response->assertJsonStructure([
            'order_id', 'order_number',
            'revenue', 'product_cost', 'shipping_cost',
            'ad_spend', 'return_rate', 'net_profit', 'margin',
        ]);
    }

    /** @test */
    public function for_order_calculates_revenue_as_total_minus_discount()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(50.0);

        $order = $this->makeOrder($store, [
            'total_amount'    => 500.0,
            'discount_amount' => 50.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 450.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        // revenue = 500 - 50 = 450
        $this->assertEquals(450.0, $response->json('revenue'));
    }

    /** @test */
    public function for_order_net_profit_equals_revenue_minus_product_cost_minus_shipping()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(80.0); // cost_price = 80

        $order = $this->makeOrder($store, [
            'total_amount'    => 400.0,
            'discount_amount' => 0.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 200.0]);

        // Add shipment with shipping cost
        Shipment::create([
            'waybill_number'      => 'WB' . uniqid(),
            'order_id'            => $order->id,
            'type'                => 'manual',
            'status'              => 'delivered',
            'shipping_cost'       => 30.0,
            'cost_diff_alerted'   => false,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        // revenue = 400 - 0 = 400
        // product_cost = 2 * 80 = 160
        // shipping_cost = 30
        // net_profit = 400 - 160 - 30 = 210
        $this->assertEquals(400.0, $response->json('revenue'));
        $this->assertEquals(160.0, $response->json('product_cost'));
        $this->assertEquals(30.0,  $response->json('shipping_cost'));
        $this->assertEquals(210.0, $response->json('net_profit'));
    }

    /**
     * @test
     * Property 12: net_profit = revenue - product_cost - shipping_cost
     * Validates: Requirements 20.1
     */
    public function for_order_net_profit_formula_is_correct()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(100.0);

        $order = $this->makeOrder($store, [
            'total_amount'    => 600.0,
            'discount_amount' => 100.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 3, 'unit_price' => 166.67]);

        Shipment::create([
            'waybill_number'    => 'WB' . uniqid(),
            'order_id'          => $order->id,
            'type'              => 'manual',
            'status'            => 'delivered',
            'shipping_cost'     => 50.0,
            'cost_diff_alerted' => false,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        $data         = $response->json();
        $expectedProfit = $data['revenue'] - $data['product_cost'] - $data['shipping_cost'];

        $this->assertEquals(round($expectedProfit, 2), $data['net_profit']);
    }

    /**
     * @test
     * Property 13: margin must be between -100% and 100%
     * Validates: Requirements 20.4
     */
    public function for_order_margin_is_within_bounds()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(500.0); // very high cost

        $order = $this->makeOrder($store, [
            'total_amount'    => 100.0,
            'discount_amount' => 0.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        $margin = $response->json('margin');
        $this->assertGreaterThanOrEqual(-100, $margin);
        $this->assertLessThanOrEqual(100, $margin);
    }

    /** @test */
    public function for_order_uses_actual_cost_over_shipping_cost_when_available()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(50.0);

        $order = $this->makeOrder($store);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 300.0]);

        Shipment::create([
            'waybill_number'    => 'WB' . uniqid(),
            'order_id'          => $order->id,
            'type'              => 'manual',
            'status'            => 'delivered',
            'shipping_cost'     => 30.0,
            'actual_cost'       => 45.0, // actual_cost takes priority
            'cost_diff_alerted' => false,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        $this->assertEquals(45.0, $response->json('shipping_cost'));
    }

    /** @test */
    public function for_order_returns_zero_shipping_when_no_shipment()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(50.0);

        $order = $this->makeOrder($store);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 300.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/order/{$order->id}")
            ->assertOk();

        $this->assertEquals(0, $response->json('shipping_cost'));
        $this->assertEquals(0, $response->json('ad_spend'));
        $this->assertEquals(0, $response->json('return_rate'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // forProduct() — Req 20.2, 20.4, 20.5 / Property 13, 14
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function for_product_returns_required_fields()
    {
        $user    = $this->accountant();
        $product = Product::create(['name' => 'Shoes-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200.0,
            'cost_price'    => 80.0,
        ]);

        $store = $this->makeStore();
        $order = $this->makeOrder($store, ['current_status' => 'delivered']);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/product/{$product->id}")
            ->assertOk();

        $response->assertJsonStructure([
            'product_id', 'total_orders',
            'revenue', 'product_cost', 'shipping_cost',
            'ad_spend', 'return_rate', 'net_profit', 'margin',
        ]);
    }

    /** @test */
    public function for_product_includes_ad_spend_from_campaigns()
    {
        $user    = $this->accountant();
        $product = Product::create(['name' => 'Shoes-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 300.0,
            'cost_price'    => 100.0,
        ]);

        $store = $this->makeStore();
        $order = $this->makeOrder($store, ['total_amount' => 300.0, 'current_status' => 'delivered']);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 300.0]);

        // Create campaign linked to this product
        Campaign::create([
            'name'          => 'Product Campaign',
            'product_id'    => $product->id,
            'platform'      => 'facebook',
            'budget'        => 200.0,
            'start_date'    => '2026-01-01',
            'end_date'      => '2026-01-31',
            'duration_days' => 31,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/product/{$product->id}")
            ->assertOk();

        $this->assertEquals(200.0, $response->json('ad_spend'));
        // net_profit = revenue - product_cost - shipping_cost - ad_spend
        $expectedNetProfit = $response->json('revenue')
            - $response->json('product_cost')
            - $response->json('shipping_cost')
            - $response->json('ad_spend');
        $this->assertEquals(round($expectedNetProfit, 2), $response->json('net_profit'));
    }

    /** @test */
    public function for_product_supports_date_range_filter()
    {
        $user    = $this->accountant();
        $product = Product::create(['name' => 'Shoes-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200.0,
            'cost_price'    => 50.0,
        ]);

        $store = $this->makeStore();

        // Order in June
        $orderJune = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'remaining_amount' => 200.0,
        ]);
        $orderJune->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);
        // Force created_at to June
        \DB::table('orders')->where('id', $orderJune->id)->update(['created_at' => '2026-06-15 10:00:00']);

        // Order in August
        $orderAug = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'remaining_amount' => 200.0,
        ]);
        $orderAug->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);
        // Force created_at to August
        \DB::table('orders')->where('id', $orderAug->id)->update(['created_at' => '2026-08-15 10:00:00']);

        // Filter to June only
        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/product/{$product->id}?date_from=2026-06-01&date_to=2026-06-30")
            ->assertOk();

        // Only June order should be counted
        $this->assertEquals(1, $response->json('total_orders'));
        $this->assertEquals(200.0, $response->json('revenue'));
    }

    /**
     * @test
     * Property 14: return_rate must be between 0% and 100%
     * Validates: Requirements 20.2
     */
    public function for_product_return_rate_is_within_bounds()
    {
        $user    = $this->accountant();
        $product = Product::create(['name' => 'Shoes-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200.0,
            'cost_price'    => 50.0,
        ]);

        $store = $this->makeStore();
        $order = $this->makeOrder($store, ['current_status' => 'delivered']);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/product/{$product->id}")
            ->assertOk();

        $returnRate = $response->json('return_rate');
        $this->assertGreaterThanOrEqual(0, $returnRate);
        $this->assertLessThanOrEqual(100, $returnRate);
    }

    /**
     * @test
     * Property 13: margin must be between -100% and 100%
     * Validates: Requirements 20.4
     */
    public function for_product_margin_is_within_bounds()
    {
        $user    = $this->accountant();
        $product = Product::create(['name' => 'Shoes-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100.0,
            'cost_price'    => 800.0, // very high cost to force negative margin
        ]);

        $store = $this->makeStore();
        $order = $this->makeOrder($store, ['total_amount' => 100.0, 'current_status' => 'delivered']);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/product/{$product->id}")
            ->assertOk();

        $margin = $response->json('margin');
        $this->assertGreaterThanOrEqual(-100, $margin);
        $this->assertLessThanOrEqual(100, $margin);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // forStore() — Req 20.3, 20.4, 20.5 / Property 13
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function for_store_returns_required_fields()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        $response->assertJsonStructure([
            'store_id', 'total_orders',
            'revenue', 'product_cost', 'shipping_cost',
            'ad_spend', 'other_expenses', 'net_profit', 'margin',
        ]);
    }

    /** @test */
    public function for_store_calculates_net_profit_correctly()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(100.0);

        $order = $this->makeOrder($store, [
            'total_amount'    => 500.0,
            'discount_amount' => 50.0,
            'current_status'  => 'delivered',
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 2, 'unit_price' => 225.0]);

        Shipment::create([
            'waybill_number'    => 'WB' . uniqid(),
            'order_id'          => $order->id,
            'type'              => 'manual',
            'status'            => 'delivered',
            'shipping_cost'     => 40.0,
            'cost_diff_alerted' => false,
        ]);

        Campaign::create([
            'name'          => 'Store Campaign',
            'store_id'      => $store->id,
            'platform'      => 'instagram',
            'budget'        => 100.0,
            'start_date'    => '2026-01-01',
            'end_date'      => '2026-01-31',
            'duration_days' => 31,
        ]);

        Expense::create([
            'category'     => 'rent',
            'amount'       => 200.0,
            'description'  => 'Monthly rent',
            'expense_date' => today(),
            'store_id'     => $store->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        // revenue = 500 - 50 = 450
        // product_cost = 2 * 100 = 200
        // shipping_cost = 40
        // ad_spend = 100
        // other_expenses = 200
        // net_profit = 450 - 200 - 40 - 100 - 200 = -90
        $this->assertEquals(450.0, $response->json('revenue'));
        $this->assertEquals(200.0, $response->json('product_cost'));
        $this->assertEquals(40.0,  $response->json('shipping_cost'));
        $this->assertEquals(100.0, $response->json('ad_spend'));
        $this->assertEquals(200.0, $response->json('other_expenses'));
        $this->assertEquals(-90.0, $response->json('net_profit'));
    }

    /** @test */
    public function for_store_includes_ad_spend_from_campaigns()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant();

        // Need at least one delivered order for the store to avoid early return
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 200.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);

        Campaign::create([
            'name'          => 'Store Ad',
            'store_id'      => $store->id,
            'platform'      => 'google',
            'budget'        => 500.0,
            'start_date'    => '2026-01-01',
            'end_date'      => '2026-01-31',
            'duration_days' => 31,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        $this->assertEquals(500.0, $response->json('ad_spend'));
    }

    /** @test */
    public function for_store_supports_date_range_filter()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(50.0);

        // Order in June
        $orderJune = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 300.0,
            'discount_amount'  => 0,
            'remaining_amount' => 300.0,
        ]);
        $orderJune->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 300.0]);
        \DB::table('orders')->where('id', $orderJune->id)->update(['created_at' => '2026-06-15 10:00:00']);

        // Order in September
        $orderSep = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 400.0,
            'discount_amount'  => 0,
            'remaining_amount' => 400.0,
        ]);
        $orderSep->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 400.0]);
        \DB::table('orders')->where('id', $orderSep->id)->update(['created_at' => '2026-09-15 10:00:00']);

        // Filter to June only
        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}?date_from=2026-06-01&date_to=2026-06-30")
            ->assertOk();

        $this->assertEquals(1, $response->json('total_orders'));
        $this->assertEquals(300.0, $response->json('revenue'));
    }

    /**
     * @test
     * Property 13: margin must be between -100% and 100%
     * Validates: Requirements 20.4
     */
    public function for_store_margin_is_within_bounds()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant(1000.0); // very high cost

        $order = $this->makeOrder($store, ['total_amount' => 100.0, 'current_status' => 'delivered']);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.0]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        $margin = $response->json('margin');
        $this->assertGreaterThanOrEqual(-100, $margin);
        $this->assertLessThanOrEqual(100, $margin);
    }

    /** @test */
    public function for_store_excludes_marketing_expenses_from_other_expenses()
    {
        $user    = $this->accountant();
        $store   = $this->makeStore();
        $variant = $this->makeVariant();

        // Need at least one delivered order
        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 200.0,
        ]);
        $order->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 200.0]);

        // Marketing expense — should NOT appear in other_expenses
        Expense::create([
            'category'     => 'marketing',
            'amount'       => 300.0,
            'description'  => 'Facebook ads',
            'expense_date' => today(),
            'store_id'     => $store->id,
        ]);

        // Non-marketing expense — should appear in other_expenses
        Expense::create([
            'category'     => 'rent',
            'amount'       => 500.0,
            'description'  => 'Office rent',
            'expense_date' => today(),
            'store_id'     => $store->id,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        $this->assertEquals(500.0, $response->json('other_expenses'));
    }

    /** @test */
    public function for_store_returns_zero_values_when_no_orders()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/profitability/store/{$store->id}")
            ->assertOk();

        $this->assertEquals(0, $response->json('total_orders'));
        $this->assertEquals(0.0, $response->json('revenue'));
        $this->assertEquals(0.0, $response->json('net_profit'));
        $this->assertEquals(0, $response->json('margin'));
    }
}
