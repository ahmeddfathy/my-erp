<?php

namespace App\Modules\Notifications\Services;

use App\Events\NewNotificationEvent;
use App\Models\User;
use App\Modules\Notifications\Models\InternalNotification;
use Illuminate\Support\Facades\DB;

/**
 * Central notification dispatch service.
 * PRD §18 — 12+ notification types.
 *
 * PHASE 2 FIX: Replaced N+1 individual inserts with bulk insert for role notifications.
 */
class NotificationService
{
    /**
     * Send notification to a specific user.
     */
    public function notifyUser(
        int $userId,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $refType = null,
        ?int $refId = null
    ): InternalNotification {
        $notification = InternalNotification::create([
            'user_id'        => $userId,
            'type'           => $type,
            'title'          => $title,
            'body'           => $body,
            'data'           => $data,
            'is_read'        => false,
            'reference_type' => $refType,
            'reference_id'   => $refId,
        ]);

        // 🔴 Real-Time: push to user's private WebSocket channel
        broadcast(new NewNotificationEvent(
            userId:         $userId,
            notificationId: $notification->id,
            type:           $type,
            title:          $title,
            body:           $body,
            data:           $data,
            createdAt:      $notification->created_at->toISOString(),
        ));

        return $notification;
    }

    /**
     * Send notification to all users with a specific role.
     *
     * PHASE 2 FIX: Uses bulk insert instead of N individual inserts.
     * Before: foreach loop → N queries for N users
     * After:  single DB::table()->insert() → 1 query
     */
    public function notifyRole(
        string $roleName,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $refType = null,
        ?int $refId = null
    ): int {
        $userIds = User::role($roleName)->where('is_active', true)->pluck('id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        $now  = now();
        $rows = $userIds->map(fn($uid) => [
            'user_id'        => $uid,
            'type'           => $type,
            'title'          => $title,
            'body'           => $body,
            'data'           => json_encode($data),
            'is_read'        => false,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'created_at'     => $now,
            'updated_at'     => $now,
        ])->toArray();

        // Chunk to avoid hitting DB parameter limits on large user sets
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('internal_notifications')->insert($chunk);
        }

        // 🔴 Real-Time: push to each user's private WebSocket channel
        foreach ($userIds as $uid) {
            broadcast(new NewNotificationEvent(
                userId:         $uid,
                notificationId: 0, // bulk — frontend will refetch on panel open
                type:           $type,
                title:          $title,
                body:           $body,
                data:           $data,
                createdAt:      $now->toISOString(),
            ));
        }

        return count($rows);
    }

    /**
     * Send notification to multiple specific users.
     *
     * PHASE 2 FIX: Uses bulk insert instead of N individual inserts.
     */
    public function notifyUsers(
        array $userIds,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $refType = null,
        ?int $refId = null
    ): int {
        if (empty($userIds)) {
            return 0;
        }

        $now  = now();
        $rows = array_map(fn($uid) => [
            'user_id'        => $uid,
            'type'           => $type,
            'title'          => $title,
            'body'           => $body,
            'data'           => json_encode($data),
            'is_read'        => false,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'created_at'     => $now,
            'updated_at'     => $now,
        ], $userIds);

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('internal_notifications')->insert($chunk);
        }

        // 🔴 Real-Time: push to each user's private WebSocket channel
        foreach ($userIds as $uid) {
            broadcast(new NewNotificationEvent(
                userId:         $uid,
                notificationId: 0,
                type:           $type,
                title:          $title,
                body:           $body,
                data:           $data,
                createdAt:      $now->toISOString(),
            ));
        }

