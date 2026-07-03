<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderAuditLog;
use App\Modules\OrdersOperations\Models\OrderItem;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $confirmationUser;
    protected Order $order;
    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->admin->givePermissionTo(['orders.create', 'orders.edit', 'orders.view_all', 'orders.assign']);

        $this->confirmationUser = User::factory()->create();
        $this->confirmationUser->assignRole('confirmation');
        $this->confirmationUser->givePermissionTo(['orders.create', 'orders.edit', 'orders.view_own']);

        $this->variant = ProductVariant::factory()->create();
        $this->order = Order::factory()->create([
            'current_owner_id' => $this->confirmationUser->id,
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * ✅ TEST 1: Log Order Creation
     */
    public function test_order_creation_is_logged()
    {
        OrderAuditLog::logAction(
            $this->order->id,
            'created',
            null,
            ['customer_name' => $this->order->customer_name],
            'تم إنشاء طلب جديد'
        );

        $this->assertDatabaseHas('order_audit_logs', [
            'order_id' => $this->order->id,
            'action' => 'created',
            'changed_by' => auth()->id(),
        ]);
    }

    /**
     * ✅ TEST 2: Log Status Change
     */
    public function test_status_change_is_logged()
    {
        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", [
                'status' => 'confirmed'
            ]);

        $this->assertDatabaseHas('order_audit_logs', [
            'order_id' => $this->order->id,
            'action' => 'status_changed',
            'changed_by' => $this->admin->id,
        ]);
    }

    /**
     * ✅ TEST 3: Log Item Addition
     */
    public function test_item_addition_is_logged()
    {
        OrderAuditLog::logAction(
            $this->order->id,
            'item_added',
            null,
            ['variant_id' => $this->variant->id, 'qty' => 2],
            'تم إضافة منتج للطلب'
        );

        $this->assertDatabaseHas('order_audit_logs', [
            'order_id' => $this->order->id,
            'action' => 'item_added',
        ]);
    }

    /**
     * ✅ TEST 4: Log Item Removal
     */
    public function test_item_removal_is_logged()
    {
        $item = OrderItem::factory()->create(['order_id' => $this->order->id]);

        OrderAuditLog::logAction(
            $this->order->id,
            'item_removed',
            ['variant_id' => $item->variant_id, 'qty' => $item->qty],
            null,
            'تم حذف منتج من الطلب'
        );

        $this->assertDatabaseHas('order_audit_logs', [
            'order_id' => $this->order->id,
            'action' => 'item_removed',
        ]);
    }

    /**
     * ✅ TEST 5: Log Order Assignment
     */
    public function test_order_assignment_is_logged()
    {
        $newUser = User::factory()->create();
        $newUser->givePermissionTo('orders.view_own');

        OrderAuditLog::logAction(
            $this->order->id,
            'assigned',
            ['assigned_to' => $this->confirmationUser->id],
            ['assigned_to' => $newUser->id],
            "تم تعيين الطلب إلى {$newUser->name}"
        );

        $this->assertDatabaseHas('order_audit_logs', [
            'order_id' => $this->order->id,
            'action' => 'assigned',
        ]);
    }

    /**
     * ✅ TEST 6: View Audit Log
     */
    public function test_can_view_audit_log()
    {
        OrderAuditLog::logAction($this->order->id, 'created');
        OrderAuditLog::logAction($this->order->id, 'status_changed');

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-log");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'audit_logs.data');
    }

    /**
     * ✅ TEST 7: Confirmation User Can View Own Order Audit
     */
    public function test_confirmation_user_can_view_own_order_audit()
    {
        OrderAuditLog::logAction($this->order->id, 'created');

        $response = $this->actingAs($this->confirmationUser)
            ->getJson("/api/orders/{$this->order->id}/audit-log");

        $response->assertStatus(200);
    }

    /**
     * ✅ TEST 8: Confirmation User Cannot View Other Order Audit
     */
    public function test_confirmation_user_cannot_view_other_order_audit()
    {
        $otherOrder = Order::factory()->create([
            'current_owner_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->confirmationUser)
            ->getJson("/api/orders/{$otherOrder->id}/audit-log");

        $response->assertStatus(403);
    }

    /**
     * ✅ TEST 9: Get Audit Summary
     */
    public function test_can_get_audit_summary()
    {
        OrderAuditLog::logAction($this->order->id, 'created', null, null, 'تم الإنشاء');
        OrderAuditLog::logAction($this->order->id, 'status_changed', null, null, 'تم التحديث');

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-summary");

        $response->assertStatus(200);
        $response->assertJsonPath('total_changes', 2);
        $response->assertJsonPath('created_by', $this->order->createdBy->name);
    }

    /**
     * ✅ TEST 10: Get Change History
     */
    public function test_can_get_change_history()
    {
        OrderAuditLog::logAction($this->order->id, 'created', null, null, 'تم الإنشاء');
        OrderAuditLog::logAction($this->order->id, 'status_changed', null, null, 'تم التحديث');

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/change-history");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'history');
    }

    /**
     * ✅ TEST 11: Track Who Made Changes
     */
    public function test_can_track_who_made_changes()
    {
        $this->actingAs($this->admin)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'confirmed']);

        $this->actingAs($this->confirmationUser)
            ->putJson("/api/orders/{$this->order->id}/status", ['status' => 'preparing']);

        $logs = OrderAuditLog::where('order_id', $this->order->id)->get();

        $this->assertEquals($this->admin->id, $logs[0]->changed_by);
        $this->assertEquals($this->confirmationUser->id, $logs[1]->changed_by);
    }

    /**
     * ✅ TEST 12: Get User Permissions
     */
    public function test_can_get_user_permissions()
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/permissions");

        $response->assertStatus(200);
        $response->assertJsonPath('permissions.can_edit', true);
        $response->assertJsonPath('permissions.can_assign', true);
        $response->assertJsonPath('permissions.can_view_audit', true);
    }

    /**
     * ✅ TEST 13: Confirmation User Permissions
     */
    public function test_confirmation_user_permissions()
    {
        $response = $this->actingAs($this->confirmationUser)
            ->getJson("/api/orders/{$this->order->id}/permissions");

        $response->assertStatus(200);
        $response->assertJsonPath('permissions.can_edit', true);
        $response->assertJsonPath('permissions.can_assign', false);
    }

    /**
     * ✅ TEST 14: Log Old and New Values
     */
    public function test_log_contains_old_and_new_values()
    {
        OrderAuditLog::logAction(
            $this->order->id,
            'updated',
            ['customer_name' => 'أحمد'],
            ['customer_name' => 'محمد'],
            'تم تحديث اسم العميل'
        );

        $log = OrderAuditLog::where('order_id', $this->order->id)->first();

        $this->assertEquals('أحمد', $log->old_values['customer_name']);
        $this->assertEquals('محمد', $log->new_values['customer_name']);
    }

    /**
     * ✅ TEST 15: Audit Log Pagination
     */
    public function test_audit_log_pagination()
    {
        for ($i = 0; $i < 25; $i++) {
            OrderAuditLog::logAction($this->order->id, 'status_changed');
        }

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-log?page=1&per_page=10");

        $response->assertStatus(200);
        $response->assertJsonCount(10, 'audit_logs.data');
    }

    /**
     * ✅ TEST 16: Action Labels in Arabic
     */
    public function test_action_labels_in_arabic()
    {
        $log = OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'status_changed',
            'changed_by' => $this->admin->id,
        ]);

        $this->assertEquals('تم تغيير الحالة', $log->action_label);
    }

    /**
     * ✅ TEST 17: Get User Name from Audit Log
     */
    public function test_can_get_user_name_from_audit_log()
    {
        $log = OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'created',
            'changed_by' => $this->admin->id,
        ]);

        $this->assertEquals($this->admin->name, $log->user_name);
    }

    /**
     * ✅ TEST 18: Summary Groups Changes by User
     */
    public function test_summary_groups_changes_by_user()
    {
        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'created',
            'changed_by' => $this->admin->id,
        ]);

        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'status_changed',
            'changed_by' => $this->admin->id,
        ]);

        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'item_added',
            'changed_by' => $this->confirmationUser->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-summary");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'changes_by_user');
    }

    /**
     * ✅ TEST 19: Summary Shows Last Modified Info
     */
    public function test_summary_shows_last_modified_info()
    {
        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'created',
            'changed_by' => $this->admin->id,
        ]);

        sleep(1);

        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'status_changed',
            'changed_by' => $this->confirmationUser->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-summary");

        $response->assertStatus(200);
        $response->assertJsonPath('last_modified_by', $this->confirmationUser->name);
    }

    /**
     * ✅ TEST 20: Audit Log Includes Timestamps
     */
    public function test_audit_log_includes_timestamps()
    {
        OrderAuditLog::create([
            'order_id' => $this->order->id,
            'action' => 'created',
            'changed_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/orders/{$this->order->id}/audit-log");

        $response->assertStatus(200);
        $this->assertNotNull($response->json('audit_logs.data.0.created_at'));
    }
}
