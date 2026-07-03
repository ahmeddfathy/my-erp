<?php

namespace App\Modules\Shipping\Services;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\BostaService;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * TASK-10: ShippingService — centralised shipping business logic.
 * All shipment state transitions and calculations are handled here,
 * extracted from ShipmentController to enable reuse and testability.
 * PRD §15
 */
class ShippingService
{
    public const SHIPPABLE_ORDER_STATUSES = ['confirmed', 'ready_for_shipping', 'reserved_confirmed', 'return_approved', 'exchange_approved'];

    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    // ── Shipment Creation ─────────────────────────────────────────────────────

    /**
     * Create a shipment for a confirmed/ready_for_shipping/reserved_confirmed order.
     * PRD §15.3
     */
    public function createShipment(Order $order, array $data): Shipment
    {
        $correlationId = (string) Str::uuid();

        if (!in_array($order->current_status, self::SHIPPABLE_ORDER_STATUSES, true)) {
            throw new \InvalidArgumentException(
                "Order must be ready for shipping. Current: {$order->current_status}"
            );
        }

        if (Shipment::where('order_id', $order->id)->whereNotIn('status', ['delivered', 'returned', 'failed'])->exists()) {
            throw new \InvalidArgumentException('هذا الطلب لديه شحنة نشطة بالفعل قيد التنفيذ.');
        }

        return DB::transaction(function () use ($order, $data, $correlationId) {
            $waybill         = null;
            $bostaId         = null;
            $bostaTracking   = null;
            $externalWaybill = trim((string) ($data['external_waybill'] ?? '')) ?: null;
            $providerTracking = trim((string) ($data['provider_tracking_number'] ?? '')) ?: null;
            $providerName = trim((string) ($data['provider_name'] ?? '')) ?: null;
            $bostaPayload    = null;

            if (($data['type'] ?? 'manual') === 'integrated') {
                // Bosta integration bypass switch
                if (true) {
                    throw new \InvalidArgumentException('الربط المباشر مع بوسطة غير مفعل حالياً. يرجى استخدام الطريقة اليدوية (ملفات Excel).');
                }

                $waybill = $this->generateWaybill();
                while (Shipment::where('waybill_number', $waybill)->exists()) {
                    $waybill = $this->generateWaybill();
                }

                $bosta = new BostaService();
                $codAmount = $order->remaining_amount ?? 0;

                Log::info('shipping.bosta.create.request', [
                    'correlation_id' => $correlationId,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'shipping_company_id' => $data['shipping_company_id'] ?? null,
                ]);

                $bostaResult = $bosta->createShipment(
                    $order->load('items.variant.product'),
                    $codAmount,
                    $data['bosta_package_type'] ?? null
                );

                $bostaId = $bostaResult['bosta_id'] ?? null;
                $bostaTracking = trim((string) ($bostaResult['tracking_number'] ?? ''));
                $externalWaybill = trim((string) ($bostaResult['waybill_number'] ?? ''));
                $providerTracking = $bostaTracking ?: $providerTracking;
                $providerName = 'bosta';
                $bostaPayload = $bostaResult['response_payload'] ?? null;

                if ($bostaTracking === '' || $externalWaybill === '' || mb_strtoupper($externalWaybill) === 'BT') {
                    throw new \RuntimeException('لم تُرجع بوسطة رقم بوليصة صالح. تم إيقاف إنشاء الشحنة.');
                }

                Log::info('shipping.bosta.create.response', [
                    'correlation_id' => $correlationId,
                    'order_id' => $order->id,
                    'bosta_id' => $bostaId,
                    'tracking' => $bostaTracking,
                    'external_waybill' => $externalWaybill,
                ]);

                // Idempotency/duplicate guard for API retries.
                $existing = Shipment::query()
                    ->where(function ($q) use ($bostaId, $bostaTracking, $externalWaybill, $data) {
                        if (!empty($bostaId)) {
                            $q->orWhere('bosta_id', $bostaId);
                        }
                        if (!empty($bostaTracking)) {
                            $q->orWhere('bosta_tracking_number', $bostaTracking);
                        }
                        if (!empty($externalWaybill)) {
                            $q->orWhere(function ($sq) use ($externalWaybill, $data) {
                                $sq->where('external_waybill', $externalWaybill);
                                if (!empty($data['shipping_company_id'])) {
                                    $sq->where('shipping_company_id', $data['shipping_company_id']);
                                }
                            });
                        }
                    })
                    ->first();

                if ($existing) {
                    if (!$existing->order_id || $existing->order_id === $order->id) {
                        $existing->update([
                            'order_id' => $order->id,
                            'shipping_company_id' => $data['shipping_company_id'] ?? $existing->shipping_company_id,
                            'link_source' => Shipment::LINK_SOURCE_ORDER,
                            'type' => 'integrated',
                            'bosta_last_payload' => $bostaPayload ?? $existing->bosta_last_payload,
                            'bosta_last_synced_at' => now(),
                            'updated_by' => auth()->id(),
                        ]);

                        $order->update([
                            'shipment_id'         => $existing->id,
                            'shipping_company_id' => $data['shipping_company_id'] ?? null,
                            'current_status'      => 'shipment_created',
                            'updated_by'          => auth()->id(),
                        ]);

                        return $existing->fresh()->load('order', 'company');
                    }

                    throw new \RuntimeException('رقم بوليصة الشحن مرتبط بشحنة أخرى بالفعل.');
                }
            } else {
                $waybill = trim((string) ($data['waybill_number'] ?? $data['external_waybill'] ?? '')) ?: null;
                if ($waybill) {
                    $duplicate = Shipment::where('waybill_number', $waybill)
                        ->orWhere('external_waybill', $waybill)
                        ->exists();
                    if ($duplicate) {
                        throw new \InvalidArgumentException('رقم بوليصة الشحن مرتبط بشحنة أخرى بالفعل.');
                    }
                    $externalWaybill = $waybill;
                }
            }

            $shippingCompanyName = null;
            if (!empty($data['shipping_company_id'])) {
                $shippingCompanyName = \App\Modules\Shipping\Models\ShippingCompany::whereKey($data['shipping_company_id'])->value('name');
            }

            $isManualBosta = ($data['type'] ?? 'manual') === 'manual'
                && ($providerTracking || $waybill)
                && (
                    str_contains(mb_strtolower($providerName ?? ''), 'bosta')
                    || str_contains(mb_strtolower((string) $shippingCompanyName), 'bosta')
                    || str_contains((string) ($externalWaybill ?? ''), 'BT')
                    || str_contains((string) ($waybill ?? ''), 'BT')
                );

            if ($isManualBosta && !$bostaTracking) {
                $bostaTracking = $providerTracking ?: $waybill;
            }

            if ($isManualBosta && !$providerTracking) {
                $providerTracking = $waybill;
            }

            $bostaType = null;
            if ($order->current_status === 'return_approved') {
                $bostaType = BostaService::TYPE_CUSTOMER_RETURN_PICKUP;
            } elseif ($order->current_status === 'exchange_approved') {
                $bostaType = BostaService::TYPE_EXCHANGE;
            } else {
                $bostaType = BostaService::TYPE_SEND;
            }

            $shipment = Shipment::create([
                'waybill_number'        => $waybill,
                'link_source'           => Shipment::LINK_SOURCE_ORDER,
                'bosta_id'              => $bostaId,
                'bosta_tracking_number' => $bostaTracking,
                'bosta_type'            => $bostaType,
                'external_waybill'      => $externalWaybill,
                'provider_name'         => $providerName,
                'provider_tracking_number' => $providerTracking,
                'bosta_last_payload'    => $bostaPayload,
                'bosta_last_synced_at'  => $bostaPayload ? now() : null,
                'order_id'              => $order->id,
                'shipping_company_id'   => $data['shipping_company_id'] ?? null,
                'type'                  => $data['type'] ?? 'manual',
                'status'                => 'created',
                'governorate'           => $order->governorate,
                'notes'                 => $data['notes'] ?? null,
                'shipped_at'            => now(),
                'created_by'            => auth()->id(),
            ]);

            $order->update([
                'shipment_id'         => $shipment->id,
                'shipping_company_id' => $data['shipping_company_id'] ?? null,
                'current_status'      => 'shipment_created',
                'updated_by'          => auth()->id(),
            ]);

            return $shipment->load('order', 'company');
        });
    }

