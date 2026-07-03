<?php

namespace App\Modules\Shipping\Controllers;

use App\Events\OrderStatusChangedEvent;
use App\Events\ShipmentStatusChangedEvent;
use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\BostaWebhookEvent;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\BostaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * BostaWebhookController
 * Receives status update webhooks from Bosta and stores full payload.
 * Route: POST /api/webhooks/bosta/status (no auth middleware)
 *
 * See docs/bosta-analytics-integration-implementation-report-2026-04-27.md §4.4
 */
class BostaWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Bosta integration bypass switch
        if (true) {
            Log::info('Bosta webhook received but Bosta integration is disabled/inactive.', [
                'payload' => $request->all()
            ]);
            return response()->json(['message' => 'Bosta integration is disabled/inactive'], 200);
        }

        // Step 1: Verify authorization
        $webhookSecret = \App\Modules\Foundation\AccessControl\Models\Setting::get('bosta_webhook_secret');
        if (empty($webhookSecret)) {
            $webhookSecret = config('bosta.webhook_secret');
        }
        if ($webhookSecret) {
            $authHeader = $request->header('Authorization')
                ?? $request->header('X-Bosta-Signature')
                ?? $request->query('secret');
            if ($authHeader !== $webhookSecret) {
                Log::warning('Bosta webhook: invalid signature received');
                return response()->json(['message' => 'Unauthorized'], 401);
            }
        }

        $payload = $request->all();
        Log::info('Bosta webhook received', $payload);

        $trackingNumber    = (string) ($payload['trackingNumber'] ?? '');
        $state             = (int)    ($payload['state']          ?? 0);
        $bostaId           = $payload['_id'] ?? null;
        $businessReference = $payload['businessReference'] ?? null;

        // Cross-reference: if tracking_number/bosta_id don't exist in shipments, return 200 silently
        if ($trackingNumber || $bostaId) {
            $exists = Shipment::where(function ($q) use ($trackingNumber, $bostaId) {
                if ($trackingNumber) $q->orWhere('bosta_tracking_number', $trackingNumber);
                if ($bostaId)        $q->orWhere('bosta_id', $bostaId);
            })->exists();
            if (!$exists) {
                Log::info('Bosta webhook: no matching shipment found, ignoring', [
                    'tracking_number' => $trackingNumber,
                    'bosta_id'        => $bostaId,
                ]);
                return response()->json(['message' => 'Ignored'], 200);
            }
        }

        // Step 2: Find shipment by tracking, bosta_id, or businessReference
        $shipment = null;
        if ($trackingNumber || $bostaId || $businessReference) {
            $shipment = Shipment::with('order')
                ->where(function ($q) use ($trackingNumber, $bostaId, $businessReference) {
                    if ($trackingNumber)    $q->orWhere('bosta_tracking_number', $trackingNumber);
                    if ($bostaId)           $q->orWhere('bosta_id', $bostaId);
                    if ($businessReference) {
                        $q->orWhereHas('order', fn($oq) => $oq->where('order_number', $businessReference));
                    }
                })
                ->first();
        }

        // Step 3: Store raw webhook event (always, even if shipment not found)
        $eventStatus = 'processed';
        $eventError  = null;

        if (!$shipment && !$trackingNumber && !$bostaId) {
            $eventStatus = 'failed';
            $eventError  = 'Missing tracking info';
        } elseif (!$shipment) {
            $eventStatus = 'ignored';
            $eventError  = 'Shipment not found';
        }

        $eventAt = null;
        if (!empty($payload['timeStamp'])) {
            try {
                $eventAt = Carbon::createFromTimestampMs($payload['timeStamp']);
            } catch (\Exception $e) {
                $eventAt = now();
            }
        }

        $webhookEvent = BostaWebhookEvent::create([
            'shipment_id'        => $shipment?->id,
            'bosta_id'           => $bostaId,
            'tracking_number'    => $trackingNumber,
            'state'              => $state,
            'type'               => $payload['type'] ?? null,
            'business_reference' => $businessReference,
            'payload'            => $payload,
            'processing_status'  => $eventStatus,
            'processing_error'   => $eventError,
            'event_at'           => $eventAt,
        ]);

        if (!$shipment) {
            // Always return 200 — event is stored. Non-2xx triggers Bosta retries
            // and causes duplicate events with no benefit.
            return response()->json(['message' => $eventError, 'stored' => true], 200);
        }

        // Step 4: Update shipment Bosta fields
        $bostaFields = [
            'bosta_state'                 => $state,
            'bosta_type'                  => $payload['type'] ?? $shipment->bosta_type,
            'bosta_cod'                   => isset($payload['cod']) ? (float) $payload['cod'] : $shipment->bosta_cod,
            'bosta_event_at'              => $eventAt ?? now(),
            'bosta_attempts'              => (int) ($payload['numberOfAttempts'] ?? $payload['attempts'] ?? $shipment->bosta_attempts),
            'bosta_confirmed_delivery'    => $payload['isConfirmedDelivery'] ?? $shipment->bosta_confirmed_delivery,
            'bosta_last_payload'          => $payload,
            'bosta_last_synced_at'        => now(),
        ];

        // Delivery promise date
        if (!empty($payload['deliveryPromiseDate'])) {
            try {
                $bostaFields['bosta_delivery_promise_date'] = Carbon::parse($payload['deliveryPromiseDate'])->toDateString();
            } catch (\Exception $e) {
                // skip
            }
        }

        // Exception details
        if (in_array($state, [47, 102, 103])) {
            $bostaFields['bosta_exception_code']   = $payload['exceptionCode'] ?? $payload['exception_code'] ?? null;
            $bostaFields['bosta_exception_reason']  = $payload['exceptionReason'] ?? $payload['exception_reason'] ?? null;
        }

        // Step 5: Map status
        $newStatus = BostaService::mapStateToStatus($state);

        // Step 6: Handle NDR notes for customer service
        if (in_array($state, [47, 102, 103])) {
            $exceptionInfo = BostaService::extractExceptionInfo($payload);
            if ($exceptionInfo && $shipment->order) {
                $ndrNote = "⚠️ بوسطة NDR/Exception: {$exceptionInfo['reason']}";
                if ($exceptionInfo['attempts']) {
                    $ndrNote .= " (محاولة #{$exceptionInfo['attempts']})";
                }
                if ($exceptionInfo['code']) {
                    $ndrNote .= " [Code: {$exceptionInfo['code']}]";
                }
                try {
                    $shipment->order->notes()->create([
                        'body'       => $ndrNote,
                        'created_by' => null,
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Bosta webhook: failed to create NDR note', ['error' => $e->getMessage()]);
                }
            }
        }

        // Step 7: Apply status + field updates
        DB::beginTransaction();
        $statusActuallyChanged = false;
        $oldShipmentStatus     = $shipment->status;
        $oldOrderStatus        = $shipment->order?->current_status;
        $newOrderStatus        = null;
        try {
            // Always update Bosta tracking fields
            $shipment->update($bostaFields);

            if ($newStatus && $shipment->status !== $newStatus) {
                $statusUpdates = ['status' => $newStatus];
                if ($newStatus === 'delivered') {
                    $statusUpdates['delivered_at'] = now();
                }
                $shipment->update($statusUpdates);
                $statusActuallyChanged = true;

                // Sync order status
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
                    $newOrderStatus = $orderStatus;
                }
            }

            // Update webhook event status
            $webhookEvent->update(['processing_status' => 'processed', 'processing_error' => null]);

            DB::commit();

            // Broadcast real-time events after successful commit
            if ($statusActuallyChanged) {
                broadcast(new ShipmentStatusChangedEvent(
                    shipmentId:    $shipment->id,
                    orderId:       $shipment->order?->id,
                    orderNumber:   $shipment->order?->order_number,
                    waybillNumber: $shipment->bosta_tracking_number ?? $shipment->waybill_number ?? '',
                    oldStatus:     $oldShipmentStatus,
                    newStatus:     $newStatus,
                    bostaState:    $state,
                ));

                if ($newOrderStatus && $shipment->order) {
                    broadcast(new OrderStatusChangedEvent(
                        orderId:      $shipment->order->id,
                        orderNumber:  $shipment->order->order_number ?? '',
                        oldStatus:    (string) ($oldOrderStatus ?? ''),
                        newStatus:    $newOrderStatus,
                        customerName: $shipment->order->customer_name ?? '',
                    ));
                }
            }

            return response()->json(['message' => 'Status updated', 'new_status' => $newStatus ?? 'no_change']);
        } catch (\Exception $e) {
            DB::rollBack();
            $webhookEvent->update(['processing_status' => 'failed', 'processing_error' => $e->getMessage()]);
            Log::error('Bosta webhook: failed to update status', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
