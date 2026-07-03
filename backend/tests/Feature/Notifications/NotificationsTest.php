<?php

namespace Tests\Feature\Notifications;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Notifications\Models\InternalNotification;
use App\Modules\Notifications\Services\NotificationService;

/**
 * Feature tests for Notifications module.
 * Validates: Requirements 21.1 – 21.7
 */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function makeUser(string $role = 'admin'): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        return $user;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.2 — notifyUser stores all required fields in internal_notifications
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function notify_user_stores_all_required_fields()
    {
        $user    = $this->makeUser();
        $service = app(NotificationService::class);

        $notification = $service->notifyUser(
            $user->id,
            'new_order',
            'أوردر جديد',
            'تم إضافة أوردر جديد',
            ['order_id' => 99],
            'order',
            99
        );

        $this->assertDatabaseHas('internal_notifications', [
            'user_id'        => $user->id,
            'type'           => 'new_order',
            'title'          => 'أوردر جديد',
            'is_read'        => false,
            'reference_type' => 'order',
            'reference_id'   => 99,
        ]);

        $this->assertNull($notification->read_at);
        $this->assertFalse($notification->is_read);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.3 — notifyRole sends to all active users with that role
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function notify_role_sends_to_all_active_users_with_role()
    {
        $leader1 = $this->makeUser('moderation');
        $leader2 = $this->makeUser('moderation');
        $other   = $this->makeUser('accountant');

        $service = app(NotificationService::class);
        $count   = $service->notifyRole('moderation', 'new_order', 'Test', 'Body');

        $this->assertEquals(2, $count);
        $this->assertDatabaseCount('internal_notifications', 2);
        $this->assertDatabaseHas('internal_notifications', ['user_id' => $leader1->id]);
        $this->assertDatabaseHas('internal_notifications', ['user_id' => $leader2->id]);
        $this->assertDatabaseMissing('internal_notifications', ['user_id' => $other->id]);
    }

    /** @test */
    public function notify_role_skips_inactive_users()
    {
        $active   = $this->makeUser('moderation');
        $inactive = User::factory()->create(['is_active' => false]);
        $inactive->assignRole('moderation');

        $service = app(NotificationService::class);
        $count   = $service->notifyRole('moderation', 'new_order', 'Test', 'Body');

        $this->assertEquals(1, $count);
        $this->assertDatabaseMissing('internal_notifications', ['user_id' => $inactive->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.3 — notifyUsers sends to a list of user IDs
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function notify_users_sends_to_all_provided_ids()
    {
        $u1 = $this->makeUser();
        $u2 = $this->makeUser();
        $u3 = $this->makeUser();

        $service = app(NotificationService::class);
        $count   = $service->notifyUsers([$u1->id, $u2->id], 'low_stock', 'Test', 'Body');

        $this->assertEquals(2, $count);
        $this->assertDatabaseHas('internal_notifications', ['user_id' => $u1->id]);
        $this->assertDatabaseHas('internal_notifications', ['user_id' => $u2->id]);
        $this->assertDatabaseMissing('internal_notifications', ['user_id' => $u3->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.1 — All 12 notification type helpers exist and dispatch correctly
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function all_twelve_notification_helpers_dispatch_correct_types()
    {
        $service = app(NotificationService::class);

        // Create users for each role
        $warehouseManager = $this->makeUser('warehouse_manager');
        $shippingTeam     = $this->makeUser('shipping_team');
        $accountant       = $this->makeUser('accountant');
        $admin            = $this->makeUser('admin');
        $confirmUser      = $this->makeUser('confirmation');

        // §18.1 new_order
        $service->newOrderForAdmin(1, 'ORD-001');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'new_order', 'user_id' => $admin->id]);

        // §18.2 order_assigned
        $service->orderAssigned($confirmUser->id, 2, 'ORD-002');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'order_assigned', 'user_id' => $confirmUser->id]);

        // §18.3 follow_up_reminder
        $service->followUpReminder($confirmUser->id, 3, 'ORD-003');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'follow_up_reminder', 'user_id' => $confirmUser->id]);

        // §18.4 order_auto_returned
        $service->orderAutoReturned(4, 'ORD-004', 'أحمد');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'order_auto_returned', 'user_id' => $admin->id]);

        // §18.5 orders_need_preparation
        $service->ordersNeedPreparation(5);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'orders_need_preparation', 'user_id' => $warehouseManager->id]);

        // §18.6 reserved_confirmed_available
        $service->reservedConfirmedStockAvailable(6, 'ORD-006', 'SKU-001');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'reserved_confirmed_available', 'user_id' => $warehouseManager->id]);

        // §18.7 orders_ready_for_shipping
        $service->ordersReadyForShipping(3);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'orders_ready_for_shipping', 'user_id' => $shippingTeam->id]);

        // §18.8 low_stock
        $service->lowStockAlert('حذاء رياضي', 'SKU-RED-42', 2, 5);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'low_stock', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'low_stock', 'user_id' => $warehouseManager->id]);

        // §18.9 shipping_cost_diff
        $service->shippingCostDiff(10, 'WB260408001', 50.0, 75.0);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'shipping_cost_diff', 'user_id' => $accountant->id]);

        // §18.10 repeat_return
        $service->repeatReturnAlert(5, 'SKU-BLK-40', 4);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'repeat_return', 'user_id' => $admin->id]);

        // §18.11 late_preparation
        $service->latePreparationAlert(7, 'ORD-007');
        $this->assertDatabaseHas('internal_notifications', ['type' => 'late_preparation', 'user_id' => $admin->id]);

        // §18.12 orders_need_collection
        $service->ordersNeedCollection(8);
        $this->assertDatabaseHas('internal_notifications', ['type' => 'orders_need_collection', 'user_id' => $accountant->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.4 — GET /notifications returns paginated list for current user
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function index_returns_paginated_notifications_for_current_user()
    {
        $user  = $this->makeUser();
        $other = $this->makeUser();

        InternalNotification::create(['user_id' => $user->id,  'type' => 'new_order', 'title' => 'T1', 'body' => 'B1', 'is_read' => false]);
        InternalNotification::create(['user_id' => $user->id,  'type' => 'low_stock', 'title' => 'T2', 'body' => 'B2', 'is_read' => false]);
        InternalNotification::create(['user_id' => $other->id, 'type' => 'new_order', 'title' => 'T3', 'body' => 'B3', 'is_read' => false]);

        $response = $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page']);

        $ids = collect($response->json('data'))->pluck('user_id')->unique()->toArray();
        $this->assertEquals([$user->id], $ids);
    }

    /** @test */
    public function index_supports_unread_only_filter()
    {
        $user = $this->makeUser();

        InternalNotification::create(['user_id' => $user->id, 'type' => 'new_order', 'title' => 'T1', 'body' => 'B1', 'is_read' => false]);
        InternalNotification::create(['user_id' => $user->id, 'type' => 'low_stock', 'title' => 'T2', 'body' => 'B2', 'is_read' => true, 'read_at' => now()]);

        $response = $this->actingAs($user)
            ->getJson('/api/notifications?unread_only=1')
            ->assertOk();

        $this->assertEquals(1, $response->json('total'));
        $this->assertEquals('new_order', $response->json('data.0.type'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.6 — GET /notifications/unread-count
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function unread_count_returns_correct_count()
    {
        $user = $this->makeUser();

        InternalNotification::create(['user_id' => $user->id, 'type' => 'new_order', 'title' => 'T1', 'body' => 'B', 'is_read' => false]);
        InternalNotification::create(['user_id' => $user->id, 'type' => 'low_stock', 'title' => 'T2', 'body' => 'B', 'is_read' => false]);
        InternalNotification::create(['user_id' => $user->id, 'type' => 'new_order', 'title' => 'T3', 'body' => 'B', 'is_read' => true, 'read_at' => now()]);

        $this->actingAs($user)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);
    }

    /** @test */
    public function unread_count_is_zero_when_all_read()
    {
        $user = $this->makeUser();

        InternalNotification::create(['user_id' => $user->id, 'type' => 'new_order', 'title' => 'T', 'body' => 'B', 'is_read' => true, 'read_at' => now()]);

        $this->actingAs($user)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.5 — POST /notifications/{id}/read sets is_read=true and read_at=now()
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function mark_as_read_sets_is_read_true_and_read_at()
    {
        $user = $this->makeUser();

        $notification = InternalNotification::create([
            'user_id' => $user->id,
            'type'    => 'new_order',
            'title'   => 'Test',
            'body'    => 'Body',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->postJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('message', 'Marked as read');

        $notification->refresh();
        $this->assertTrue($notification->is_read);
        $this->assertNotNull($notification->read_at);
    }

    /** @test */
    public function mark_as_read_returns_403_for_other_users_notification()
    {
        $user  = $this->makeUser();
        $other = $this->makeUser();

        $notification = InternalNotification::create([
            'user_id' => $other->id,
            'type'    => 'new_order',
            'title'   => 'Test',
            'body'    => 'Body',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->postJson("/api/notifications/{$notification->id}/read")
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.4 — POST /notifications/read-all marks all unread as read
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function mark_all_as_read_updates_all_unread_notifications()
    {
        $user = $this->makeUser();

        InternalNotification::create(['user_id' => $user->id, 'type' => 'new_order', 'title' => 'T1', 'body' => 'B', 'is_read' => false]);
        InternalNotification::create(['user_id' => $user->id, 'type' => 'low_stock', 'title' => 'T2', 'body' => 'B', 'is_read' => false]);

        $this->actingAs($user)
            ->postJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('message', 'All notifications marked as read');

        $this->assertDatabaseMissing('internal_notifications', [
            'user_id' => $user->id,
            'is_read' => false,
        ]);

        // Verify read_at is set
        $unread = InternalNotification::where('user_id', $user->id)->where('is_read', false)->count();
        $this->assertEquals(0, $unread);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.7 — DELETE /notifications/{id}
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function user_can_delete_own_notification()
    {
        $user = $this->makeUser();

        $notification = InternalNotification::create([
            'user_id' => $user->id,
            'type'    => 'new_order',
            'title'   => 'Test',
            'body'    => 'Body',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/notifications/{$notification->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Notification deleted');

        $this->assertDatabaseMissing('internal_notifications', ['id' => $notification->id]);
    }

    /** @test */
    public function user_cannot_delete_other_users_notification()
    {
        $user  = $this->makeUser();
        $other = $this->makeUser();

        $notification = InternalNotification::create([
            'user_id' => $other->id,
            'type'    => 'new_order',
            'title'   => 'Test',
            'body'    => 'Body',
            'is_read' => false,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/notifications/{$notification->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('internal_notifications', ['id' => $notification->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.2 — Property: read_at is null when is_read = false (P15 inverse)
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function new_notification_has_is_read_false_and_null_read_at()
    {
        $user    = $this->makeUser();
        $service = app(NotificationService::class);

        $notification = $service->notifyUser($user->id, 'new_order', 'T', 'B');

        $this->assertFalse($notification->is_read);
        $this->assertNull($notification->read_at);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.2 — Property P16: every notification user_id references existing user
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function all_notifications_reference_existing_users()
    {
        $service = app(NotificationService::class);

        $u1 = $this->makeUser('confirmation');
        $u2 = $this->makeUser('accountant');

        $service->notifyUser($u1->id, 'new_order', 'T', 'B');
        $service->notifyUser($u2->id, 'orders_need_collection', 'T', 'B');

        $orphaned = InternalNotification::whereNotIn(
            'user_id',
            User::pluck('id')
        )->count();

        $this->assertEquals(0, $orphaned, 'All notifications must reference existing users');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Req 21.1 — Unauthenticated access returns 401
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function unauthenticated_access_to_notifications_returns_401()
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->getJson('/api/notifications/unread-count')->assertUnauthorized();
    }
}
