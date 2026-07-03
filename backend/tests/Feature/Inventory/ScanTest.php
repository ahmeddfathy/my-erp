<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\InventoryWarehouse\Models\StockMovement;
use App\Modules\InventoryWarehouse\Models\Warehouse;

/**
 * Feature tests for QR Code / Barcode scanning.
 * Validates: Requirements 7.1, 7.2, 7.3, 7.4
 */
class ScanTest extends TestCase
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

    private function makeVariantWithStock(array $variantAttrs = []): array
    {
        $product   = Product::create(['name' => 'Test Product', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'Main WH', 'is_active' => true]);

        $variant = ProductVariant::create(array_merge([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'barcode'       => 'BAR-' . uniqid(),
            'qr_code'       => 'QR-' . uniqid(),
            'selling_price' => 150,
        ], $variantAttrs));

        $stock = Stock::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouse->id,
            'qty'          => 20,
            'unit_cost'    => 80,
        ]);

        return compact('variant', 'stock', 'warehouse');
    }

    // ─── Req 7.1: Scan by QR Code ─────────────────────────────────────────────

    /** Req 7.1 — scan by qr_code returns variant data */
    public function test_scan_by_qr_code_returns_variant_data(): void
    {
        ['variant' => $variant] = $this->makeVariantWithStock();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->qr_code]);

        $response->assertStatus(200)
                 ->assertJsonPath('variant.id', $variant->id)
                 ->assertJsonPath('variant.qr_code', $variant->qr_code)
                 ->assertJsonPath('variant.sku', $variant->sku);
    }

    /** Req 7.1 — scan by barcode returns variant data */
    public function test_scan_by_barcode_returns_variant_data(): void
    {
        ['variant' => $variant] = $this->makeVariantWithStock();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->barcode]);

        $response->assertStatus(200)
                 ->assertJsonPath('variant.id', $variant->id)
                 ->assertJsonPath('variant.barcode', $variant->barcode);
    }

    // ─── Req 7.2: Returns stock balance ──────────────────────────────────────

    /** Req 7.2 — scan returns current stock qty */
    public function test_scan_returns_stock_balance(): void
    {
        ['variant' => $variant, 'stock' => $stock] = $this->makeVariantWithStock();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->qr_code]);

        $response->assertStatus(200)
                 ->assertJsonPath('stock.qty', $stock->qty)
                 ->assertJsonPath('stock.warehouse_id', $stock->warehouse_id);
    }

    /** Req 7.2 — scan returns product, color, size relations */
    public function test_scan_returns_variant_relations(): void
    {
        ['variant' => $variant] = $this->makeVariantWithStock();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->qr_code]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'variant' => ['id', 'sku', 'barcode', 'qr_code', 'selling_price', 'product'],
                     'stock'   => ['qty', 'warehouse_id'],
                 ]);
    }

    // ─── Req 7.3: Records scan in movements ──────────────────────────────────

    /** Req 7.3 — scan records a movement of type 'scan' with qty_change = 0 */
    public function test_scan_records_movement_in_stock_movements(): void
    {
        ['variant' => $variant, 'stock' => $stock] = $this->makeVariantWithStock();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->qr_code]);

        $this->assertDatabaseHas('stock_movements', [
            'stock_id'      => $stock->id,
            'movement_type' => 'scan',
            'qty_change'    => 0,
        ]);
    }

    /** Req 7.3 — scan does NOT modify stock qty */
    public function test_scan_does_not_modify_stock_qty(): void
    {
        ['variant' => $variant, 'stock' => $stock] = $this->makeVariantWithStock();
        $originalQty = $stock->qty;

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->qr_code]);

        $this->assertEquals($originalQty, $stock->fresh()->qty);
    }

    // ─── Req 7.4: 404 for unknown code ───────────────────────────────────────

    /** Req 7.4 — scanning unknown code returns 404 */
    public function test_scan_unknown_code_returns_404(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => 'NONEXISTENT-CODE-XYZ']);

        $response->assertStatus(404)
                 ->assertJsonPath('message', 'Code not found in system');
    }

    /** Req 7.1 — scan by SKU also works */
    public function test_scan_by_sku_returns_variant_data(): void
    {
        ['variant' => $variant] = $this->makeVariantWithStock();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/inventory/scan', ['code' => $variant->sku]);

        $response->assertStatus(200)
                 ->assertJsonPath('variant.sku', $variant->sku);
    }
}
