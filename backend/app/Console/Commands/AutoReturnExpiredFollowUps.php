<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Notifications\Services\NotificationService;
use Carbon\Carbon;

/**
 * PRD §7.5 — Auto-return orders to the unassigned queue if follow-up date passed 4+ days ago
 *             with no confirmation.
 */
class AutoReturnExpiredFollowUps extends Command
{
    protected $signature   = 'orders:auto-return-expired';
    protected $description = 'Return postponed orders to unassigned pool if follow-up expired (PRD §7.5)';

    public function __construct(protected NotificationService $notificationService)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $now = Carbon::now();

        $expiredOrders = Order::where('current_status', 'postponed_by_customer')
            ->whereNotNull('auto_return_at')
            ->where('auto_return_at', '<=', $now)
            ->get();

        $count = 0;

        foreach ($expiredOrders as $order) {
            // Return to unassigned pool (unassign + set status back to new)
            $prevOwner     = $order->current_owner_id;
            $prevOwnerName = $prevOwner
                ? (User::find($prevOwner)?->name ?? "User #{$prevOwner}")
                : 'Unknown';

            $order->update([
                'current_status'   => 'new',
                'current_owner_id' => null,
                'auto_return_at'   => null,
                'updated_by'       => null,
            ]);

            // Add a system note
            $order->notes()->create([
                'body'       => "Auto-returned from follow-up (was assigned to user #{$prevOwner}). No confirmation after 4 days.",
                'created_by' => 1, // System user
            ]);

            // Req 10.5 — notify admin about auto-returned order
            $this->notificationService->orderAutoReturned($order->id, $order->order_number, $prevOwnerName);

            $count++;
        }

        $this->info("Auto-returned {$count} expired follow-up orders to unassigned pool.");
    }
}
