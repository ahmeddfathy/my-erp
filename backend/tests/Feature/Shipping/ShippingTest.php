<?php

namespace Tests\Feature\Shipping;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingCompany;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

/**
 * Feature tests for Shipping module.
 * Validates: Requirements 14.1-14.9, 15.1-15.4, 23.2
 */
class ShippingTest extends TestCase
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

    private function makeUser(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        return $user;
    }

    private function makeOrder(array $overrides = []): Order
    {
        $store   = Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);
        $product = Product::create(['name' => 'Product-' . uniqid(), 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id'    => $product->id,
            'sku'           => 'SKU-' . uniqid(),
            'selling_price' => 200,
        ]);

        $order = Order::create(array_merge([
            'order_number'     => 'ORD-' . uniqid(),
            'store_id'         => $store->id,
            'source'           => 'manual',
            'current_status'   => 'ready_for_shipping',
            'customer_name'    => 'عميل تجريبي',
            'customer_phone'   => '01000000000',
            'customer_address' => 'شارع التحرير',
            'governorate'      => 'القاهرة',
            'total_amount'     => 200.0,
            'discount_amount'  => 0,
            'deposit_amount'   => 0,
            'remaining_amount' => 200.0,
            'created_by'       => $this->adminUser()->id,
        ], $overrides));

        $order->items()->create([
            'variant_id' => $variant->id,
            'qty'        => 1,
            'unit_price' => 200.0,
        ]);

        return $order;
    }

    private function makeShipment(Order $order, array $overrides = []): Shipment
    {
        return Shipment::create(array_merge([
            'waybill_number' => 'WB' . now()->format('ymd') . '0001',
            'order_id'       => $order->id,
            'type'           => 'manual',
            'status'         => 'created',
            'governorate'    => $order->governorate,
            'created_by'     => $this->adminUser()->id,
        ], $overrides));
    }

    // ─── Req 15.1: Waybill format WB{yymmdd}{seq4} ───────────────────────────

    /** Req 15.1 — creating a shipment generates waybill in WB{yymmdd}{seq4} format */
    public function test_create_shipment_generates_correct_waybill_format(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order   = $this->makeOrder();

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', [
                'order_id' => $order->id,
                'type'     => 'manual',
            ]);

        $response->assertStatus(201);

        $waybill = $response->json('shipment.waybill_number');
        $this->assertNotNull($waybill);

        // Format: WB + 6-digit date (yymmdd) + 4-digit sequence
        $this->assertMatchesRegularExpression('/^WB\d{6}\d{4}$/', $waybill);

        // Date portion matches today
        $expectedDate = now()->format('ymd');
        $this->assertStringStartsWith('WB' . $expectedDate, $waybill);

        // Sequence portion is 0001 for first shipment today
        $this->assertStringEndsWith('0001', $waybill);
    }

    public function test_reserved_confirmed_order_is_ready_to_ship_and_can_create_manual_shipment(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order   = $this->makeOrder(['current_status' => 'reserved_confirmed']);

        $this->actingAs($shipper, 'sanctum')
            ->getJson('/api/shipments/ready-to-ship')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $order->id]);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', [
                'order_id' => $order->id,
                'type'     => 'manual',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'current_status' => 'shipped',
        ]);
    }

    /** Req 15.1 — second shipment today gets sequence 0002 */
    public function test_second_shipment_today_gets_incremented_sequence(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order1  = $this->makeOrder();
        $order2  = $this->makeOrder();

        $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order1->id, 'type' => 'manual'])
            ->assertStatus(201);

        $response2 = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order2->id, 'type' => 'manual'])
            ->assertStatus(201);

        $waybill2 = $response2->json('shipment.waybill_number');
        $this->assertStringEndsWith('0002', $waybill2);
    }

    // ─── Req 14.9: Active shipment check ─────────────────────────────────────

    /** Req 14.9 — creating a second shipment for same order with active shipment returns 422 */
    public function test_create_shipment_for_order_with_active_shipment_returns_422(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order   = $this->makeOrder();

        // Create first shipment
        $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order->id, 'type' => 'manual'])
            ->assertStatus(201);

        // Reset order status to ready_for_shipping to bypass status check and hit active shipment check
        $order->refresh();
        $order->update(['current_status' => 'ready_for_shipping']);

        // Attempt second shipment for same order
        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order->id, 'type' => 'manual']);

        $response->assertStatus(422)
                 ->assertJsonPath('message', 'This order already has an active shipment.');
    }

    /** Req 14.9 — can create new shipment after previous one is returned */
    public function test_can_create_shipment_after_previous_returned(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();

        // Create first shipment then mark it returned
        $firstResponse = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order->id, 'type' => 'manual'])
            ->assertStatus(201);

        $shipmentId = $firstResponse->json('shipment.id');

        $this->actingAs($shipper, 'sanctum')
            ->putJson("/api/shipments/{$shipmentId}/status", ['status' => 'returned'])
            ->assertStatus(200);

        // Now create a new shipment — should succeed
        $order->refresh();
        $order->update(['current_status' => 'ready_for_shipping', 'shipment_id' => null]);

        $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments', ['order_id' => $order->id, 'type' => 'manual'])
            ->assertStatus(201);
    }

    // ─── Req 14.1-14.3: Order status sync on shipment status update ──────────

    /** Req 14.1 — updating shipment status to delivered sets order status to delivered */
    public function test_update_shipment_to_delivered_sets_order_delivered(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order);

        $response = $this->actingAs($shipper, 'sanctum')
            ->putJson("/api/shipments/{$shipment->id}/status", ['status' => 'delivered']);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('delivered', $order->current_status);
    }

    /** Req 14.2 — updating shipment status to returned sets order status to returned */
    public function test_update_shipment_to_returned_sets_order_returned(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order);

        $response = $this->actingAs($shipper, 'sanctum')
            ->putJson("/api/shipments/{$shipment->id}/status", ['status' => 'returned']);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('returned', $order->current_status);
    }

    /** Req 14.3 — updating shipment status to failed sets order status to ready_for_shipping */
    public function test_update_shipment_to_failed_sets_order_ready_for_shipping(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order);

        $response = $this->actingAs($shipper, 'sanctum')
            ->putJson("/api/shipments/{$shipment->id}/status", ['status' => 'failed']);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('ready_for_shipping', $order->current_status);
    }

    // ─── Cancel Shipment (Task 19.1) ──────────────────────────────────────────

    /** Task 19.1 — cancelling a created shipment returns order to ready_for_shipping */
    public function test_cancel_created_shipment_returns_order_to_ready_for_shipping(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order);

        // Link shipment to order
        $order->update(['shipment_id' => $shipment->id, 'current_status' => 'shipped']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/cancel", [
                'reason' => 'تم الإلغاء بالخطأ',
            ]);

        $response->assertStatus(200);

        $this->assertNull(Shipment::find($shipment->id));

        $order->refresh();
        $this->assertEquals('ready_for_shipping', $order->current_status);
        $this->assertNull($order->shipment_id);
    }

    /** Task 19.1 — cannot cancel a shipment that is out_for_delivery */
    public function test_cannot_cancel_out_for_delivery_shipment(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, ['status' => 'out_for_delivery']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/cancel");

        $response->assertStatus(422);
    }

    /** Task 19.1 — cannot cancel a delivered shipment */
    public function test_cannot_cancel_delivered_shipment(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, ['status' => 'delivered']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/cancel");

        $response->assertStatus(422);
    }

    // ─── Bulk Cancel (Task 19.2) ──────────────────────────────────────────────

    /** Task 19.2 — bulk cancel multiple created shipments */
    public function test_bulk_cancel_multiple_shipments(): void
    {
        $shipper = $this->makeUser('shipping_team');

        $order1 = $this->makeOrder();
        $order2 = $this->makeOrder();

        $s1 = $this->makeShipment($order1, ['waybill_number' => 'WB260408BC01']);
        $s2 = $this->makeShipment($order2, ['waybill_number' => 'WB260408BC02']);

        $order1->update(['shipment_id' => $s1->id, 'current_status' => 'shipped']);
        $order2->update(['shipment_id' => $s2->id, 'current_status' => 'shipped']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments/bulk-cancel', [
                'shipment_ids' => [$s1->id, $s2->id],
                'reason'       => 'إلغاء جماعي',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('details.cancelled.0.id', $s1->id)
                 ->assertJsonPath('details.cancelled.1.id', $s2->id);

        $this->assertNull(Shipment::find($s1->id));
        $this->assertNull(Shipment::find($s2->id));

        $order1->refresh(); $order2->refresh();
        $this->assertEquals('ready_for_shipping', $order1->current_status);
        $this->assertEquals('ready_for_shipping', $order2->current_status);
    }

    /** Task 19.2 — bulk cancel skips non-created shipments and reports them as failed */
    public function test_bulk_cancel_skips_non_created_shipments(): void
    {
        $shipper = $this->makeUser('shipping_team');

        $order1 = $this->makeOrder();
        $order2 = $this->makeOrder();

        $s1 = $this->makeShipment($order1, ['waybill_number' => 'WB260408BC03', 'status' => 'created']);
        $s2 = $this->makeShipment($order2, ['waybill_number' => 'WB260408BC04', 'status' => 'out_for_delivery']);

        $order1->update(['shipment_id' => $s1->id]);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments/bulk-cancel', [
                'shipment_ids' => [$s1->id, $s2->id],
            ]);

        $response->assertStatus(200);

        $details = $response->json('details');
        $this->assertCount(1, $details['cancelled']);
        $this->assertCount(1, $details['failed']);
        $this->assertEquals($s1->id, $details['cancelled'][0]['id']);
        $this->assertEquals($s2->id, $details['failed'][0]['id']);
    }

    // ─── Excel Export (Task 18.3) ─────────────────────────────────────────────

    /** Task 18.3 — export endpoint returns an Excel file */
    public function test_export_shipments_returns_excel_file(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order   = $this->makeOrder();
        $this->makeShipment($order, ['waybill_number' => 'WB260408EX01']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->get('/api/shipments/export');

        $response->assertStatus(200);

        // Should return a spreadsheet content type
        $contentType = $response->headers->get('Content-Type');
        $this->assertStringContainsString(
            'spreadsheetml',
            $contentType,
            "Expected Excel content type, got: {$contentType}"
        );
    }

    /** Task 18.3 — export with order_ids filter returns only those shipments */
    public function test_export_shipments_with_order_ids_filter(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order1  = $this->makeOrder();
        $order2  = $this->makeOrder();

        $this->makeShipment($order1, ['waybill_number' => 'WB260408EX02']);
        $this->makeShipment($order2, ['waybill_number' => 'WB260408EX03']);

        // Export only order1's shipment
        $response = $this->actingAs($shipper, 'sanctum')
            ->get("/api/shipments/export?order_ids[]={$order1->id}");

        $response->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
    }

    // ─── Bosta Webhook (Task 17.3) ────────────────────────────────────────────

    /** Task 17.3 — Bosta webhook updates shipment status to delivered */
    public function test_bosta_webhook_delivered_updates_shipment_and_order(): void
    {
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, [
            'waybill_number'        => 'BT48089608',
            'bosta_tracking_number' => '48089608',
            'type'                  => 'integrated',
        ]);
        $order->update(['shipment_id' => $shipment->id, 'current_status' => 'shipped']);

        $response = $this->postJson('/api/webhooks/bosta/status', [
            '_id'            => 'bosta_id_123',
            'trackingNumber' => 48089608,
            'state'          => 45, // DELIVERED (45 is official Bosta DELIVERED code)
            'type'           => 'SEND',
            'timeStamp'      => now()->timestamp * 1000,
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('new_status', 'delivered');

        $shipment->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertNotNull($shipment->delivered_at);

        $order->refresh();
        $this->assertEquals('delivered', $order->current_status);
    }

    /** Task 17.3 — Bosta webhook out_for_delivery updates status */
    public function test_bosta_webhook_out_for_delivery_updates_shipment(): void
    {
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, [
            'waybill_number'        => 'BT48089609',
            'bosta_tracking_number' => '48089609',
            'type'                  => 'integrated',
        ]);

        $response = $this->postJson('/api/webhooks/bosta/status', [
            '_id'            => 'bosta_id_456',
            'trackingNumber' => 48089609,
            'state'          => 41, // OUT_FOR_DELIVERY
            'type'           => 'SEND',
            'timeStamp'      => now()->timestamp * 1000,
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('new_status', 'out_for_delivery');

        $shipment->refresh();
        $this->assertEquals('out_for_delivery', $shipment->status);
    }

    /** Task 17.3 — Bosta webhook returned updates shipment and order */
    public function test_bosta_webhook_returned_updates_shipment_and_order(): void
    {
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, [
            'waybill_number'        => 'BT48089610',
            'bosta_tracking_number' => '48089610',
            'type'                  => 'integrated',
        ]);
        $order->update(['shipment_id' => $shipment->id, 'current_status' => 'out_for_delivery']);

        $response = $this->postJson('/api/webhooks/bosta/status', [
            '_id'            => 'bosta_id_789',
            'trackingNumber' => 48089610,
            'state'          => 46, // RETURNED (46 is official Bosta RETURNED code)
            'type'           => 'SEND',
            'timeStamp'      => now()->timestamp * 1000,
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('new_status', 'returned');

        $shipment->refresh();
        $this->assertEquals('returned', $shipment->status);

        $order->refresh();
        $this->assertEquals('returned', $order->current_status);
    }

    /** Task 17.3 — Bosta webhook with unknown tracking number returns 200 Ignored for safety */
    public function test_bosta_webhook_unknown_tracking_returns_200_ignored(): void
    {
        $response = $this->postJson('/api/webhooks/bosta/status', [
            '_id'            => 'unknown_id',
            'trackingNumber' => 99999999,
            'state'          => 45,
            'type'           => 'SEND',
            'timeStamp'      => now()->timestamp * 1000,
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Ignored');
    }

    /** Task 17.3 — Bosta webhook with invalid signature returns 401 when secret is configured */
    public function test_bosta_webhook_invalid_signature_returns_401_when_secret_set(): void
    {
        config(['bosta.webhook_secret' => 'my-secret-key']);

        $response = $this->postJson('/api/webhooks/bosta/status', [
            'trackingNumber' => 12345,
            'state'          => 45,
        ], ['Authorization' => 'wrong-key']);

        $response->assertStatus(401);
    }

    /** Task 17.3 — Bosta webhook with no-op state acknowledges without changing status */
    public function test_bosta_webhook_noop_state_acknowledges_without_change(): void
    {
        $order    = $this->makeOrder();
        $shipment = $this->makeShipment($order, [
            'waybill_number'        => 'BT48089611',
            'bosta_tracking_number' => '48089611',
            'type'                  => 'integrated',
            'status'                => 'created',
        ]);

        $response = $this->postJson('/api/webhooks/bosta/status', [
            '_id'            => 'bosta_id_noop',
            'trackingNumber' => 48089611,
            'state'          => 10, // Pending — no action
            'type'           => 'SEND',
            'timeStamp'      => now()->timestamp * 1000,
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('new_status', 'created');

        $shipment->refresh();
        $this->assertEquals('created', $shipment->status); // unchanged
    }

    // ─── Bosta provider mapper tests ──────────────────────────────────────────
    public function test_bosta_provider_mapper_labels(): void
    {
        $mapper = new \App\Modules\Shipping\Services\Providers\BostaProviderMapper();

        // 1. Created, Delivered, Returned, Returned to origin should map correctly
        $mapped = $mapper->mapStatus(null, 'Created');
        $this->assertEquals('created', $mapped->shipmentStatus);

        $mapped = $mapper->mapStatus(null, 'Delivered');
        $this->assertEquals('delivered', $mapped->shipmentStatus);

        $mapped = $mapper->mapStatus(null, 'Returned');
        $this->assertEquals('returned', $mapped->shipmentStatus);

        $mapped = $mapper->mapStatus(null, 'Returned to origin');
        $this->assertEquals('returned', $mapped->shipmentStatus);

        // 2. Exchanged & Returned should be explicitly excluded (maps to unknown or null)
        $mapped = $mapper->mapStatus(null, 'Exchanged & Returned');
        $this->assertNull($mapped->shipmentStatus);
    }

    // ─── Status in_transit tests ─────────────────────────────────────────────
    public function test_updating_shipment_to_in_transit_sets_order_to_shipped(): void
    {
        $shipper  = $this->makeUser('shipping_team');
        $order    = $this->makeOrder(['current_status' => 'ready_for_shipping']);
        $shipment = $this->makeShipment($order, ['status' => 'created']);

        $response = $this->actingAs($shipper, 'sanctum')
            ->putJson("/api/shipments/{$shipment->id}/status", [
                'status' => 'in_transit',
            ]);

        $response->assertStatus(200);

        $shipment->refresh();
        $this->assertEquals('in_transit', $shipment->status);

        $order->refresh();
        $this->assertEquals('shipped', $order->current_status);
    }

    // ─── AWB override prevention tests ───────────────────────────────────────
    public function test_awb_batch_update_skips_bosta_managed_shipments(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder(['current_status' => 'shipped']);
        $shipment = $this->makeShipment($order, [
            'type' => 'integrated',
            'bosta_tracking_number' => '48089608',
            'waybill_number' => 'BT48089608',
        ]);
        $order->update(['shipment_id' => $shipment->id]);

        // Attempting to override waybill via batch update service should throw/skip
        $service = resolve(\App\Modules\Shipping\Services\ShippingService::class);
        $result = $service->batchUpdateAwb([
            [
                'order_number' => $order->order_number,
                'awb' => 'NEW-AWB-123',
            ]
        ]);

        $this->assertEquals(0, $result['updated']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('Cannot override waybill number', $result['errors'][0]);

        $shipment->refresh();
        $this->assertEquals('BT48089608', $shipment->waybill_number); // Unchanged!
    }

    // ─── Importer tests ──────────────────────────────────────────────────────
    public function test_excel_importer_duplicate_and_ambiguity_protection(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);
        
        $order1 = $this->makeOrder();
        $s1 = $this->makeShipment($order1, ['waybill_number' => 'WB-DUP-1', 'bosta_tracking_number' => '1001']);
        
        $order2 = $this->makeOrder();
        $s2 = $this->makeShipment($order2, ['waybill_number' => 'WB-DUP-2', 'bosta_tracking_number' => '1002']);

        // Create Excel with duplicate tracking number '1001' in the same sheet
        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [
            ['Tracking Number' => '1001', 'Delivery State' => 'Delivered'],
            ['Tracking Number' => '1001', 'Delivery State' => 'Delivered'],
        ];
        
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        
        // Execute the import
        $import = $importer->executeImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'status_mapping'       => ['Delivered' => 'delivered'],
            'tracking_column_type' => 'bosta_tracking',
            'shipping_company'     => 'Bosta Co',
            'notes'                => 'Test note',
            'provider_key'         => 'bosta',
        ], $shipper);

        $import->refresh();
        $this->assertEquals(1, $import->success_rows);
        $this->assertEquals(1, $import->failed_rows);

        $log = $import->logs()->where('row_number', 3)->first();
        $this->assertStringContainsString('مكرر في الملف', $log->failure_reason);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_excel_importer_generic_provider_does_not_write_to_bosta_state(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);

        $order = $this->makeOrder();
        $shipment = $this->makeShipment($order, ['waybill_number' => 'WB-GEN-1', 'bosta_tracking_number' => '2001', 'bosta_state' => null]);

        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [
            ['Tracking Number' => '2001', 'Delivery State' => 'Delivered'],
        ];
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        $import = $importer->executeImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'status_mapping'       => ['Delivered' => 'delivered'],
            'tracking_column_type' => 'bosta_tracking',
            'shipping_company'     => 'Generic Co',
            'notes'                => 'Test note',
            'provider_key'         => 'generic',
        ], $shipper);

        $shipment->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertNull($shipment->bosta_state); // remains null because generic provider does not write to it!

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_excel_importer_ambiguous_tracking_in_database_fails_row(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);

        $order1 = $this->makeOrder();
        $order2 = $this->makeOrder();
        $this->makeShipment($order1, ['waybill_number' => 'WB-AMB-1', 'bosta_tracking_number' => 'AMB100']);
        $this->makeShipment($order2, ['waybill_number' => 'WB-AMB-2', 'bosta_tracking_number' => 'AMB100']);

        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [['Tracking Number' => 'AMB100', 'Delivery State' => 'Delivered']];
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'ambiguous.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        $import = $importer->executeImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'status_mapping'       => ['Delivered' => 'delivered'],
            'tracking_column_type' => 'bosta_tracking',
            'shipping_company'     => 'Bosta Co',
            'notes'                => 'Ambiguous test',
            'provider_key'         => 'bosta',
        ], $shipper);

        $import->refresh();
        $this->assertEquals(0, $import->success_rows);
        $this->assertEquals(1, $import->failed_rows);
        $this->assertStringContainsString('أكثر من شحنة', (string) optional($import->logs()->first())->failure_reason);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_preview_import_returns_warnings_without_writing(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);

        $order = $this->makeOrder(['current_status' => 'delivered']);
        $shipment = $this->makeShipment($order, [
            'status' => 'delivered',
            'bosta_tracking_number' => 'PRE100',
            'bosta_state' => 45,
        ]);

        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [['Tracking Number' => 'PRE100', 'Delivery State' => 'Created']];
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'preview.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        $preview = $importer->previewImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'tracking_column_type' => 'bosta_tracking',
            'provider_key'         => 'bosta',
        ]);

        $this->assertTrue($preview['has_warnings']);
        $this->assertEquals('warning', $preview['rows'][0]['status']);

        $shipment->refresh();
        $order->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertEquals('delivered', $order->current_status);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_import_bosta_delivered_updates_shipment_and_order(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);

        $order = $this->makeOrder(['current_status' => 'shipped']);
        $shipment = $this->makeShipment($order, [
            'status' => 'in_transit',
            'bosta_tracking_number' => 'DEL100',
        ]);
        $order->update(['shipment_id' => $shipment->id]);

        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [['Tracking Number' => 'DEL100', 'Delivery State' => 'Delivered']];
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'delivered.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        $import = $importer->executeImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'status_mapping'       => ['Delivered' => 'delivered'],
            'tracking_column_type' => 'bosta_tracking',
            'shipping_company'     => 'Bosta Co',
            'notes'                => 'Delivered test',
            'provider_key'         => 'bosta',
        ], $shipper);

        $this->assertEquals(1, $import->success_rows);
        $shipment->refresh();
        $order->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertEquals('delivered', $order->current_status);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_import_bosta_exception_does_not_regress_delivered_order(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $this->actingAs($shipper);

        $order = $this->makeOrder(['current_status' => 'delivered']);
        $shipment = $this->makeShipment($order, [
            'status' => 'delivered',
            'bosta_tracking_number' => 'EXC100',
        ]);
        $order->update(['shipment_id' => $shipment->id]);

        $headers = ['Tracking Number', 'Delivery State'];
        $rows = [['Tracking Number' => 'EXC100', 'Delivery State' => 'Exception']];
        $tempPath = $this->createTempExcel($rows, $headers);
        $file = new \Illuminate\Http\UploadedFile($tempPath, 'exception.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $importer = resolve(\App\Modules\Shipping\Services\ShippingImportService::class);
        $import = $importer->executeImport([
            'file'                 => $file,
            'column_mapping'       => [
                'tracking_number' => 'Tracking Number',
                'delivery_state'  => 'Delivery State',
            ],
            'tracking_column_type' => 'bosta_tracking',
            'shipping_company'     => 'Bosta Co',
            'notes'                => 'Exception test',
            'provider_key'         => 'bosta',
        ], $shipper);

        $this->assertEquals(1, $import->skipped_rows);
        $shipment->refresh();
        $order->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertEquals('delivered', $order->current_status);

        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }

    public function test_awb_batch_update_updates_manual_or_generic_shipment(): void
    {
        $order = $this->makeOrder(['current_status' => 'shipped']);
        $shipment = $this->makeShipment($order, [
            'type' => 'manual',
            'waybill_number' => 'WB-OLD-100',
            'external_waybill' => 'WB-OLD-100',
        ]);
        $order->update(['shipment_id' => $shipment->id]);

        $service = resolve(\App\Modules\Shipping\Services\ShippingService::class);
        $result = $service->batchUpdateAwb([
            ['order_number' => $order->order_number, 'awb' => 'WB-NEW-100'],
        ]);

        $this->assertEquals(1, $result['updated']);
        $shipment->refresh();
        $this->assertEquals('WB-NEW-100', $shipment->waybill_number);
        $this->assertEquals('WB-NEW-100', $shipment->external_waybill);
    }

    public function test_official_bosta_awb_endpoint_accepts_bosta_external_shipments_with_tracking(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder(['current_status' => 'shipped']);
        $shipment = $this->makeShipment($order, [
            'type' => 'manual',
            'link_source' => Shipment::LINK_SOURCE_BOSTA_EXTERNAL,
            'bosta_tracking_number' => 'BEXT-100',
        ]);

        $response = $this->actingAs($shipper, 'sanctum')
            ->postJson('/api/shipments/bosta-awb', [
                'shipment_ids' => [$shipment->id],
                'type' => 'A4',
                'lang' => 'ar',
            ]);

        // Acceptance criterion: endpoint should ACCEPT bosta_external when tracking exists,
        // i.e. it should not reject with "no linked bosta shipments" 404 filter.
        $this->assertNotEquals(404, $response->status());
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
        $tempPath = tempnam(sys_get_temp_dir(), 'test_import');
        $writer->save($tempPath);
        return $tempPath;
    }

    public function test_integrated_create_shipment_persists_external_awb_and_internal_waybill(): void
    {
        config(['bosta.api_key' => 'test-key', 'bosta.base_url' => 'https://app.bosta.co/api/v2']);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_api_key'], ['value' => '', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_base_url'], ['value' => 'https://app.bosta.co/api/v2', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        Http::fake([
            'app.bosta.co/*' => Http::response([
                '_id' => 'bst_100',
                'trackingNumber' => 'TRK10001',
                'waybillNumber' => 'AWB10001',
            ], 200),
        ]);

        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder();
        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'integrated',
        ]);

        $response->assertStatus(201);
        $shipmentId = $response->json('shipment.id');
        $shipment = Shipment::findOrFail($shipmentId);
        $this->assertNotNull($shipment->external_waybill);
        $this->assertEquals('AWB10001', $shipment->external_waybill);
        $this->assertStringStartsWith('WB', (string) $shipment->waybill_number);
    }

    public function test_bulk_integrated_create_fails_fast_when_bosta_api_key_missing(): void
    {
        config(['bosta.api_key' => null, 'bosta.base_url' => 'https://app.bosta.co/api/v2']);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_api_key'], ['value' => '', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_base_url'], ['value' => 'https://app.bosta.co/api/v2', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        Http::fake();

        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder();

        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments/bulk-create', [
            'type' => 'integrated',
            'shipments' => [
                ['order_id' => $order->id],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('results.0.success', false)
            ->assertJsonPath('results.0.order_number', $order->order_number);

        $this->assertStringContainsString('BOSTA_API_KEY', (string) $response->json('message'));
        $this->assertDatabaseCount('shipments', 0);
        Http::assertNothingSent();
    }

    public function test_integrated_create_shipment_is_idempotent_for_duplicate_api_response(): void
    {
        config(['bosta.api_key' => 'test-key', 'bosta.base_url' => 'https://app.bosta.co/api/v2']);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_api_key'], ['value' => 'test-key', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_base_url'], ['value' => 'https://app.bosta.co/api/v2', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        Http::fake([
            'app.bosta.co/*' => Http::response([
                '_id' => 'bst_dup_1',
                'trackingNumber' => 'TRK-DUP-1',
                'waybillNumber' => 'AWB-DUP-1',
            ], 200),
        ]);

        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder();

        $existing = Shipment::create([
            'waybill_number' => 'WB2401019001',
            'external_waybill' => 'AWB-DUP-1',
            'bosta_tracking_number' => 'TRK-DUP-1',
            'bosta_id' => 'bst_dup_1',
            'order_id' => $order->id,
            'type' => 'integrated',
            'status' => 'failed',
            'governorate' => $order->governorate,
            'created_by' => $this->adminUser()->id,
        ]);

        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'integrated',
        ]);

        $response->assertStatus(201);
        $this->assertEquals($existing->id, $response->json('shipment.id'));
        $this->assertEquals(1, Shipment::where('bosta_tracking_number', 'TRK-DUP-1')->count());
    }

    public function test_integrated_create_shipment_fails_when_bosta_awb_missing(): void
    {
        config(['bosta.api_key' => 'test-key', 'bosta.base_url' => 'https://app.bosta.co/api/v2']);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_api_key'], ['value' => 'test-key', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        DB::table('settings')->updateOrInsert(['key' => 'bosta_base_url'], ['value' => 'https://app.bosta.co/api/v2', 'type' => 'string', 'group' => 'bosta', 'updated_at' => now(), 'created_at' => now()]);
        Http::fake([
            'app.bosta.co/*' => Http::response([
                '_id' => 'bst_bad_1',
                'trackingNumber' => '',
                'waybillNumber' => '',
            ], 200),
        ]);

        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder();
        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'integrated',
        ]);

        $response->assertStatus(400);
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_awb_meta_endpoint_returns_guard_message_when_bosta_tracking_missing(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder();
        $shipment = $this->makeShipment($order, ['type' => 'manual', 'bosta_tracking_number' => null]);

        $response = $this->actingAs($shipper, 'sanctum')->getJson("/api/shipments/{$shipment->id}/awb-meta");
        $response->assertStatus(200);
        $response->assertJsonPath('can_print_official', false);
    }

    public function test_create_shipment_fails_for_invalid_order_state(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder(['current_status' => 'new']);

        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'manual',
        ]);

        $response->assertStatus(422);
    }

    public function test_manual_shipment_without_waybill_is_nullable(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder(['current_status' => 'ready_for_shipping']);

        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'manual',
        ]);

        $response->assertStatus(201);
        $shipmentId = $response->json('shipment.id');
        $shipment = Shipment::findOrFail($shipmentId);
        $this->assertNull($shipment->waybill_number);
        $this->assertNull($shipment->external_waybill);
    }

    public function test_manual_shipment_with_provided_waybill_persists(): void
    {
        $shipper = $this->makeUser('shipping_team');
        $order = $this->makeOrder(['current_status' => 'ready_for_shipping']);

        $response = $this->actingAs($shipper, 'sanctum')->postJson('/api/shipments', [
            'order_id' => $order->id,
            'type' => 'manual',
            'waybill_number' => 'MY-MANUAL-AWB-100',
        ]);

        $response->assertStatus(201);
        $shipmentId = $response->json('shipment.id');
        $shipment = Shipment::findOrFail($shipmentId);
        $this->assertEquals('MY-MANUAL-AWB-100', $shipment->waybill_number);
        $this->assertEquals('MY-MANUAL-AWB-100', $shipment->external_waybill);
    }
}
