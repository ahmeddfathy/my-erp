<?php

namespace Tests\Feature\CRM;

use Tests\TestCase;
use App\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\FollowupType;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FollowupTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected FollowupType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        // Admin has assigned_store_id = null
        $this->admin = User::factory()->create([
            'assigned_store_id' => null,
            'is_active' => true,
        ]);
        $this->admin->assignRole('admin');

        $this->type = FollowupType::create([
            'name' => 'General Followup',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function it_can_schedule_followup_with_null_store_id()
    {
        $customer = Customer::factory()->create([
            'store_id' => null,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/api/customer-followups', [
                'customer_id' => $customer->id,
                'followup_type_id' => $this->type->id,
                'scheduled_date' => now()->addMinutes(5)->toDateTimeString(),
                'notes' => 'Follow up soon',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('customer_followups', [
            'customer_id' => $customer->id,
            'store_id' => null,
            'notes' => 'Follow up soon',
        ]);
    }

    /** @test */
    public function it_can_search_followups()
    {
        $customer1 = Customer::factory()->create(['name' => 'أحمد محمد']);
        $customer2 = Customer::factory()->create(['name' => 'خالد علي']);

        $followup1 = \App\Modules\CRM\Models\CustomerFollowup::create([
            'store_id' => null,
            'customer_id' => $customer1->id,
            'followup_type_id' => $this->type->id,
            'scheduled_date' => now()->addHours(1),
            'notes' => 'Important call',
            'status' => 'scheduled',
        ]);

        $followup2 = \App\Modules\CRM\Models\CustomerFollowup::create([
            'store_id' => null,
            'customer_id' => $customer2->id,
            'followup_type_id' => $this->type->id,
            'scheduled_date' => now()->addHours(2),
            'notes' => 'Regular touch base',
            'status' => 'scheduled',
        ]);

        // Search by customer name
        $response = $this->actingAs($this->admin)
            ->getJson('/api/customer-followups?search=أحمد');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $followup1->id);

        // Search by note content
        $response = $this->actingAs($this->admin)
            ->getJson('/api/customer-followups?search=touch');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $followup2->id);
    }
}