    /**
     * Import or refresh a Bosta-only shipment (no local order) using GET /deliveries/{tracking}.
     * Upserts by bosta_tracking_number.
     *
     * @param  array<string, mixed>|null  $listSearchRow  Optional row from list/search — used if GET detail fails but the row already contains state + ids (same document as dashboard).
     */
    public function importExternalFromBostaTracking(string $trackingNumber, ?array $listSearchRow = null): Shipment
    {
        $trackingNumber = trim($trackingNumber);
        if ($trackingNumber === '') {
            throw new \InvalidArgumentException('Tracking number is required.');
        }

        $bosta = new BostaService();
        $data  = $bosta->getShipmentStatus($trackingNumber);
        if (! $data && $listSearchRow !== null) {
            $data = BostaService::deliveryPayloadFromListRowIfComplete($listSearchRow);
        }
        if (!$data) {
            throw new \RuntimeException("Bosta: لم يتم العثور على الشحنة برقم التتبع: {$trackingNumber}");
        }

        $data = BostaService::normalizeDeliveryApiPayload($data);

        $state = (int) ($data['state'] ?? data_get($data, 'CurrentStatus.state') ?? 0);
        $trk   = (string) ($data['trackingNumber'] ?? $trackingNumber);
        $id    = isset($data['_id']) ? (string) $data['_id'] : null;

        $cod = null;
        if (isset($data['cod'])) {
            $cod = (float) $data['cod'];
        }

        $mapped = BostaService::mapStateToStatus($state);
        $status = $mapped ?? 'created';

        $gov = data_get($data, 'dropOffAddress.city.name')
            ?? data_get($data, 'dropOffAddress.city.nameAr')
            ?? (is_string($c = data_get($data, 'dropOffAddress.city')) ? $c : null)
            ?? data_get($data, 'receiver.city')
            ?? data_get($data, 'specs.dropOffAddress.city')
            ?? data_get($data, 'pickupAddress.city');
        if (is_array($gov)) {
            $gov = $gov['name'] ?? $gov['nameAr'] ?? null;
        }
        $gov = is_string($gov) ? $gov : null;

        return DB::transaction(function () use ($data, $state, $trk, $id, $cod, $status, $gov) {
            $existing = Shipment::where('bosta_tracking_number', $trk)->first();

            // Row already tied to an ERP order — refresh Bosta fields only (never clear order_id).
            if ($existing && $existing->order_id) {
                $newStatus = BostaService::mapStateToStatus($state);
                $updates   = [
                    'bosta_id'             => $id,
                    'bosta_tracking_number'=> $trk,
                    'bosta_state'          => $state,
                    'bosta_type'           => $data['type'] ?? null,
                    'bosta_cod'            => $cod,
                    'bosta_last_payload'   => $data,
                    'bosta_last_synced_at' => now(),
                    'updated_by'           => auth()->id(),
                ];

                if ($newStatus && $newStatus !== $existing->status) {
                    $updates['status'] = $newStatus;
                    if ($newStatus === 'delivered') {
                        $updates['delivered_at'] = $existing->delivered_at ?? now();
                    }
                }

                $existing->update($updates);

                if ($newStatus) {
                    $orderStatus = match ($newStatus) {
                        'in_transit'       => 'shipped',
                        'out_for_delivery' => 'out_for_delivery',
                        'delivered'        => 'delivered',
                        'returned'         => 'returned',
                        'exception'        => null,
                        'failed'           => 'ready_for_shipping',
                        default            => null,
                    };
                    if ($orderStatus && $existing->order) {
                        $existing->order->update([
                            'current_status' => $orderStatus,
                            'updated_by'     => auth()->id(),
                        ]);
                    }
                }

                return $existing->fresh()->load('order', 'company');
            }

            $waybill = $trk;
            $wbQuery = Shipment::where('waybill_number', $waybill);
            if ($existing) {
                $wbQuery->where('id', '!=', $existing->id);
            }
            if ($wbQuery->exists()) {
                $waybill = 'BT-' . $trk;
            }

            $payload = [
                'link_source'           => Shipment::LINK_SOURCE_BOSTA_EXTERNAL,
                'order_id'              => null,
                'type'                  => 'integrated',
                'shipping_company_id'   => null,
                'bosta_id'              => $id,
                'bosta_tracking_number' => $trk,
                'bosta_state'           => $state,
                'bosta_type'            => $data['type'] ?? null,
                'bosta_cod'             => $cod,
                'bosta_last_payload'    => $data,
                'bosta_last_synced_at'  => now(),
                'governorate'           => is_string($gov) ? $gov : null,
                'status'                => $status,
                'updated_by'            => auth()->id(),
            ];

            if ($status === 'delivered') {
                $payload['delivered_at'] = $existing?->delivered_at ?? now();
            }

            if ($existing) {
                unset($payload['created_by']);
                $existing->update($payload);

                return $existing->fresh()->load('order', 'company');
            }

            $payload['waybill_number'] = $waybill;
            $payload['shipped_at']     = now();
            $payload['created_by']     = auth()->id();

            return Shipment::create($payload)->load('order', 'company');
        });
    }

