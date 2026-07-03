<?php

namespace Tests\Feature\Shipping;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\BostaSettlementRow;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BostaFinancialSettlementImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->actingAs(User::where('email', 'admin@mutfasla.com')->first());
    }

    public function test_imports_successful_bosta_financial_settlement_row(): void
    {
        [$order, $shipment] = $this->makeOrderAndShipment([
            'remaining_amount' => 200,
            'shipping_cost' => 50,
            'bosta_tracking_number' => 'BST100',
        ]);

        $import = $this->importRows([
            ['Tracking Number' => 'BST100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
        ]);


        $this->assertDatabaseHas('bosta_settlement_rows', [
            'shipment_id' => $shipment->id,
            'status' => 'matched',
            'customer_collection_amount' => 200,
            'shipping_fee_amount' => 50,
            'company_due_amount' => 150,
        ]);

        $shipment->refresh();
        $order->refresh();
        $this->assertEquals('settled', $shipment->financial_settlement_status);
        $this->assertEquals('delivered', $order->current_status);
    }

    public function test_records_unmatched_bosta_financial_row(): void
    {
        $import = $this->importRows([
            ['Tracking Number' => 'MISSING100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
        ]);

        $this->assertEquals(1, $import->skipped_rows);
        $this->assertEquals(0, BostaSettlementRow::count());
        $this->assertStringContainsString('لم يتم العثور على شحنة', (string) $import->logs()->first()->failure_reason);
    }

    public function test_skips_duplicate_bosta_financial_row_inside_file(): void
    {
        $this->makeOrderAndShipment([
            'remaining_amount' => 200,
            'shipping_cost' => 50,
            'bosta_tracking_number' => 'DUP100',
        ]);

        $import = $this->importRows([
            ['Tracking Number' => 'DUP100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
            ['Tracking Number' => 'DUP100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
        ]);

        $this->assertEquals(1, $import->success_rows);
        $this->assertEquals(1, $import->failed_rows);
        $this->assertEquals(1, BostaSettlementRow::count());
    }

    public function test_records_collection_and_shipping_fee_differences(): void
    {
        [$order, $shipment] = $this->makeOrderAndShipment([
            'remaining_amount' => 200,
            'shipping_cost' => 50,
            'bosta_tracking_number' => 'DIFF100',
        ]);

        $import = $this->importRows([
            ['Tracking Number' => 'DIFF100', 'COD Amount' => 180, 'Shipping Fee' => 70, 'Company Due' => 110],
        ]);

        $this->assertEquals(1, $import->success_rows);
        $row = BostaSettlementRow::firstOrFail();
        $this->assertEquals('difference', $row->status);
        $this->assertEquals(-20.0, (float) $row->collection_difference_amount);
        $this->assertEquals(20.0, (float) $row->shipping_fee_difference_amount);

        $shipment->refresh();
        $order->refresh();
        $this->assertEquals('difference', $shipment->financial_settlement_status);
        $this->assertEquals('delivered', $order->current_status);
    }

    public function test_reimporting_same_bosta_file_does_not_duplicate_rows(): void
    {
        $this->makeOrderAndShipment([
            'remaining_amount' => 200,
            'shipping_cost' => 50,
            'bosta_tracking_number' => 'REIMP100',
        ]);

        $this->importRows([
            ['Tracking Number' => 'REIMP100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
        ], 'first.xlsx');

        $second = $this->importRows([
            ['Tracking Number' => 'REIMP100', 'COD Amount' => 200, 'Shipping Fee' => 50, 'Company Due' => 150],
        ], 'second.xlsx');

        $this->assertEquals(1, BostaSettlementRow::count());
        $this->assertEquals(1, $second->skipped_rows);
        $this->assertEquals('Duplicate Bosta settlement row.', $second->logs()->first()->failure_reason);
    }

    private function importRows(array $rows, string $filename = 'settlement.xlsx')
    {
        $headers = ['Tracking Number', 'COD Amount', 'Shipping Fee', 'Company Due'];
        $path = $this->createTempExcel($rows, $headers);
        $file = new UploadedFile($path, $filename, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $admin = User::where('email', 'admin@mutfasla.com')->first();

        return app(ShippingImportService::class)->executeImport(
            [
                'file'                       => $file,
                'import_type'                => 'financial_settlement',
                'column_mapping'             => [
                    'tracking_number' => 'Tracking Number',
                    'cod'             => 'COD Amount',
                    'shipping_fees'   => 'Shipping Fee',
                    'total_fees'      => 'Shipping Fee',
                    'net_value'       => 'Company Due',
                ],
                'status_mapping'             => [],
                'tracking_column_type'       => 'bosta_tracking',
                'provider_key'               => 'bosta',
                'shipping_company'           => 'Bosta',
                'notes'                      => 'Bosta settlement test',
            ],
            $admin
        );
    }

    private function makeOrderAndShipment(array $overrides = []): array
    {
        $store = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);
        $product = Product::create(['name' => 'Product-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-' . uniqid(),
            'selling_price' => 200,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-' . uniqid(),
            'store_id' => $store->id,
            'source' => 'manual',
            'current_status' => 'delivered',
            'customer_name' => 'Test Customer',
            'customer_phone' => '01000000000',
            'customer_address' => 'Test Address',
            'governorate' => 'Cairo',
            'total_amount' => $overrides['remaining_amount'] ?? 200,
            'discount_amount' => 0,
            'deposit_amount' => 0,
            'remaining_amount' => $overrides['remaining_amount'] ?? 200,
        ]);

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 200,
        ]);

        $shipment = Shipment::create([
            'waybill_number' => 'WB-' . uniqid(),
            'order_id' => $order->id,
            'type' => 'integrated',
            'status' => 'delivered',
            'governorate' => $order->governorate,
            'shipping_cost' => $overrides['shipping_cost'] ?? 50,
            'bosta_tracking_number' => $overrides['bosta_tracking_number'],
        ]);

        $order->update(['shipment_id' => $shipment->id]);

        return [$order, $shipment];
    }

    private function createTempExcel(array $rows, array $headers): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValueByColumnAndRow($colIndex + 1, 1, $header);
        }
        foreach ($rows as $rowIndex => $rowData) {
            foreach ($headers as $colIndex => $header) {
                $sheet->setCellValueByColumnAndRow($colIndex + 1, $rowIndex + 2, $rowData[$header] ?? '');
            }
        }
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'bosta_settlement');
        $writer->save($tempPath);

        return $tempPath;
    }
}
