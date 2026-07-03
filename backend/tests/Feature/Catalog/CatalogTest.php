<?php

namespace Tests\Feature\Catalog;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Color;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Size;
use App\Modules\InventoryWarehouse\Models\Stock;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected \App\Modules\Foundation\StoresIntegrations\Models\Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->createAdminUser();
        $this->store = $this->createStore(['name' => 'Catalog Test Store']);
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->firstOrFail();
    }

    private function makeProduct(array $attrs = []): Product
    {
        return Product::create(array_merge([
            'name'      => 'Test Product ' . \Illuminate\Support\Str::random(4),
            'store_id'  => $this->store->id,
            'is_active' => true,
        ], $attrs));
    }

    // ─── Products & Variants CRUD ─────────────────────────────────────────────

    /** Req 4.1 — create product succeeds */
    public function test_create_product_succeeds(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/products', [
                'name'      => 'Test Product',
                'is_active' => true,
                'store_id'  => $this->store->id,
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('product.name', 'Test Product');

        $this->assertDatabaseHas('products', ['name' => 'Test Product']);
    }

    /** Req 4.2 — add variant to product succeeds */
    public function test_add_variant_to_product_succeeds(): void
    {
        $product = $this->makeProduct(['name' => 'Variant Product']);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/products/{$product->id}/variants", [
                'sku'           => 'SKU-VAR-001',
                'selling_price' => 100,
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('variant.sku', 'SKU-VAR-001');

        $this->assertDatabaseHas('product_variants', ['sku' => 'SKU-VAR-001', 'product_id' => $product->id]);
    }

    /** Req 4.5 — update product */
    public function test_update_product(): void
    {
        $product = $this->makeProduct(['name' => 'Old Name']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/products/{$product->id}", ['name' => 'New Name'])
            ->assertStatus(200)
            ->assertJsonPath('product.name', 'New Name');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New Name']);
    }

    /** Req 4.6 — delete product (no stock, no active orders) */
    public function test_delete_product_with_no_stock_and_no_active_orders(): void
    {
        $product = $this->makeProduct(['name' => 'Deletable Product']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/products/{$product->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    /** Req 4.1 — CRUD colors: create */
    public function test_create_color_succeeds(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/colors', [
                'name'     => 'Red',
                'hex_code' => '#FF0000',
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('name', 'Red');

        $this->assertDatabaseHas('colors', ['name' => 'Red']);
    }

    /** Req 4.1 — CRUD colors: update */
    public function test_update_color_succeeds(): void
    {
        $color = Color::create(['name' => 'Blue', 'hex_code' => '#0000FF']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/colors/{$color->id}", ['name' => 'Dark Blue', 'hex_code' => '#00008B'])
            ->assertStatus(200)
            ->assertJsonPath('name', 'Dark Blue');
    }

    /** Req 4.1 — CRUD colors: delete */
    public function test_delete_color_succeeds(): void
    {
        $color = Color::create(['name' => 'Green', 'hex_code' => '#00FF00']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/colors/{$color->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('colors', ['id' => $color->id]);
    }

    /** Req 4.1 — CRUD sizes: create */
    public function test_create_size_succeeds(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/sizes', ['name' => 'XL']);

        $response->assertStatus(201)
                 ->assertJsonPath('name', 'XL');

        $this->assertDatabaseHas('sizes', ['name' => 'XL']);
    }

    /** Req 4.1 — CRUD sizes: update */
    public function test_update_size_succeeds(): void
    {
        $size = Size::create(['name' => 'M', 'display_order' => 2]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/sizes/{$size->id}", ['name' => 'Medium'])
            ->assertStatus(200)
            ->assertJsonPath('name', 'Medium');
    }

    /** Req 4.1 — CRUD sizes: delete */
    public function test_delete_size_succeeds(): void
    {
        $size = Size::create(['name' => 'S', 'display_order' => 1]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/sizes/{$size->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('sizes', ['id' => $size->id]);
    }

    // ─── Uniqueness Constraints ───────────────────────────────────────────────

    /** Req 4.3 — duplicate variant (same product_id, color_id, size_id) returns 422 */
    public function test_duplicate_variant_combination_returns_422(): void
    {
        $product = $this->makeProduct(['name' => 'Combo Product']);
        $color   = Color::create(['name' => 'Yellow', 'hex_code' => '#FFFF00']);
        $size    = Size::create(['name' => 'L', 'display_order' => 3]);

        ProductVariant::create([
            'product_id'    => $product->id,
            'color_id'      => $color->id,
            'size_id'       => $size->id,
            'sku'           => 'SKU-COMBO-001',
            'selling_price' => 100,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/products/{$product->id}/variants", [
                'sku'           => 'SKU-COMBO-002',
                'selling_price' => 120,
                'color_id'      => $color->id,
                'size_id'       => $size->id,
            ])->assertStatus(422);
    }

    /** Req 4.4 — duplicate SKU returns 422 */
    public function test_duplicate_sku_returns_422(): void
    {
        $product = $this->makeProduct(['name' => 'SKU Product']);

        ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'UNIQUE-SKU-001',
            'selling_price' => 100,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/products/{$product->id}/variants", [
                'sku'           => 'UNIQUE-SKU-001',
                'selling_price' => 150,
            ])->assertStatus(422);
    }

    /** Req 4.7 — deleting product with stock > 0 returns 422 */
    public function test_delete_product_with_stock_returns_422(): void
    {
        $product = $this->makeProduct(['name' => 'Stocked Product']);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-STOCKED-001',
            'selling_price' => 100,
        ]);

        // Create warehouse first to satisfy FK
        $warehouse = \App\Modules\InventoryWarehouse\Models\Warehouse::create([
            'name'     => 'Test Warehouse',
            'store_id' => $this->store->id,
        ]);

        Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 10,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/products/{$product->id}")
            ->assertStatus(422);
    }
}