    // ── Status Update ─────────────────────────────────────────────────────────

    /**
     * Update shipment status and sync the linked order status.
     * PRD §15.6
     */
    public function updateStatus(Shipment $shipment, string $status, ?string $notes = null): Shipment
    {
        $allowed = ['created', 'in_transit', 'out_for_delivery', 'delivered', 'returned', 'failed', 'exception'];
        if (!in_array($status, $allowed)) {
            throw new \InvalidArgumentException("Invalid shipment status: {$status}");
        }

        // Block status changes based on order financial/operational state.
        if ($shipment->order_id && $shipment->order) {
            $shipment->order->loadMissing('collection');

            $isReturnPickup = BostaService::isBostaReturnPickupType($shipment->bosta_type);
            if (!$isReturnPickup) {
                $isForwardFlow = $shipment->id === $shipment->order->shipment_id;
                if (!$isForwardFlow) {
                    $isReturnPickup = \App\Modules\ReturnsExchanges\Models\OrderReturn::where('order_id', $shipment->order_id)->exists();
                }
            }

            $isExchangeShipment = BostaService::isBostaExchangeType($shipment->bosta_type)
                || $shipment->order->source === 'exchange'
                || str_starts_with((string) $shipment->order->order_number, 'EXC-')
                || str_starts_with((string) $shipment->order->order_number, 'EX-')
                || $shipment->order->exchangeSource()->exists();

            // ── 0. Warehouse preparation task guard: block status changes if prep tasks are not completed ──
            if (!$isReturnPickup && in_array($status, ['in_transit', 'out_for_delivery', 'delivered', 'returned', 'failed'], true)) {
                $hasCompletedPrepTask = \App\Modules\InventoryWarehouse\Models\WarehouseTask::where('order_id', $shipment->order_id)
                    ->whereNull('return_id')
                    ->whereNull('exchange_id')
                    ->where('status', 'completed')
                    ->exists();

                if (!$hasCompletedPrepTask) {
                    throw new \Exception('لا يمكن تغيير حالة الشحنة يدويًا لأن مهمة تجهيز الطلب في المخزن لم تنتهِ بعد. يرجى إتمام مهمة التجهيز من المخزن أولاً.');
                }
            }

            // ── 1. Financial collection blocks shipments ──
            if ($shipment->status !== $status) {
                // If there's a collection explicitly linked to THIS shipment, block immediately!
                $linkedCollection = \App\Modules\Accounting\Models\Collection::where('shipment_id', $shipment->id)->first();
                if ($linkedCollection) {
                    $financialStatusLabel = match ($linkedCollection->financial_status) {
                        'collected'                    => 'تم تحصيل المبلغ',
                        'returned'                     => 'تم تسوية المرتجع مالياً',
                        'exchanged'                    => 'تم تسوية الاستبدال مالياً',
                        default                        => 'تمت التسوية المالية',
                    };
                    throw new \Exception("لا يمكن تغيير حالة الشحنة لأنها تمت تسويتها مالياً في المحاسبة ({$financialStatusLabel}).");
                }

                // Fallback for older collections that might not have shipment_id yet
                if (!($isReturnPickup || $isExchangeShipment) && $shipment->order->collection !== null) {
                    throw new \Exception("لا يمكن تغيير حالة الشحنة لأن الأوردر الخاص بها تمت تسويته مالياً مسبقاً.");
                }

                // Fallback for older returns that might not have shipment_id yet
                if ($isReturnPickup) {
                    $hasReturnCollection = \App\Modules\Accounting\Models\Collection::where('order_id', $shipment->order_id)
                        ->where('financial_status', 'returned')
                        ->exists();
                    if ($hasReturnCollection) {
                        throw new \Exception("لا يمكن تغيير حالة الشحنة لأن المرتجع المرتبط بها تمت تسويته مالياً مسبقاً.");
                    }
                }
            }

            // ── 2. Terminal order status — exempts return pickup & exchange ──
            if (!($isReturnPickup || $isExchangeShipment)) {
                $terminalOrderStatuses = [
                    'return_completed',
                    'exchange_completed',
                    'refunded',
                    'exchanged',
                ];

                if (in_array($shipment->order->current_status, $terminalOrderStatuses, true)) {
                    throw new \Exception('لا يمكن تغيير حالة الشحنة لأن الطلب في حالة نهائية (' . $shipment->order->current_status . ').');
                }
            }
        }

        return DB::transaction(function () use ($shipment, $status, $notes) {
            $updates = [
                'status'     => $status,
                'updated_by' => auth()->id(),
            ];

            if ($notes) $updates['notes'] = $notes;
            if ($status === 'in_transit' && !$shipment->shipped_at) $updates['shipped_at'] = now();
            if ($status === 'delivered') $updates['delivered_at'] = now();

            $shipment->update($updates);

            // Sync return or exchange status if this shipment is associated with one
            $orderReturn = \App\Modules\ReturnsExchanges\Models\OrderReturn::where('return_waybill', $shipment->waybill_number)
                ->orWhere('return_waybill', $shipment->external_waybill)
                ->first();

            $orderExchange = \App\Modules\ReturnsExchanges\Models\OrderExchange::where('return_waybill', $shipment->waybill_number)
                ->orWhere('return_waybill', $shipment->external_waybill)
                ->first();

            if ($orderReturn) {
                if ($status === 'delivered') {
                    $orderReturn->update(['status' => \App\Modules\ReturnsExchanges\Models\OrderReturn::STATUS_WAREHOUSE_RECEIVED]);
                } elseif ($status === 'failed') {
                    $orderReturn->update(['status' => \App\Modules\ReturnsExchanges\Models\OrderReturn::STATUS_PICKUP_FAILED]);
                    $this->handleFailureFee($shipment, $orderReturn, 'return');
                }
            } elseif ($orderExchange) {
                if ($status === 'delivered') {
                    $orderExchange->update([
                        'status' => \App\Modules\ReturnsExchanges\Models\OrderExchange::STATUS_WAREHOUSE_RECEIVED,
                        'warehouse_received_at' => now(),
                    ]);
                } elseif ($status === 'failed') {
                    $orderExchange->update(['status' => \App\Modules\ReturnsExchanges\Models\OrderExchange::STATUS_REPLACEMENT_FAILED]);
                    $this->handleFailureFee($shipment, $orderExchange, 'exchange');
                }
            } else {
                // Sync order status
                $orderStatus = null;
                $isReturnPickup = BostaService::isBostaReturnPickupType($shipment->bosta_type);
                $isForwardFlow = $shipment->order && $shipment->id === $shipment->order->shipment_id;
                $isReturnFlow = !$isForwardFlow && $shipment->order && in_array($shipment->order->current_status, ['return_requested', 'return_completed', 'returned', 'refunded'], true);
                $isExchangeOrder = $shipment->order && (
                    $shipment->order->source === 'exchange'
                    || str_starts_with((string) $shipment->order->order_number, 'EXC-')
                    || str_starts_with((string) $shipment->order->order_number, 'EX-')
                );

                if ($isReturnPickup) {
                    $orderStatus = null;
                } elseif ($status === 'delivered') {
                    if ($isReturnFlow) {
                        $orderStatus = 'return_completed';
                    } elseif ($isExchangeOrder) {
                        $orderStatus = 'exchanged';
                    } else {
                        $orderStatus = 'delivered';
                    }
                } elseif ($status === 'returned') {
                    $orderStatus = 'returned';
                } elseif ($status === 'failed') {
                    $orderStatus = 'failed_shipping';
                } elseif ($status === 'created') {
                    $orderStatus = $isReturnFlow ? 'return_requested' : 'shipment_created';
                } elseif ($status === 'in_transit') {
                    $orderStatus = $isReturnFlow ? 'return_requested' : 'shipped';
                } elseif ($status === 'out_for_delivery') {
                    $orderStatus = $isReturnFlow ? 'return_requested' : 'out_for_delivery';
                } elseif ($status === 'exception' && $isReturnFlow) {
                    $orderStatus = 'return_requested';
                }

                if (
                    $orderStatus
                    && $shipment->order_id
                    && $shipment->order
                    && ! BostaService::wouldRegressOrderStatus($shipment->order->current_status, $orderStatus)
                ) {
                    $shipment->order->update([
                        'current_status' => $orderStatus,
                        'updated_by'     => auth()->id(),
                    ]);
                }
            }

            return $shipment->fresh()->load('order', 'company');
        });
    }

