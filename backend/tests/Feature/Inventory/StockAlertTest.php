<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\Notifications\Models\InternalNotification;
use Spatie\Permission\Models\Role;

/**
 * Feature tests for Stock Alert functionality.
 * Validates: Requirements 6.4, 6.5, 6.6
 */
class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->first();
    }

    private function warehouseManagerUser(): User
    {
        $user = User::firstOrCreate(
            ['email' => 'wm@mutfasla.com'],
            ['name' => 'Warehouse Manager', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $user->syncRoles(['warehouse_manager']);
        return $user;
    }

    private function makeStock(int $qty = 10, int $threshold = 5): array
    {
        $warehouse = Warehouse::create(['name' => 'Test WH ' . uniqid(), 'is_active' => true]);
        $product   = Product::create(['name' => 'Test Product', 'is_active' => true]);
        $variant   = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 100,
        ]);
        $stock = Stock::create([
            'variant_id'          => $variant->id,
            'warehouse_id'        => $warehouse->id,
            'qty'                 => $qty,
            'low_stock_threshold' => $threshold,
        ]);

        return compact('warehouse', 'product', 'variant', 'stock');
    }

    // ─── Req 6.6: Low-Stock List Endpoint ────────────────────────────────────

    /** Req 6.6 — low-stock endpoint returns items at or below threshold */
    public function test_low_stock_endpoint_returns_items_at_or_below_threshold(): void
    {
        // qty=3, threshold=5 → low stock
        ['stock' => $lowStock] = $this->makeStock(qty: 3, threshold: 5);
        // qty=10, threshold=5 → not low stock
        $this->makeStock(qty: 10, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/alerts/low-stock');

        $response->assertStatus(200)
                 ->assertJsonStructure(['count', 'alerts'])
                 ->assertJsonPath('count', 1);

        $alerts = $response->json('alerts');
        $this->assertEquals($lowStock->id, $alerts[0]['stock_id']);
        $this->assertEquals(3, $alerts[0]['current_qty']);
        $this->assertEquals(5, $alerts[0]['threshold']);
    }

    /** Req 6.6 — low-stock endpoint includes items exactly at threshold */
    public function test_low_stock_endpoint_includes_items_exactly_at_threshold(): void
    {
        // qty=5, threshold=5 → exactly at threshold → low stock
        $this->makeStock(qty: 5, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/alerts/low-stock');

        $response->assertStatus(200)
                 ->assertJsonPath('count', 1);
    }

    /** Req 6.6 — low-stock endpoint returns empty when no low stock */
    public function test_low_stock_endpoint_returns_empty_when_no_low_stock(): void
    {
        $this->makeStock(qty: 20, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/alerts/low-stock');

        $response->assertStatus(200)
                 ->assertJsonPath('count', 0);
    }

    /** Req 6.6 — low-stock endpoint includes out-of-stock flag */
    public function test_low_stock_endpoint_flags_out_of_stock_items(): void
    {
        $this->makeStock(qty: 0, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/inventory/alerts/low-stock');

        $response->assertStatus(200);
        $alerts = $response->json('alerts');
        $this->assertTrue($alerts[0]['is_out_of_stock']);
    }

    /** Req 6.6 — low-stock endpoint requires authentication */
    public function test_low_stock_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/inventory/alerts/low-stock')
             ->assertStatus(401);
    }

    // ─── Req 6.4: Set Threshold ───────────────────────────────────────────────

    /** Req 6.4 — setThreshold updates low_stock_threshold in database */
    public function test_set_threshold_updates_database(): void
    {
        ['stock' => $stock] = $this->makeStock(qty: 20, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", [
                'threshold' => 15,
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('threshold', 15)
                 ->assertJsonPath('stock_id', $stock->id);

        $this->assertDatabaseHas('stocks', [
            'id'                  => $stock->id,
            'low_stock_threshold' => 15,
        ]);
    }

    /** Req 6.4 — setThreshold validates threshold is required integer >= 0 */
    public function test_set_threshold_validates_input(): void
    {
        ['stock' => $stock] = $this->makeStock();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['threshold']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", ['threshold' => -1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['threshold']);
    }

    /** Req 6.4 — setThreshold allows threshold of zero */
    public function test_set_threshold_allows_zero(): void
    {
        ['stock' => $stock] = $this->makeStock(qty: 5, threshold: 5);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", ['threshold' => 0])
            ->assertStatus(200)
            ->assertJsonPath('threshold', 0);
    }

    // ─── Req 6.5: Low-Stock Notification ─────────────────────────────────────

    /** Req 6.5 — setThreshold sends low_stock notification when stock is now below threshold */
    public function test_set_threshold_sends_notification_when_stock_becomes_low(): void
    {
        // Create a warehouse manager to receive notifications
        $wm = $this->warehouseManagerUser();

        // qty=3, threshold=2 → not low stock yet
        ['stock' => $stock] = $this->makeStock(qty: 3, threshold: 2);

        // Raise threshold to 5 → now qty(3) <= threshold(5) → low stock
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", ['threshold' => 5]);

        $response->assertStatus(200)
                 ->assertJsonPath('notified', true);

        // Notification should be sent to admin
        $this->assertDatabaseHas('internal_notifications', [
            'user_id'        => $this->adminUser()->id,
            'type'           => 'low_stock',
            'reference_type' => null,
            'reference_id'   => null,
        ]);

        // Notification should be sent to warehouse_manager
        $this->assertDatabaseHas('internal_notifications', [
            'user_id' => $wm->id,
            'type'    => 'low_stock',
        ]);
    }

    /** Req 6.5 — setThreshold does NOT send notification when stock is above new threshold */
    public function test_set_threshold_does_not_notify_when_stock_is_above_threshold(): void
    {
        ['stock' => $stock] = $this->makeStock(qty: 20, threshold: 5);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", ['threshold' => 10]);

        $response->assertStatus(200)
                 ->assertJsonPath('notified', false);

        $this->assertDatabaseMissing('internal_notifications', ['type' => 'low_stock']);
    }

    /** Req 6.5 — low_stock notification is stored with correct fields */
    public function test_low_stock_notification_has_correct_fields(): void
    {
        $this->warehouseManagerUser();

        ['stock' => $stock, 'variant' => $variant] = $this->makeStock(qty: 2, threshold: 2);

        // Raise threshold so stock becomes low
        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/inventory/alerts/threshold/{$stock->id}", ['threshold' => 5]);

        $notification = InternalNotification::where('type', 'low_stock')
            ->where('user_id', $this->adminUser()->id)
            ->first();

        $this->assertNotNull($notification);
        $this->assertEquals('low_stock', $notification->type);
        $this->assertStringContainsString($variant->sku, $notification->body);
        $this->assertIsArray($notification->data);
        $this->assertArrayHasKey('qty', $notification->data);
        $this->assertArrayHasKey('threshold', $notification->data);
    }
}
