<?php

namespace App\Modules\Shipping\Services\Imports;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingImport;
use App\Modules\Shipping\Models\ShippingImportLog;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShippingImportApplier
{
    private ShippingImportService $service;

    public function __construct(ShippingImportService $service)
    {
        $this->service = $service;
    }

    public function applyRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $force,
        string $providerKey,
        User $user,
    ): string {
        // Log the failed/skipped rows verbatim — no DB mutations needed.
        if ($rowAnalysis['outcome'] === 'failed' || $rowAnalysis['outcome'] === 'skipped') {
            ShippingImportLog::create([
                'import_id'       => $import->id,
                'row_number'      => $rowAnalysis['row_number'],
                'tracking_number' => $rowAnalysis['tracking_number'] ?: '',
                'shipment_id'     => $rowAnalysis['shipment_id'],
                'order_id'        => $rowAnalysis['order_id'],
                'old_data'        => $rowAnalysis['old'],
                'new_data'        => $rowAnalysis['new'],
                'result'          => $rowAnalysis['outcome'],
                'failure_reason'  => $rowAnalysis['failure_reason'],
                'warnings'        => $rowAnalysis['warnings'] ?: null,
                'confidence'      => $rowAnalysis['confidence'],
            ]);
            return $rowAnalysis['outcome'];
        }

        // Warning rows need force=true to proceed.
        $isWarning = $rowAnalysis['outcome'] === 'warning';
        if ($isWarning && ! $force) {
            ShippingImportLog::create([
                'import_id'       => $import->id,
                'row_number'      => $rowAnalysis['row_number'],
                'tracking_number' => $rowAnalysis['tracking_number'],
                'shipment_id'     => $rowAnalysis['shipment_id'],
                'order_id'        => $rowAnalysis['order_id'],
                'old_data'        => $rowAnalysis['old'],
                'new_data'        => $rowAnalysis['new'],
                'result'          => 'skipped',
                'failure_reason'  => 'تم التخطي بسبب تحذيرات (force=false): ' . implode(' | ', $rowAnalysis['warnings']),
                'warnings'        => $rowAnalysis['warnings'],
                'confidence'      => $rowAnalysis['confidence'],
            ]);
            return 'skipped';
        }

        $shipmentChanges = $rowAnalysis['new']['shipment'] ?? [];
        $orderChange = $rowAnalysis['new']['order']['current_status'] ?? null;

        if (($rowAnalysis['import_type'] ?? null) === 'financial_settlement') {
            return $this->applyFinancialSettlementRow($import, $rowAnalysis, $isWarning, $user);
        }
        if (($rowAnalysis['import_type'] ?? null) === 'awb_batch') {
            return $this->applyAwbBatchRow($import, $rowAnalysis, $isWarning, $user);
        }

        try {
            DB::transaction(function () use ($rowAnalysis, $shipmentChanges, $orderChange, $force, $user) {
                $shipment = Shipment::find($rowAnalysis['shipment_id']);
                if (! $shipment) {
                    throw new \RuntimeException('Shipment vanished between preview and apply');
                }
                if (! empty($shipmentChanges)) {
                    $shipment->fill($shipmentChanges);
                    $shipment->updated_by = $user->id;
                    $shipment->save();
                }

                if ($orderChange !== null) {
                    $order = Order::withoutGlobalScopes()->find($rowAnalysis['order_id']);
                    if ($order) {
                        $eventAt = isset($shipmentChanges['provider_event_at'])
                            ? Carbon::parse($shipmentChanges['provider_event_at'])
                            : null;
                        $this->service->getOrderStatusUpdater()->apply(
                            order: $order,
                            newStatus: $orderChange,
                            eventAt: $eventAt,
                            force: $force,
                            suppressEasyOrdersLoop: false, // sheet import is OUTSIDE the inbound webhook — DO propagate to EasyOrders
                            userId: $user->id,
                        );
                    }
                }
            });
        } catch (\Throwable $e) {
            ShippingImportLog::create([
                'import_id'       => $import->id,
                'row_number'      => $rowAnalysis['row_number'],
                'tracking_number' => $rowAnalysis['tracking_number'],
                'shipment_id'     => $rowAnalysis['shipment_id'],
                'order_id'        => $rowAnalysis['order_id'],
                'old_data'        => $rowAnalysis['old'],
                'new_data'        => $rowAnalysis['new'],
                'result'          => 'failed',
                'failure_reason'  => $e->getMessage(),
                'warnings'        => $rowAnalysis['warnings'] ?: null,
                'confidence'      => $rowAnalysis['confidence'],
            ]);
            return 'failed';
        }

        ShippingImportLog::create([
            'import_id'       => $import->id,
            'row_number'      => $rowAnalysis['row_number'],
            'tracking_number' => $rowAnalysis['tracking_number'],
            'shipment_id'     => $rowAnalysis['shipment_id'],
            'order_id'        => $rowAnalysis['order_id'],
            'old_data'        => $rowAnalysis['old'],
            'new_data'        => $rowAnalysis['new'],
            'result'          => $isWarning ? 'warning' : 'success',
            'failure_reason'  => null,
            'warnings'        => $rowAnalysis['warnings'] ?: null,
            'confidence'      => $rowAnalysis['confidence'],
        ]);

        return $isWarning ? 'warning' : 'success';
    }

    public function applyAwbBatchRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $isWarning,
        User $user,
    ): string {
        try {
            DB::transaction(function () use ($rowAnalysis, $user) {
                $order = Order::withoutGlobalScopes()->find($rowAnalysis['order_id']);
                if (! $order) {
                    throw new \RuntimeException('Order vanished between preview and apply');
                }

                $shipmentData = $rowAnalysis['new']['shipment'] ?? [];
                $shipment = $rowAnalysis['shipment_id'] ? Shipment::find($rowAnalysis['shipment_id']) : null;
                $delegateId = $shipmentData['delegate_id'] ?? null;
                $companyId = $shipmentData['shipping_company_id'] ?? null;

                if ($shipment) {
                    $shipment->fill([
                        'waybill_number' => $shipmentData['waybill_number'],
                        'external_waybill' => $shipmentData['external_waybill'],
                        'shipping_company_id' => $companyId,
                        'delegate_id' => $delegateId,
                        'updated_by' => $user->id,
                    ]);
                    $shipment->shipping_cost = $this->resolveShippingCost($shipment->governorate, $companyId, $delegateId);
                    $shipment->save();
                } else {
                    $shipment = Shipment::create([
                        'waybill_number' => $shipmentData['waybill_number'],
                        'external_waybill' => $shipmentData['external_waybill'],
                        'link_source' => Shipment::LINK_SOURCE_ORDER,
                        'order_id' => $order->id,
                        'type' => 'manual',
                        'status' => 'created',
                        'governorate' => $order->governorate,
                        'delegate_id' => $delegateId,
                        'shipping_company_id' => $companyId,
                        'shipping_cost' => $this->resolveShippingCost($order->governorate, $companyId, $delegateId),
                        'shipped_at' => now(),
                        'created_by' => $user->id,
                    ]);
                }

                $order->update([
                    'shipment_id' => $shipment->id,
                    'shipping_company_id' => $companyId,
                    'delegate_id' => $delegateId,
                    'current_status' => 'shipment_created',
                    'updated_by' => $user->id,
                ]);

                app(\App\Modules\InventoryWarehouse\Services\WarehouseTaskService::class)
                    ->createForOrder($order->id, $user->id);
            });
        } catch (\Throwable $e) {
            ShippingImportLog::create([
                'import_id' => $import->id,
                'row_number' => $rowAnalysis['row_number'],
                'tracking_number' => $rowAnalysis['tracking_number'],
                'shipment_id' => $rowAnalysis['shipment_id'],
                'order_id' => $rowAnalysis['order_id'],
                'old_data' => $rowAnalysis['old'],
                'new_data' => $rowAnalysis['new'],
                'result' => 'failed',
                'failure_reason' => $e->getMessage(),
                'warnings' => $rowAnalysis['warnings'] ?: null,
                'confidence' => $rowAnalysis['confidence'],
            ]);
            return 'failed';
        }

        ShippingImportLog::create([
            'import_id' => $import->id,
            'row_number' => $rowAnalysis['row_number'],
            'tracking_number' => $rowAnalysis['tracking_number'],
            'shipment_id' => $rowAnalysis['shipment_id'],
            'order_id' => $rowAnalysis['order_id'],
            'old_data' => $rowAnalysis['old'],
            'new_data' => $rowAnalysis['new'],
            'result' => $isWarning ? 'warning' : 'success',
            'failure_reason' => null,
            'warnings' => $rowAnalysis['warnings'] ?: null,
            'confidence' => $rowAnalysis['confidence'],
        ]);

        return $isWarning ? 'warning' : 'success';
    }

    public function applyFinancialSettlementRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $isWarning,
        User $user,
    ): string {
        try {
            DB::transaction(function () use ($rowAnalysis, $user) {
                $shipment = Shipment::with(['order' => fn($q) => $q->withoutGlobalScopes()])
                    ->find($rowAnalysis['shipment_id']);
                if (! $shipment || ! $shipment->order) {
                    throw new \RuntimeException('Shipment/order vanished between preview and apply');
                }

                $record = $rowAnalysis['new']['financial_record'] ?? null;
                if (! is_array($record)) {
                    throw new \RuntimeException('Financial record missing from preview payload');
                }

                $this->service->getBostaFinancialReconciliation()->reconcile($shipment->order, $shipment, $record, $user);
            });
        } catch (\Throwable $e) {
            ShippingImportLog::create([
                'import_id'       => $import->id,
                'row_number'      => $rowAnalysis['row_number'],
                'tracking_number' => $rowAnalysis['tracking_number'],
                'shipment_id'     => $rowAnalysis['shipment_id'],
                'order_id'        => $rowAnalysis['order_id'],
                'old_data'        => $rowAnalysis['old'],
                'new_data'        => $rowAnalysis['new'],
                'result'          => 'failed',
                'failure_reason'  => $e->getMessage(),
                'warnings'        => $rowAnalysis['warnings'] ?: null,
                'confidence'      => $rowAnalysis['confidence'],
            ]);
            return 'failed';
        }

        ShippingImportLog::create([
            'import_id'       => $import->id,
            'row_number'      => $rowAnalysis['row_number'],
            'tracking_number' => $rowAnalysis['tracking_number'],
            'shipment_id'     => $rowAnalysis['shipment_id'],
            'order_id'        => $rowAnalysis['order_id'],
            'old_data'        => $rowAnalysis['old'],
            'new_data'        => $rowAnalysis['new'],
            'result'          => $isWarning ? 'warning' : 'success',
            'failure_reason'  => null,
            'warnings'        => $rowAnalysis['warnings'] ?: null,
            'confidence'      => $rowAnalysis['confidence'],
        ]);

        return $isWarning ? 'warning' : 'success';
    }

    public function resolveShippingCost(?string $governorate, ?int $companyId, ?int $delegateId): float
    {
        if (! $governorate) {
            return 0;
        }

        if ($delegateId) {
            $rate = \App\Modules\Shipping\Models\ShippingDelegateRate::where('delegate_id', $delegateId)
                ->where('governorate', $governorate)
                ->value('rate');
            if ($rate !== null) {
                return (float) $rate;
            }
        }

        if ($companyId) {
            $rate = \App\Modules\Shipping\Models\ShippingCompanyRate::where('shipping_company_id', $companyId)
                ->where('governorate', $governorate)
                ->value('rate');
            if ($rate !== null) {
                return (float) $rate;
            }
        }

        return 0;
    }
}
