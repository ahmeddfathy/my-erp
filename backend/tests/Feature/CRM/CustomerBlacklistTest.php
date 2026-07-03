<?php

namespace Tests\Feature\CRM;

use Tests\TestCase;
use App\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerBlacklistTest extends TestCase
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

        $this->user->givePermissionTo('crm.view');
        $this->user->givePermissionTo('crm.manage');
        $this->user->givePermissionTo('orders.view_all');
    }

    /** @test */
    public function it_can_update_customer_blacklist_status()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
            'is_blacklisted' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/crm/customers/{$customer->id}", [
                'is_blacklisted' => true,
                'blacklist_reason' => 'Spam orders',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'is_blacklisted' => true,
            'blacklist_reason' => 'Spam orders',
        ]);
    }

    /** @test */
    public function it_includes_customer_blacklist_status_in_orders_list()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
            'is_blacklisted' => true,
            'blacklist_reason' => 'Fraud',
        ]);

        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.customer.is_blacklisted', true)
            ->assertJsonPath('data.0.customer.blacklist_reason', 'Fraud');
    }

    /** @test */
    public function it_includes_customer_blacklist_status_in_order_details()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
            'is_blacklisted' => true,
            'blacklist_reason' => 'Unreachable phone',
        ]);

        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonPath('customer.is_blacklisted', true)
            ->assertJsonPath('customer.blacklist_reason', 'Unreachable phone');
    }
}
