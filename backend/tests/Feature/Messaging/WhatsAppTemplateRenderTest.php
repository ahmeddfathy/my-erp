<?php

namespace Tests\Feature\Messaging;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\Messaging\Models\WhatsAppTemplate;
use App\Modules\Messaging\Models\WhatsAppTemplateCategory;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppTemplateRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    public function test_manual_template_can_render_shipping_cost(): void
    {
        [$user, $order, $category] = $this->makeOrderContext(['shipping_cost' => 50, 'remaining_amount' => 250]);

        $template = WhatsAppTemplate::create([
            'category_id' => $category->id,
            'name' => 'Manual shipping cost',
            'body' => 'سعر الشحن: {{shipping_cost}}',
            'message_type' => 'manual',
            'variables' => ['shipping_cost'],
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/messaging/whatsapp-templates/{$template->id}/render", [
                'order_id' => $order->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'سعر الشحن: 50');
    }

    public function test_auto_template_can_include_shipping_cost_field(): void
    {
        [$user, $order, $category] = $this->makeOrderContext(['shipping_cost' => 50, 'remaining_amount' => 250]);

        $template = WhatsAppTemplate::create([
            'category_id' => $category->id,
            'name' => 'Auto shipping cost',
            'body' => "السلام عليكم\n{{order_details}}",
            'message_type' => 'auto',
            'variables' => ['order_details'],
            'auto_fields' => ['customer_name', 'shipping_cost', 'remaining_amount'],
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/messaging/whatsapp-templates/{$template->id}/render", [
                'order_id' => $order->id,
            ]);

        $response->assertStatus(200);
        $this->assertStringContainsString('سعر الشحن: 50', $response->json('message'));
        $this->assertStringContainsString('المبلغ المتبقي: 250', $response->json('message'));
    }

    private function makeOrderContext(array $orderOverrides = []): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->givePermissionTo('orders.view_all');

        $store = Store::create(['name' => 'Test Store', 'is_active' => true]);
        $product = Product::create(['name' => 'Test Product', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-TEST',
            'selling_price' => 200,
        ]);

        $order = Order::create(array_merge([
            'order_number' => 'ORD-TEST',
            'store_id' => $store->id,
            'source' => 'manual',
            'current_status' => 'new',
            'customer_name' => 'أحمد محمد',
            'customer_phone' => '01012345678',
            'customer_address' => 'شارع التحرير',
            'governorate' => 'القاهرة',
            'total_amount' => 200,
            'discount_amount' => 0,
            'deposit_amount' => 0,
            'shipping_cost' => 0,
            'remaining_amount' => 200,
            'created_by' => $user->id,
        ], $orderOverrides));

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 200,
        ]);

        $category = WhatsAppTemplateCategory::create([
            'name' => 'Test WhatsApp',
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        return [$user, $order, $category];
    }
}
