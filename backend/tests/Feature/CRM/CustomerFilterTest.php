<?php

namespace Tests\Feature\CRM;

use Tests\TestCase;
use App\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->store = Store::factory()->create();
        $this->user  = User::factory()->create([
            'assigned_store_id' => $this->store->id,
            'is_active'         => true,
        ]);

        // Assign permissions
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->user->givePermissionTo('crm.view');
        $this->user->givePermissionTo('crm.manage');
    }

    /** @test */
    public function it_can_filter_customers_by_search()
    {
        Customer::factory()->create([
            'store_id' => $this->store->id,
            'name' => 'محمد أحمد',
            'phone_number' => '01012345678',
        ]);

        Customer::factory()->create([
            'store_id' => $this->store->id,
            'name' => 'أحمد علي',
            'phone_number' => '01098765432',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?search=محمد');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'محمد أحمد');
    }

    /** @test */
    public function it_can_filter_customers_by_governorate()
    {
        Customer::factory()->create([
            'store_id' => $this->store->id,
            'governorate' => 'القاهرة',
        ]);

        Customer::factory()->create([
            'store_id' => $this->store->id,
            'governorate' => 'الإسكندرية',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?governorate=القاهرة');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_can_filter_customers_by_orders_count()
    {
        $customer1 = Customer::factory()->create([
            'store_id' => $this->store->id,
            'orders_count' => 5,
        ]);

        $customer2 = Customer::factory()->create([
            'store_id' => $this->store->id,
            'orders_count' => 2,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?min_orders=3');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer1->id);
    }

    /** @test */
    public function it_can_filter_customers_by_period()
    {
        // Customer created 2 months ago
        $oldCustomer = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);
        // Force update created_at to 2 months ago
        \Illuminate\Support\Facades\DB::table('customers')
            ->where('id', $oldCustomer->id)
            ->update(['created_at' => now()->subMonths(2)]);

        // Customer created this month
        $newCustomer = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?period=this_month');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_can_filter_customers_with_confirmed_orders()
    {
        $customer1 = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer1->id,
            'current_status' => 'confirmed',
        ]);

        $customer2 = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer2->id,
            'current_status' => 'delivered',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?has_confirmed_orders=true');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer1->id);
    }

    /** @test */
    public function it_can_get_customer_detailed_stats()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        // Create orders with different statuses
        Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
            'current_status' => 'delivered',
            'total_amount' => 500,
        ]);

        Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
            'current_status' => 'confirmed',
            'total_amount' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/crm/customers/{$customer->id}/detailed-stats");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'customer_info',
                'orders_summary' => [
                    'total_orders',
                    'delivered_orders',
                    'confirmed_orders',
                ],
                'financial_summary' => [
                    'total_purchases',
                    'average_order_value',
                ],
                'engagement',
                'recent_orders',
            ])
            ->assertJsonPath('orders_summary.total_orders', 2)
            ->assertJsonPath('orders_summary.delivered_orders', 1)
            ->assertJsonPath('orders_summary.confirmed_orders', 1);
    }

    /** @test */
    public function it_can_combine_multiple_filters()
    {
        $customer1 = Customer::factory()->create([
            'store_id'    => $this->store->id,
            'governorate' => 'القاهرة',
            'orders_count'=> 5,
        ]);

        $customer2 = Customer::factory()->create([
            'store_id'    => $this->store->id,
            'governorate' => 'الإسكندرية',
            'orders_count'=> 2,
        ]);

        // Filter by governorate + min_orders only (avoid period filter timing issues)
        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/customers?governorate=القاهرة&min_orders=3');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer1->id);
    }
}
