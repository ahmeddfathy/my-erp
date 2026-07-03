<?php

namespace Tests\Feature\CRM;

use Tests\TestCase;
use App\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->store = Store::factory()->create();
        $this->user = User::factory()->create([
            'assigned_store_id' => $this->store->id,
            'is_active'         => true,
        ]);

        $this->user->givePermissionTo('crm.view');
        $this->user->givePermissionTo('crm.manage');

        $this->seedWhatsAppTemplates();
    }

    protected function seedWhatsAppTemplates()
    {
        $categoryId = DB::table('whatsapp_template_categories')->insertGetId([
            'name' => 'تأكيد الطلبات',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('whatsapp_templates')->insert([
            'category_id' => $categoryId,
            'name' => 'تأكيد طلب',
            'body' => 'مرحباً {customer_name}، تم تأكيد طلبك رقم {order_number}',
            'variables' => json_encode(['customer_name', 'order_number']),
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @test */
    public function it_can_get_whatsapp_templates()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/whatsapp/templates');

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'category_id',
                    'category_name',
                    'name',
                    'body',
                    'variables',
                ]
            ]);
    }

    /** @test */
    public function it_can_get_whatsapp_categories()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/whatsapp/categories');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    /** @test */
    public function it_can_create_whatsapp_template()
    {
        $categoryId = DB::table('whatsapp_template_categories')->first()->id;

        $response = $this->actingAs($this->user)
            ->postJson('/api/crm/whatsapp/templates', [
                'category_id' => $categoryId,
                'name' => 'قالب جديد',
                'body' => 'مرحباً {customer_name}',
                'variables' => ['customer_name'],
                'sort_order' => 1,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'template_id',
            ]);
    }

    /** @test */
    public function it_can_generate_message_from_template()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
            'name' => 'محمد أحمد',
        ]);

        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
            'order_number' => 'ORD-000123',
        ]);

        $templateId = DB::table('whatsapp_templates')->first()->id;

        $response = $this->actingAs($this->user)
            ->postJson('/api/crm/whatsapp/generate-message', [
                'template_id' => $templateId,
                'customer_id' => $customer->id,
                'order_id' => $order->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'template',
            ])
            ->assertJsonFragment([
                'message' => 'مرحباً محمد أحمد، تم تأكيد طلبك رقم ORD-000123',
            ]);
    }

    /** @test */
    public function it_can_send_whatsapp_message()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
            'phone_number' => '01012345678',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/crm/whatsapp/send', [
                'customer_id' => $customer->id,
                'phone_number' => $customer->phone_number,
                'message' => 'مرحباً، نود الاطمئنان على رضاك',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'status',
            ]);
    }

    /** @test */
    public function it_can_send_bulk_messages()
    {
        $customers = Customer::factory()->count(3)->create([
            'store_id' => $this->store->id,
        ]);

        $templateId = DB::table('whatsapp_templates')->first()->id;

        $response = $this->actingAs($this->user)
            ->postJson('/api/crm/whatsapp/bulk-send', [
                'customer_ids' => $customers->pluck('id')->toArray(),
                'template_id' => $templateId,
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'sent',
                'failed',
                'details',
            ])
            ->assertJsonPath('sent', 3)
            ->assertJsonPath('failed', 0);
    }

    /** @test */
    public function it_can_get_customer_messages()
    {
        $customer = Customer::factory()->create([
            'store_id' => $this->store->id,
        ]);

        $order = Order::factory()->create([
            'store_id' => $this->store->id,
            'customer_id' => $customer->id,
        ]);

        $followUpId = DB::table('order_follow_ups')->insertGetId([
            'order_id' => $order->id,
            'follow_up_at' => now(),
            'status' => 'pending',
            'type' => 'pre_confirmation',
            'created_by' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('follow_up_messages')->insert([
            'follow_up_id' => $followUpId,
            'message_content' => 'مرحباً',
            'sent_at' => now(),
            'delivery_status' => 'delivered',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/crm/whatsapp/customers/{$customer->id}/messages");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'customer',
                'messages',
                'total_messages',
                'delivered_messages',
                'responded_messages',
            ]);
    }

    /** @test */
    public function it_can_get_whatsapp_statistics()
    {
        // Create some test messages
        $order = Order::factory()->create([
            'store_id' => $this->store->id,
        ]);

        $followUpId = DB::table('order_follow_ups')->insertGetId([
            'order_id' => $order->id,
            'follow_up_at' => now(),
            'status' => 'pending',
            'type' => 'pre_confirmation',
            'created_by' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('follow_up_messages')->insert([
            [
                'follow_up_id' => $followUpId,
                'message_content' => 'Test 1',
                'sent_at' => now(),
                'delivery_status' => 'delivered',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'follow_up_id' => $followUpId,
                'message_content' => 'Test 2',
                'sent_at' => now(),
                'delivery_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/crm/whatsapp/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_messages',
                'delivered_messages',
                'pending_messages',
                'failed_messages',
                'responded_messages',
                'response_rate',
            ])
            ->assertJsonPath('total_messages', 2)
            ->assertJsonPath('delivered_messages', 1)
            ->assertJsonPath('pending_messages', 1);
    }
}
