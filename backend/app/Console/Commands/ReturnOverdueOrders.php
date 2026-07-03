<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\OrdersOperations\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReturnOverdueOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:return-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Return unconfirmed postponed orders older than 4 days to the unassigned queue';

    /**
     * Execute the console command.
     *
     * PHASE 4 FIX:
     * - Added status log entry when returning orders (was silently updating with no audit trail)
     * - Added notification to admins about auto-returned orders
     * - Used chunk() to avoid memory issues on large datasets
     * - Added return value for scheduler monitoring
     */
    public function handle(): int
    {
        $this->info('Finding overdue orders to return...');

        $thresholdDate = Carbon::now()->subDays(4);
        $count = 0;

        Order::whereNotNull('current_owner_id')
            ->whereIn('current_status', ['new', 'postponed_by_customer'])
            ->where('updated_at', '<', $thresholdDate)
            ->with('owner:id,name')
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $previousOwnerName = $order->owner->name ?? 'Unknown';

                    $order->update(['current_owner_id' => null]);

                    // PHASE 4 FIX: Log the auto-return in status logs for audit trail
                    \App\Modules\OrdersOperations\Models\OrderStatusLog::create([
                        'order_id'    => $order->id,
                        'from_status' => $order->current_status,
                        'to_status'   => $order->current_status,
                        'changed_by'  => null,
                        'notes'       => "Auto-returned after 4 days — was assigned to: {$previousOwnerName}",
                    ]);

                    // PHASE 4 FIX: Notify admins
                    app(\App\Modules\Notifications\Services\NotificationService::class)
                        ->orderAutoReturned($order->id, $order->order_number, $previousOwnerName);

                    $count++;
                }
            });

        $this->info("Successfully returned {$count} orders to the unassigned queue.");
        Log::info("Auto-Return Scheduler executed: returned {$count} overdue orders.");

        return Command::SUCCESS;
    }
}
