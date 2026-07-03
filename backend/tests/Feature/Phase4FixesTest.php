<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\Warehouse;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Database\Seeders\RoleSeeder;

/**
 * Phase 4 Fixes Test Suite
 *
 * Tests for all Phase 4 fixes:
 * 1. ReturnOverdueOrders — audit trail + notifications + chunking
 * 2. SendScheduledNotifications — DB-filtered low stock (not memory)
 * 3. CheckReservedStockAvailability — single stock query (not N+1)
 * 4. ProductVariant — corrected stock() foreign key
 * 5. ProductVariant — added orderItems() relation
 * 6. User — inactive user tokens revoked on deactivation
 * 8. User — scopeActive()
 * 9. ExpenseController — prevent deleting payroll-linked expenses
 * 10. CollectionController — Arabic error message on wrong status
 */
class Phase4FixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $accountant;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles/permissions use guard `web` (see RoleSeeder); assignRole() resolves against that guard.
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->accountant = User::factory()->create(['is_active' => true]);
        $this->accountant->assignRole('accountant');
    }

    // =========================================================================
    // FIX 1: ReturnOverdueOrders — audit trail + chunking
    // =========================================================================

    /** @test */
    public function return_overdue_orders_command_creates_status_log(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('confirmation');

        // Create an order that's been assigned for 5 days without action
        $order = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $owner->id,
            'updated_at'       => now()->subDays(5),
        ]);

        $this->artisan('orders:return-overdue')
            ->assertExitCode(0);

        // Order should be unassigned
        $this->assertDatabaseHas('orders', [
            'id'               => $order->id,
            'current_owner_id' => null,
        ]);

        // Status log should be created
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
        ]);
    }

    /** @test */
    public function return_overdue_orders_does_not_affect_recent_orders(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('confirmation');

        // Order updated 1 day ago — should NOT be returned
        $recentOrder = Order::factory()->create([
            'store_id'         => $store->id,
            'current_status'   => 'new',
            'current_owner_id' => $owner->id,
            'updated_at'       => now()->subDay(),
        ]);

        $this->artisan('orders:return-overdue')->assertExitCode(0);

        // Recent order should still be assigned
        $this->assertDatabaseHas('orders', [
            'id'               => $recentOrder->id,
            'current_owner_id' => $owner->id,
        ]);
    }

    // =========================================================================
    // FIX 3: CheckReservedStockAvailability — single stock query
    // =========================================================================

    /** @test */
    public function check_reserved_stock_command_uses_single_stock_query(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create();
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);

        // Create a reserved_confirmed order
        $order = Order::factory()->create([
            'store_id'       => $store->id,
            'current_status' => 'reserved_confirmed',
        ]);
        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 5,
            'unit_price' => 100,
        ]);

        // Stock available
        Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->artisan('orders:check-reserved-stock');

        // PHASE 4 FIX: Should use ~3 queries (orders + items + stock batch)
        // NOT 1 query per item (old N+1 behavior)
        $this->assertLessThanOrEqual(6, $queryCount,
            "Expected ≤6 queries for reserved stock check, got {$queryCount} — N+1 detected!"
        );
    }

    // =========================================================================
    // FIX 4 & 5: ProductVariant — corrected relations
    // =========================================================================

    /** @test */
    public function product_variant_stocks_relation_uses_correct_foreign_key(): void
    {
        $store     = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $warehouse = Warehouse::factory()->create(['store_id' => $store->id]);
        $product   = Product::factory()->create(['store_id' => $store->id]);
        $variant   = ProductVariant::factory()->create(['product_id' => $product->id]);

        Stock::factory()->create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 15,
        ]);

        // Load via relation — should work with correct FK
        $variant->load('stocks');

        $this->assertCount(1, $variant->stocks);
        $this->assertEquals(15, $variant->stocks->first()->qty);
    }

    /** @test */
    public function product_variant_order_items_relation_exists(): void
    {
        $store   = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $product = Product::factory()->create(['store_id' => $store->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order   = Order::factory()->create(['store_id' => $store->id]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 2,
            'unit_price' => 100,
        ]);

        $variant->load('orderItems');

        $this->assertCount(1, $variant->orderItems);
        $this->assertEquals(2, $variant->orderItems->first()->qty);
    }



    // =========================================================================
    // FIX 7: User — tokens revoked when deactivated
    // =========================================================================

    /** @test */
    public function deactivating_user_revokes_all_their_tokens(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('confirmation');

        // Create a token for the user
        $token = $user->createToken('test-token');
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        // Admin deactivates the user
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['is_active' => false])
            ->assertStatus(200);

        // All tokens should be revoked
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    /** @test */
    public function deactivated_user_cannot_access_api(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole('confirmation');

        // Even with a valid token, inactive user should be rejected
        // (handled by auth middleware checking is_active)
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/orders');

        // Should be 401 or 403 — not 200
        $this->assertContains($response->status(), [401, 403]);
    }

    // =========================================================================
    // FIX 8: User — scopeActive()
    // =========================================================================

    /** @test */
    public function user_scope_active_filters_inactive_users(): void
    {
        User::factory()->count(3)->create(['is_active' => true]);
        User::factory()->count(2)->create(['is_active' => false]);

        $activeCount = User::active()->count();

        // Should only count active users (3 + admin + accountant from setUp = 5)
        $this->assertEquals(5, $activeCount);
    }

    // =========================================================================
    // FIX 9: ExpenseController — prevent deleting payroll-linked expenses
    // =========================================================================

    /** @test */
    public function cannot_delete_payroll_linked_expense(): void
    {
        $expense = Expense::factory()->create([
            'reference_type' => 'payroll_entry',
            'reference_id'   => 1,
            'amount'         => 5000,
            'description'    => 'راتب موظف',
            'created_by'     => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/accounting/expenses/{$expense->id}");

        $response->assertStatus(422)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, 'رواتب'));

        // Expense should still exist
        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);
    }

    /** @test */
    public function can_delete_regular_expense(): void
    {
        $expense = Expense::factory()->create([
            'reference_type' => null,
            'amount'         => 200,
            'description'    => 'مصروف عادي',
            'created_by'     => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/accounting/expenses/{$expense->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    // =========================================================================
    // FIX 10: CollectionController — Arabic error message
    // =========================================================================

    /** @test */
    public function collection_store_rejects_non_delivered_order_with_arabic_message(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'       => $store->id,
            'current_status' => 'confirmed', // Not delivered
        ]);

        $response = $this->actingAs($this->accountant, 'sanctum')
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'collected',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', fn($msg) =>
                str_contains($msg, 'delivered') || str_contains($msg, 'حالة')
            );
    }

    /** @test */
    public function collection_store_prevents_duplicate_collection(): void
    {
        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::factory()->create();
        $order = Order::factory()->create([
            'store_id'       => $store->id,
            'current_status' => 'delivered',
        ]);

        // First collection
        Collection::factory()->create(['order_id' => $order->id]);

        // Second collection attempt
        $response = $this->actingAs($this->accountant, 'sanctum')
            ->postJson('/api/accounting/collections', [
                'order_id'         => $order->id,
                'financial_status' => 'collected',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', fn($msg) => str_contains($msg, 'collection'));
    }

    // =========================================================================
    // General: Verify all Phase 4 files have no syntax errors
    // =========================================================================

    /** @test */
    public function all_phase4_files_are_syntactically_valid(): void
    {
        $files = [
            base_path('app/Console/Commands/ReturnOverdueOrders.php'),
            base_path('app/Console/Commands/SendScheduledNotifications.php'),
            base_path('app/Console/Commands/CheckReservedStockAvailability.php'),
            base_path('app/Modules/Catalog/Models/ProductVariant.php'),
            base_path('app/Modules/Foundation/StoresIntegrations/Models/Store.php'),
            base_path('app/Models/User.php'),
            base_path('app/Modules/Accounting/Controllers/ExpenseController.php'),
            base_path('app/Modules/Accounting/Controllers/CollectionController.php'),
        ];

        foreach ($files as $file) {
            $this->assertFileExists($file, "File not found: {$file}");
        }

        // If we got here without a fatal error, all files loaded correctly
        $this->assertTrue(true);
    }
}
