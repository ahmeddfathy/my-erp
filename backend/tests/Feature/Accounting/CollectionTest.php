<?php

namespace Tests\Feature\Accounting;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;

/**
 * Feature tests for Collection (financial closure) module.
 * Validates: Requirements 19.1, 19.2, 19.3, 19.4
 */
class CollectionTest extends TestCase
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

    private function makeDeliveredOrder(): Order
    {
        $store   = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);
        $product = Product::create(['name' => 'Product-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200.0,
        ]);

        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'delivered',
            'customer_name'    => 'عميل تجريبي',
            'customer_phone'   => '01000000000',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 200.0,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 1,
            'unit_price' => 200.0,
        ]);

        return $order;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 19.1 — store() creates Collection and leaves order status unchanged
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_creates_collection_without_changing_order_status()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'collected',
                'collected_amount' => 200.0,
            ])
            ->assertCreated()
            ->assertJsonPath('collection.financial_status', 'collected');

        $this->assertDatabaseHas('collections', [
            'order_id'         => $order->id,
            'financial_status' => 'collected',
        ]);

        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'current_status' => 'delivered',
        ]);
    }

    /** @test */
    public function it_leaves_order_status_untouched_for_all_financial_statuses()
    {
        $user = $this->accountant();

        foreach (['collected', 'returned', 'exchanged'] as $status) {
            $order = $this->makeDeliveredOrder();

            $this->actingAs($user)
                ->postJson('/api/accounting/collections', [
                    'order_id'         => $order->id,
                    'financial_status' => $status,
                ])
                ->assertCreated();

            $this->assertDatabaseHas('orders', [
                'id'             => $order->id,
                'current_status' => 'delivered',
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 19.2, 19.3 — UNIQUE constraint: reject second collection with 422
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_rejects_duplicate_collection_with_422()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        // Pre-create a collection directly (bypassing controller) to simulate existing record
        Collection::create([
            'order_id'         => $order->id,
            'financial_status' => 'collected',
            'collected_amount' => 200.0,
        ]);

        // Order still in delivered status but already has a collection — must return 422
        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'returned',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This order already has a collection record');
    }

    /** @test */
    public function controller_prevents_duplicate_order_collection_even_when_database_allows_multiple_references()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        Collection::create([
            'order_id'         => $order->id,
            'financial_status' => 'collected',
            'collected_amount' => 200.0,
        ]);

        $this->assertDatabaseCount('collections', 1);

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'returned',
                'collected_amount' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This order already has a collection record');

        $this->assertDatabaseCount('collections', 1);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 19.1 — reject collection for non-delivered order
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_rejects_collection_for_non_delivered_order()
    {
        $user  = $this->accountant();
        $store = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);

        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'shipped', // not delivered
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 100.0,
            'remaining_amount' => 100.0,
        ]);

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'collected',
            ])
            ->assertUnprocessable();
            // Message is in Arabic — just check status code
    }

    /** @test */
    public function it_rejects_collection_for_new_order()
    {
        $user  = $this->accountant();
        $store = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);

        $order = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'new',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 100.0,
            'remaining_amount' => 100.0,
        ]);

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'collected',
            ])
            ->assertUnprocessable();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 19.4 — pending endpoint returns delivered orders without collection
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function pending_endpoint_returns_delivered_orders_without_collection()
    {
        $user = $this->accountant();

        $deliveredWithoutCollection  = $this->makeDeliveredOrder();
        $deliveredWithoutCollection2 = $this->makeDeliveredOrder();
        $deliveredWithCollection     = $this->makeDeliveredOrder();

        // Create collection for one of them
        Collection::create([
            'order_id'         => $deliveredWithCollection->id,
            'financial_status' => 'collected',
            'collected_amount' => 200.0,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/accounting/collections/pending')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page']);

        $ids = collect($response->json('data'))->pluck('id')->toArray();

        $this->assertContains($deliveredWithoutCollection->id, $ids);
        $this->assertContains($deliveredWithoutCollection2->id, $ids);
        $this->assertNotContains($deliveredWithCollection->id, $ids);
    }

    /** @test */
    public function pending_endpoint_excludes_non_delivered_orders()
    {
        $user  = $this->accountant();
        $store = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);

        // Create a shipped order (not delivered)
        $shippedOrder = Order::create([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'shipped',
            'customer_name'    => 'عميل',
            'customer_phone'   => '01000000000',
            'total_amount'     => 100.0,
            'remaining_amount' => 100.0,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/accounting/collections/pending')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertNotContains($shippedOrder->id, $ids);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // index() and show() — basic listing
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_can_list_collections_with_pagination()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        Collection::create([
            'order_id'         => $order->id,
            'financial_status' => 'collected',
            'collected_amount' => 200.0,
        ]);

        $this->actingAs($user)
            ->getJson('/api/accounting/collections')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    /** @test */
    public function it_can_show_a_single_collection()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        $collection = Collection::create([
            'order_id'         => $order->id,
            'financial_status' => 'collected',
            'collected_amount' => 200.0,
        ]);

        $this->actingAs($user)
            ->getJson("/api/accounting/collections/{$collection->id}")
            ->assertOk()
            ->assertJsonPath('id', $collection->id)
            ->assertJsonPath('financial_status', 'collected');
    }

    /** @test */
    public function it_validates_required_fields_on_store()
    {
        $user = $this->accountant();

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order_id', 'financial_status']);
    }

    /** @test */
    public function it_validates_financial_status_enum()
    {
        $user  = $this->accountant();
        $order = $this->makeDeliveredOrder();

        $this->actingAs($user)
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'invalid_status',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['financial_status']);
    }
}
