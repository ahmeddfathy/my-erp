<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Notifications\Services\NotificationService;
use Carbon\Carbon;

/**
 * PRD §7.8 — Send alert to Admin if a confirmed order was not prepared/shipped
 *             by its preparation deadline (based on 3PM cutoff rule).
 * Req 11.3 — only confirmed orders (NOT reserved_confirmed) trigger alerts.
 */
class AlertLatePreparations extends Command
{
    protected $signature   = 'orders:alert-late-preparations';
    protected $description = 'Alert admin for confirmed orders not prepared by their deadline (PRD §7.8)';

    public function __construct(protected NotificationService $notificationService)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $now = Carbon::now();

        // Req 11.4 — reserved_confirmed orders are EXCLUDED from this alert
        $lateOrders = Order::where('current_status', 'confirmed')
            ->whereNotNull('preparation_deadline')
            ->where('preparation_deadline', '<', $now)
            ->where('preparation_alert_sent', false)
            ->get();

        $count = 0;

        foreach ($lateOrders as $order) {
            // Req 11.3 — send late_preparation notification to admin
            $this->notificationService->latePreparationAlert($order->id, $order->order_number);

            // Mark alert sent so we don't spam
            $order->update(['preparation_alert_sent' => true]);

            $this->warn("Late preparation alert for Order #{$order->order_number}");
            $count++;
        }

        $this->info("Sent {$count} late preparation alerts.");
    }
}