    // ── Cancellation ──────────────────────────────────────────────────────────

    /**
     * Cancel a single shipment (reverts order to ready_for_shipping).
     */
    public function bulkUpdateStatus(array $shipmentIds, string $status, ?string $notes = null): array
    {
        $results = ['updated' => [], 'errors' => []];
        $shipments = Shipment::with('order')->whereIn('id', $shipmentIds)->get();

        foreach ($shipments as $shipment) {
            try {
                $updated = $this->updateStatus($shipment, $status, $notes);
                $results['updated'][] = [
                    'id' => $updated->id,
                    'waybill_number' => $updated->waybill_number,
                ];
            } catch (\Throwable $e) {
                $results['errors'][] = [
                    'id' => $shipment->id,
                    'waybill_number' => $shipment->waybill_number,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    public function cancel(Shipment $shipment, string $reason = 'Cancelled by operator'): void
    {
        if ($shipment->status !== 'created') {
            throw new \InvalidArgumentException(
                "Cannot cancel a shipment in '{$shipment->status}' status. Only 'created' shipments can be cancelled."
            );
        }

        DB::transaction(function () use ($shipment, $reason) {
            if ($shipment->type === 'integrated' && $shipment->bosta_id) {
                (new BostaService())->cancelShipment($shipment->bosta_id);
            }

            if ($shipment->order_id && $shipment->order) {
                $shipment->order->update([
                    'current_status' => 'ready_for_shipping',
                    'shipment_id'    => null,
                    'updated_by'     => auth()->id(),
                ]);
            }

            $shipment->delete();
        });
    }

    /**
     * Bulk cancel shipments.
     * Returns ['cancelled' => [...], 'failed' => [...]]
     */
    public function bulkCancel(array $shipmentIds, string $reason = 'Bulk cancelled'): array
    {
        $shipments = Shipment::with('order')->whereIn('id', $shipmentIds)->get();
        $results   = ['cancelled' => [], 'failed' => []];

        DB::transaction(function () use ($shipments, $reason, &$results) {
            foreach ($shipments as $s) {
                if ($s->status !== 'created') {
                    $results['failed'][] = [
                        'id'      => $s->id,
                        'waybill' => $s->waybill_number,
                        'reason'  => "Status is {$s->status}",
                    ];
                    continue;
                }

                try {
                    $this->cancel($s, $reason);
                    $results['cancelled'][] = ['id' => $s->id, 'waybill' => $s->waybill_number];
                } catch (\Exception $e) {
                    $results['failed'][] = ['id' => $s->id, 'waybill' => $s->waybill_number, 'reason' => $e->getMessage()];
                }
            }
        });

        return $results;
    }

    // ── AWB Batch Update (TASK-18) ────────────────────────────────────────────

    /**
     * TASK-18: Bulk update AWB numbers from uploaded data.
     * Matches by order_number, sets waybill_number on linked shipment.
     *
     * @param  array $rows  [['order_number' => ..., 'awb' => ...], ...]
     * @return array        ['updated' => int, 'not_found' => [...], 'errors' => [...]]
     */
    public function batchUpdateAwb(array $rows): array
    {
        $result = ['updated' => 0, 'not_found' => [], 'errors' => []];

        foreach ($rows as $row) {
            $orderNumber = trim((string) (
                $row['order_number']
                ?? $row['order number']
                ?? $row['reference']
                ?? $row['reference/order number']
                ?? $row['رقم الطلب (order_number)']
                ?? $row['رقم الطلب']
                ?? ''
            ));
            $awb = trim((string) (
                $row['awb']
                ?? $row['waybill']
                ?? $row['waybill_number']
                ?? $row['tracking_number']
                ?? $row['tracking number']
                ?? $row['رقم البوليصة (awb)']
                ?? $row['رقم البوليصة']
                ?? $row['رقم التتبع']
                ?? ''
            ));

            if (!$orderNumber || !$awb) {
                $result['errors'][] = "صف ناقص: order_number أو awb فارغ";
                continue;
            }
            if (mb_strtoupper($awb) === 'BT') {
                $result['errors'][] = "AWB غير صالح للطلب {$orderNumber}";
                continue;
            }

            $order = Order::where('order_number', $orderNumber)->first();

            if (!$order) {
                $result['not_found'][] = $orderNumber;
                continue;
            }

            try {
                DB::transaction(function () use ($order, $awb, $row, &$result) {
                    $duplicateQuery = Shipment::query()
                        ->where(function ($q) use ($awb) {
                            $q->where('waybill_number', $awb)
                              ->orWhere('external_waybill', $awb)
                              ->orWhere('bosta_tracking_number', $awb)
                              ->orWhere('provider_tracking_number', $awb);
                        });

                    if ($order->shipment_id) {
                        $duplicateQuery->where('id', '!=', $order->shipment_id);
                    }

                    if ($duplicateQuery->exists()) {
                        throw new \Exception("AWB {$awb} is already linked to another shipment");
                    }

                    if ($order->shipment_id) {
                        $shipment = Shipment::find($order->shipment_id);
                        if ($shipment && $shipment->isBostaManaged()) {
                            throw new \Exception("Cannot override waybill number for Bosta-managed shipments");
                        }

                        Shipment::where('id', $order->shipment_id)->update([
                            'waybill_number'   => $awb,
                            'external_waybill' => $awb,
                            'updated_by'       => auth()->id(),
                        ]);
                    } else {
                        // Create a basic manual shipment with just the AWB
                        $shipment = Shipment::create([
                            'waybill_number'  => $awb,
                            'external_waybill'=> $awb,
                            'link_source'     => Shipment::LINK_SOURCE_ORDER,
                            'order_id'        => $order->id,
                            'type'            => 'manual',
                            'status'          => 'created',
                            'governorate'     => $order->governorate,
                            'shipped_at'      => now(),
                            'created_by'      => auth()->id(),
                        ]);
                        $order->update([
                            'shipment_id'    => $shipment->id,
                            'current_status' => 'shipment_created',
                            'updated_by'     => auth()->id(),
                        ]);
                    }
                    $result['updated']++;
                });
            } catch (\Exception $e) {
                $result['errors'][] = "فشل تحديث {$orderNumber}: " . $e->getMessage();
                Log::error('AWB batch update error', ['order' => $orderNumber, 'error' => $e->getMessage()]);
            }
        }

        return $result;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function generateWaybill(): string
    {
        $prefix = 'WB';
        $date   = now()->format('ymd');
        $seq    = DB::table('shipments')
            ->whereDate('created_at', today())
            ->lockForUpdate()
            ->count() + 1;
        return $prefix . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function handleFailureFee(Shipment $shipment, $record, string $type): void
    {
        // Guard against duplicate failure fee collection
        $exists = \App\Modules\Accounting\Models\Collection::where('shipment_id', $shipment->id)
            ->where('collection_type', 'failure_fee')
            ->exists();
        if ($exists) {
            return;
        }

        $bearer = $record->shipping_fee_bearer ?? 'customer';
        $amount = (float) ($record->shipping_fee ?? 0);

        // It is always an Expense for the store because the shipping company bills us for the failed attempt.
        $expenseCategory = \App\Modules\Accounting\Models\ExpenseCategory::firstOrCreate(
            ['name' => 'مصاريف الشحن'],
            ['color' => '#dc2626', 'icon' => 'truck', 'created_by' => auth()->id()]
        );

        $expense = \App\Modules\Accounting\Models\Expense::create([
            'category_id'     => $expenseCategory->id,
            'category'        => 'مصاريف الشحن',
            'sub_category'    => $type === 'return' ? 'return_pickup_failed' : 'exchange_replacement_failed',
            'amount'          => $amount ?: (float) ($shipment->order?->shipping_cost ?? 40),
            'description'     => 'تكلفة فشل ' . ($type === 'return' ? 'استرجاع' : 'استبدال') . ' للطلب ' . ($shipment->order?->order_number ?? '') . ' (متحملها: ' . ($bearer === 'store' ? 'المتجر' : 'العميل') . ')',
            'expense_date'    => now(),
            'expense_scope'   => 'business',
            'reference_type'  => $type === 'return' ? 'return_pickup_failed' : 'exchange_replacement_failed',
            'reference_id'    => $record->id,
            'store_id'        => $shipment->order?->store_id,
            'created_by'      => auth()->id(),
        ]);

        // Record ledger outbound
        $ledger = app(\App\Modules\Accounting\Services\CashAccountLedgerService::class);
        $ledger->reapplyExpense($expense);

        \App\Modules\Accounting\Models\Collection::create([
            'order_id'         => $shipment->order_id,
            'shipment_id'      => $shipment->id,
            'collection_type'  => 'failure_fee',
            'reference_type'   => $type === 'return' ? 'order_return' : 'order_exchange',
            'reference_id'     => $record->id,
            'financial_status' => 'returned',
            'collected_amount' => 0,
            'shipping_cost'    => $expense->amount,
            'notes'            => 'تسجيل فشل شحن ' . ($type === 'return' ? 'مرتجع' : 'استبدال') . ' (التحمل: ' . ($bearer === 'store' ? 'المتجر' : 'العميل') . ')',
            'created_by'       => auth()->id(),
        ]);
    }
}