        return count($rows);
    }

    // ── PRD §18 — Specific Notification Helpers ─────────────────────────────

    /** §18.1 إشعار للأدمن بأوردر جديد */
    public function newOrderForAdmin(int $orderId, string $orderNumber): int
    {
        return $this->notifyRole(
            'admin',
            'new_order',
            'أوردر جديد',
            "تم إضافة أوردر جديد #{$orderNumber} ومحتاج توزيع",
            ['order_id' => $orderId],
            'order', $orderId
        );
    }

    /** §18.2 إشعار عند تعيين أوردر لأي عضو */
    public function orderAssigned(int $userId, int $orderId, string $orderNumber): InternalNotification
    {
        return $this->notifyUser(
            $userId,
            'order_assigned',
            'تم تعيين أوردر لك',
            "تم تعيين الأوردر #{$orderNumber} لك للمتابعة",
            ['order_id' => $orderId],
            'order', $orderId
        );
    }

    /** §18.3 إشعار يومي لمتابعة الأوردرات المؤجلة */
    public function followUpReminder(int $userId, int $orderId, string $orderNumber): InternalNotification
    {
        return $this->notifyUser(
            $userId,
            'follow_up_reminder',
            'تذكير بمتابعة أوردر',
            "الأوردر #{$orderNumber} محتاج متابعة — حان موعد الاتصال بالعميل",
            ['order_id' => $orderId],
            'order', $orderId
        );
    }

    /** §18.4 إشعار للأدمن عند رجوع أوردر تلقائياً */
    public function orderAutoReturned(int $orderId, string $orderNumber, string $previousOwnerName): int
    {
        return $this->notifyRole(
            'admin',
            'order_auto_returned',
            'أوردر رجع تلقائياً',
            "الأوردر #{$orderNumber} رجع تلقائياً بعد 4 أيام — كان مسؤول عنه: {$previousOwnerName}",
            ['order_id' => $orderId, 'previous_owner' => $previousOwnerName],
            'order', $orderId
        );
    }

    /** §18.5 إشعار للمخزن بأوردرات تحتاج تجهيز */
    public function ordersNeedPreparation(int $count): int
    {
        return $this->notifyRole(
            'warehouse_manager',
            'orders_need_preparation',
            'أوردرات تحتاج تجهيز',
            "يوجد {$count} أوردر/أوردرات جاهزة للتجهيز في المخزن",
            ['count' => $count]
        );
    }

    /** §18.6 إشعار للمخزن عند توفر قطعة تخص محجوز مؤكد */
    public function reservedConfirmedStockAvailable(int $orderId, string $orderNumber, string $variantSku): int
    {
        return $this->notifyRole(
            'warehouse_manager',
            'reserved_confirmed_available',
            'قطعة متوفرة لأوردر محجوز',
            "القطعة {$variantSku} متوفرة الآن — الأوردر #{$orderNumber} جاهز للتجهيز من حالة محجوز مؤكد",
            ['order_id' => $orderId, 'variant_sku' => $variantSku],
            'order', $orderId
        );
    }

    /** §18.7 إشعار لفريق الشحن بأوردرات جاهزة */
    public function ordersReadyForShipping(int $count): int
    {
        return $this->notifyRole(
            'shipping_team',
            'orders_ready_for_shipping',
            'أوردرات جاهزة للشحن',
            "يوجد {$count} أوردر/أوردرات جاهزة للشحن",
            ['count' => $count]
        );
    }

    /** §18.8 إشعار عند انخفاض المخزون */
    public function lowStockAlert(string $productName, string $variantSku, int $currentQty, int $threshold): int
    {
        $admins = $this->notifyRole(
            'admin',
            'low_stock',
            'تنبيه مخزون منخفض',
            "المنتج {$productName} ({$variantSku}) وصل إلى {$currentQty} — الحد الأدنى: {$threshold}",
            ['sku' => $variantSku, 'qty' => $currentQty, 'threshold' => $threshold]
        );
        $managers = $this->notifyRole(
            'warehouse_manager',
            'low_stock',
            'تنبيه مخزون منخفض',
            "المنتج {$productName} ({$variantSku}) وصل إلى {$currentQty}",
            ['sku' => $variantSku, 'qty' => $currentQty, 'threshold' => $threshold]
        );
        return $admins + $managers;
    }

    /** §18.9 إشعار عند فروقات الشحن */
    public function shippingCostDiff(int $shipmentId, string $waybill, float $expected, float $actual): int
    {
        $diff = $actual - $expected;
        return $this->notifyRole(
            'accountant',
            'shipping_cost_diff',
            'فرق في تكلفة الشحن',
            "الشحنة {$waybill} — المتوقع: {$expected} — الفعلي: {$actual} — الفرق: {$diff}",
            ['shipment_id' => $shipmentId, 'expected' => $expected, 'actual' => $actual, 'diff' => $diff],
            'shipment', $shipmentId
        );
    }

    /** §18.11 إشعار للأدمن عند عدم التجهيز في الموعد (قاعدة 3PM) */
    public function latePreparationAlert(int $orderId, string $orderNumber): int
    {
        return $this->notifyRole(
            'admin',
            'late_preparation',
            'تأخر في تجهيز أوردر',
            "الأوردر #{$orderNumber} لم يتم تجهيزه في الموعد المتوقع حسب قاعدة الساعة 3",
            ['order_id' => $orderId],
            'order', $orderId
        );
    }

    /** §18.12 إشعار للمحاسب بأوردرات تحتاج اعتماد تحصيل */
    public function ordersNeedCollection(int $count): int
    {
        return $this->notifyRole(
            'accountant',
            'orders_need_collection',
            'أوردرات تحتاج اعتماد تحصيل',
            "يوجد {$count} أوردر/أوردرات مسلمة تحتاج اعتماد من المحاسب",
            ['count' => $count]
        );
    }
}
