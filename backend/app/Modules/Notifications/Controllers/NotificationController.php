<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Models\InternalNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** GET /notifications — Current user's notifications */
    public function index(Request $request)
    {
        $query = InternalNotification::forUser(auth()->id())->latest();

        if ($request->boolean('unread_only')) {
            $query->unread();
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        return response()->json($query->paginate(30));
    }

    /** GET /notifications/unread-count */
    public function unreadCount()
    {
        $count = InternalNotification::forUser(auth()->id())->unread()->count();

        return response()->json(['unread_count' => $count]);
    }

    /** POST /notifications/{notification}/read */
    public function markAsRead(InternalNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->markAsRead();

        return response()->json(['message' => 'Marked as read']);
    }

    /** POST /notifications/read-all */
    public function markAllAsRead()
    {
        InternalNotification::forUser(auth()->id())
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['message' => 'All notifications marked as read']);
    }

    /** DELETE /notifications/{notification} */
    public function destroy(InternalNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->delete();

        return response()->json(['message' => 'Notification deleted']);
    }

    /** GET /notifications/types — Available notification types */
    public function types()
    {
        return response()->json([
            'new_order'                   => 'أوردر جديد — للتيم ليدر',
            'order_assigned'              => 'تم تعيين أوردر — للعضو المسؤول',
            'follow_up_reminder'          => 'تذكير بمتابعة — يومي',
            'order_auto_returned'         => 'أوردر رجع تلقائياً — للتيم ليدر',
            'orders_need_preparation'     => 'أوردرات تحتاج تجهيز — للمخزن',
            'reserved_confirmed_available'=> 'قطعة متوفرة لمحجوز مؤكد — للمخزن',
            'orders_ready_for_shipping'   => 'أوردرات جاهزة للشحن — لفريق الشحن',
            'low_stock'                   => 'تنبيه مخزون منخفض — للإدارة والمخزن',
            'shipping_cost_diff'          => 'فرق تكلفة شحن — للمحاسب',
            'repeat_return'               => 'تكرار مرتجع — للإدارة',
            'late_preparation'            => 'تأخر تجهيز (قاعدة 3PM) — للأدمن',
            'orders_need_collection'      => 'أوردرات تحتاج اعتماد تحصيل — للمحاسب',
        ]);
    }
}
