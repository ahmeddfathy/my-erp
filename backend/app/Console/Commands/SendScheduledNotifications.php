<?php

namespace App\Console\Commands;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Console\Command;

/**
 * PRD §18 — Daily follow-up reminders + late preparation alerts + collection reminders.
 * Schedule: Run every hour via Laravel scheduler.
 */
class SendScheduledNotifications extends Command
{
    protected $signature = 'notifications:send-scheduled';
    protected $description = 'Send scheduled notifications (follow-ups, late prep, pending collections)';

    public function handle(NotificationService $notificationService): int
    {
        $sent = 0;

        // §18.3 — إشعار يومي لمتابعة الأوردرات المؤجلة
        $followUps = \App\Modules\OrdersOperations\Models\OrderFollowUp::whereDate('follow_up_at', today())
            ->whereHas('order', fn($q) => $q->where('current_status', 'postponed_by_customer'))
            ->with('order')
            ->get();

        foreach ($followUps as $followUp) {
            // Skip if no assigned user (shouldn't happen, but guard against null)
            if (!$followUp->assigned_to) {
                continue;
            }
            $notificationService->followUpReminder(
                $followUp->assigned_to,
                $followUp->order_id,
                $followUp->order->order_number
            );
            $sent++;
        }
        $this->info("Follow-up reminders: {$followUps->count()}");

        // §18.5 — إشعار للمخزن بأوردرات تحتاج تجهيز
        $needPrep = Order::where('current_status', 'confirmed')
            ->whereDoesntHave('warehouseTask', fn($q) => $q->whereIn('status', ['pending', 'in_progress']))
            ->count();

        if ($needPrep > 0) {
            $notificationService->ordersNeedPreparation($needPrep);
            $sent++;
        }

        // §18.7 — إشعار لفريق الشحن بأوردرات جاهزة
        $readyForShipping = Order::where('current_status', 'ready_for_shipping')
            ->whereNull('shipment_id')
            ->count();

        if ($readyForShipping > 0) {
            $notificationService->ordersReadyForShipping($readyForShipping);
            $sent++;
        }

        // §18.11 — تأخر تجهيز (قاعدة 3PM)
        $lateOrders = Order::where('current_status', 'confirmed')
            ->where('preparation_alert_sent', false)
            ->whereNotNull('preparation_deadline')
            ->where('preparation_deadline', '<', now())
            ->get();

        foreach ($lateOrders as $order) {
            $notificationService->latePreparationAlert($order->id, $order->order_number);
            $order->update(['preparation_alert_sent' => true]);
            $sent++;
        }
        $this->info("Late preparation alerts: {$lateOrders->count()}");

        // §18.12 — إشعار للمحاسب بأوردرات تحتاج اعتماد تحصيل
        $awaitingCollection = Order::where('current_status', 'delivered')
            ->whereDoesntHave('collection')
            ->count();

        if ($awaitingCollection > 0) {
            $notificationService->ordersNeedCollection($awaitingCollection);
            $sent++;
        }

        // §18.8 — إشعار مخزون منخفض
        // PHASE 4 FIX: Use DB query instead of loading all stocks into memory
        $lowStockItems = \App\Modules\InventoryWarehouse\Models\Stock::with(['variant.product:id,name'])
            ->whereRaw('qty <= COALESCE(low_stock_threshold, 5)')
            ->where('qty', '>', 0) // Only alert on low, not zero (zero handled separately)
            ->get();

        foreach ($lowStockItems as $stock) {
            $notificationService->lowStockAlert(
                $stock->variant->product->name ?? 'N/A',
                $stock->variant->sku ?? 'N/A',
                $stock->qty,
                $stock->low_stock_threshold ?? 5
            );
            $sent++;
        }

        $this->info("Total notifications sent: {$sent}");
        return Command::SUCCESS;
    }
}
