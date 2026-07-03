<?php

namespace App\Modules\Shipping\Jobs;

use App\Events\OrderStatusChangedEvent;
use App\Events\ShipmentStatusChangedEvent;
use App\Modules\Shipping\Models\BostaWebhookEvent;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\BostaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SyncBostaStatusJob — fallback status sync for Bosta shipments.
 *
 * Polls Bosta API for shipments whose webhooks may have been missed.
 * Uses the same processing logic as BostaWebhookController.
 *
 * See docs/bosta-analytics-integration-implementation-report-2026-04-27.md §4.8
 *
 * Schedule in Console\Kernel.php:
 *   $schedule->job(new SyncBostaStatusJob)->hourly();
 *   $schedule->job(new SyncBostaStatusJob(30))->dailyAt('03:00'); // older shipments
 */
class SyncBostaStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    private int $lookbackDays;

    public function __construct(int $lookbackDays = 14)
    {
        $this->lookbackDays = $lookbackDays;
    }

    public function handle(): void
    {
        // Bosta integration bypass switch
        if (true) {
            Log::info('Bosta fallback sync job execution skipped because Bosta integration is disabled/inactive.');
            return;
        }

        $bosta = new BostaService();

        // Find integrated shipments that are still in-transit (not terminal states)
        $shipments = Shipment::with('order')
            ->where('type', 'integrated')
            ->whereNotNull('bosta_tracking_number')
            ->whereNotIn('status', ['delivered', 'returned', 'failed'])
            ->where('created_at', '>=', now()->subDays($this->lookbackDays))
            ->orderBy('bosta_last_synced_at', 'asc')  // Oldest-synced first
            ->limit(100)                               // Respect rate limits
            ->get();

        $synced  = 0;
        $failed  = 0;
        $skipped = 0;

        foreach ($shipments as $shipment) {
            try {
                $data = $bosta->getShipmentStatus($shipment->bosta_tracking_number);

                if (!$data) {
                    $failed++;
                    continue;
                }

                $state = (int) ($data['state'] ?? $data['CurrentStatus']['state'] ?? 0);
                if (!$state) {
                    $skipped++;
                    continue;
                }

                // Build a synthetic webhook-like payload for consistent processing
                $payload = [
                    '_id'                  => $data['_id'] ?? $shipment->bosta_id,
                    'trackingNumber'       => $shipment->bosta_tracking_number,
                    'state'                => $state,
                    'type'                 => $data['type'] ?? null,
                    'cod'                  => $data['cod'] ?? null,
                    'businessReference'    => $data['businessReference'] ?? null,
                    'numberOfAttempts'     => $data['numberOfAttempts'] ?? 0,
                    'exceptionReason'      => $data['exceptionReason'] ?? null,
                    'exceptionCode'        => $data['exceptionCode'] ?? null,
                    'isConfirmedDelivery'  => $data['isConfirmedDelivery'] ?? null,
                    'deliveryPromiseDate'  => $data['deliveryPromiseDate'] ?? null,
                    '_source'              => 'fallback_sync',
                ];

                // Store as webhook event for audit trail
                BostaWebhookEvent::create([
                    'shipment_id'        => $shipment->id,
                    'bosta_id'           => $payload['_id'],
                    'tracking_number'    => $shipment->bosta_tracking_number,
                    'state'              => $state,
                    'type'               => $payload['type'],
                    'business_reference' => $payload['businessReference'],
                    'payload'            => $payload,
                    'processing_status'  => 'processed',
                    'event_at'           => now(),
                ]);

                // Update Bosta tracking fields
                $bostaFields = [
                    'bosta_state'              => $state,
                    'bosta_type'               => $payload['type'] ?? $shipment->bosta_type,
                    'bosta_cod'                => isset($payload['cod']) ? (float) $payload['cod'] : $shipment->bosta_cod,
                    'bosta_event_at'           => now(),
                    'bosta_attempts'           => (int) ($payload['numberOfAttempts'] ?? $shipment->bosta_attempts),
                    'bosta_confirmed_delivery' => $payload['isConfirmedDelivery'] ?? $shipment->bosta_confirmed_delivery,
                    'bosta_last_payload'       => $payload,
                    'bosta_last_synced_at'     => now(),
                ];

                if (!empty($payload['deliveryPromiseDate'])) {
                    try {
                        $bostaFields['bosta_delivery_promise_date'] = Carbon::parse($payload['deliveryPromiseDate'])->toDateString();
                    } catch (\Exception $e) { /* skip */ }
                }

                if (in_array($state, [47, 102, 103])) {
                    $bostaFields['bosta_exception_code']   = $payload['exceptionCode'];
                    $bostaFields['bosta_exception_reason']  = $payload['exceptionReason'];
                }

                $newStatus = BostaService::mapStateToStatus($state);

                $oldShipmentStatus = $shipment->status;
                $oldOrderStatus    = $shipment->order?->current_status;
                $statusChanged     = false;
                $orderStatusApplied = null;

                DB::transaction(function () use ($shipment, $bostaFields, $newStatus, &$statusChanged, &$orderStatusApplied) {
                    $shipment->update($bostaFields);

                    if ($newStatus && $shipment->status !== $newStatus) {
                        $statusUpdates = ['status' => $newStatus];
                        if ($newStatus === 'delivered') {
                            $statusUpdates['delivered_at'] = now();
                        }
                        $shipment->update($statusUpdates);
                        $statusChanged = true;

                        $orderStatus = match ($newStatus) {
                            'in_transit'       => 'shipped',
                            'out_for_delivery' => 'out_for_delivery',
                            'delivered'        => 'delivered',
                            'returned'         => 'returned',
                            'exception'        => null,
                            'failed'           => 'ready_for_shipping',
                            default            => null,
                        };

                        if ($orderStatus && $shipment->order) {
                            $shipment->order->update(['current_status' => $orderStatus]);
                            $orderStatusApplied = $orderStatus;
                        }
                    }
                });

                if ($statusChanged) {
                    try {
                        broadcast(new ShipmentStatusChangedEvent(
                            shipmentId:    $shipment->id,
                            orderId:       $shipment->order?->id,
                            orderNumber:   $shipment->order?->order_number,
                            waybillNumber: $shipment->bosta_tracking_number ?? $shipment->waybill_number ?? '',
                            oldStatus:     $oldShipmentStatus,
                            newStatus:     $newStatus,
                            bostaState:    $state,
                        ));

                        if ($orderStatusApplied && $shipment->order) {
                            broadcast(new OrderStatusChangedEvent(
                                orderId:      $shipment->order->id,
                                orderNumber:  $shipment->order->order_number ?? '',
                                oldStatus:    (string) ($oldOrderStatus ?? ''),
                                newStatus:    $orderStatusApplied,
                                customerName: $shipment->order->customer_name ?? '',
                            ));
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Bosta fallback sync: broadcast failed', ['error' => $e->getMessage()]);
                    }
                }

                $synced++;

                // Respect Bosta rate limits — wait 150ms between calls
                usleep(150_000);
            } catch (\Exception $e) {
                $failed++;
                Log::warning('Bosta fallback sync: failed for shipment', [
                    'shipment_id' => $shipment->id,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        Log::info('Bosta fallback sync completed', [
            'lookback_days' => $this->lookbackDays,
            'checked'       => $shipments->count(),
            'synced'        => $synced,
            'skipped'       => $skipped,
            'failed'        => $failed,
        ]);
    }
}
