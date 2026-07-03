<?php

namespace App\Modules\Shipping\Services\Imports;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingImportLog;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ShippingImportReverter
{
    private ShippingImportService $service;

    public function __construct(ShippingImportService $service)
    {
        $this->service = $service;
    }

    public function revertLog(ShippingImportLog $log, User $user): void
    {
        $old = $log->old_data ?? [];

        if ($log->shipment_id) {
            $shipment = Shipment::find($log->shipment_id);
            if ($shipment) {
                $shipment->fill([
                    'status'                   => $old['shipment_status']                ?? $shipment->status,
                    'bosta_state'              => $old['shipment_bosta_state']           ?? $shipment->bosta_state,
                    'bosta_cod'                => $old['shipment_bosta_cod']             ?? $shipment->bosta_cod,
                    'bosta_shipping_fees'      => $old['shipment_bosta_shipping_fees']   ?? $shipment->bosta_shipping_fees,
                    'bosta_vat'                => $old['shipment_bosta_vat']             ?? $shipment->bosta_vat,
                    'bosta_opening_package_fees' => $old['shipment_bosta_opening_package_fees'] ?? $shipment->bosta_opening_package_fees,
                    'bosta_total_fees'         => $old['shipment_bosta_total_fees']      ?? $shipment->bosta_total_fees,
                    'bosta_net_value'          => $old['shipment_bosta_net_value']       ?? $shipment->bosta_net_value,
                    'bosta_cashout_id'         => $old['shipment_bosta_cashout_id']      ?? $shipment->bosta_cashout_id,
                    'bosta_payment_status'     => $old['shipment_bosta_payment_status']  ?? $shipment->bosta_payment_status,
                    'bosta_financial_status'   => $old['shipment_bosta_financial_status'] ?? $shipment->bosta_financial_status,
                    'bosta_financial_payload'  => $old['shipment_bosta_financial_payload'] ?? $shipment->bosta_financial_payload,
                    'bosta_attempts'           => $old['shipment_bosta_attempts']        ?? $shipment->bosta_attempts,
                    'bosta_exception_reason'   => $old['shipment_bosta_exception_reason']?? $shipment->bosta_exception_reason,
                    'actual_cost'              => $old['shipment_actual_cost']           ?? $shipment->actual_cost,
                    'provider_name'            => $old['shipment_provider_name']         ?? $shipment->provider_name,
                    'provider_status_code'     => $old['shipment_provider_status_code']  ?? $shipment->provider_status_code,
                    'provider_status_label'    => $old['shipment_provider_status_label'] ?? $shipment->provider_status_label,
                ]);
                if (array_key_exists('shipment_delivered_at', $old)) {
                    $shipment->delivered_at = $old['shipment_delivered_at'] ? Carbon::parse($old['shipment_delivered_at']) : null;
                }
                if (array_key_exists('shipment_provider_event_at', $old)) {
                    $shipment->provider_event_at = $old['shipment_provider_event_at'] ? Carbon::parse($old['shipment_provider_event_at']) : null;
                }
                if (array_key_exists('shipment_bosta_completed_at', $old)) {
                    $shipment->bosta_completed_at = $old['shipment_bosta_completed_at'] ? Carbon::parse($old['shipment_bosta_completed_at']) : null;
                }
                if (array_key_exists('shipment_bosta_confirmed_at', $old)) {
                    $shipment->bosta_confirmed_at = $old['shipment_bosta_confirmed_at'] ? Carbon::parse($old['shipment_bosta_confirmed_at']) : null;
                }
                if (array_key_exists('shipment_bosta_paid_at', $old)) {
                    $shipment->bosta_paid_at = $old['shipment_bosta_paid_at'] ? Carbon::parse($old['shipment_bosta_paid_at']) : null;
                }
                if (array_key_exists('shipment_bosta_financial_reconciled_at', $old)) {
                    $shipment->bosta_financial_reconciled_at = $old['shipment_bosta_financial_reconciled_at'] ? Carbon::parse($old['shipment_bosta_financial_reconciled_at']) : null;
                }
                $shipment->updated_by = $user->id;
                $shipment->save();
            }
        }

        if ($log->order_id && array_key_exists('order_status', $old) && $old['order_status'] !== null) {
            $order = Order::withoutGlobalScopes()->find($log->order_id);
            if ($order && $order->current_status !== $old['order_status']) {
                // If the order changed *after* our import (someone else updated it),
                // warn loudly and skip — operator must rollback manually.
                $importedAt = $log->created_at;
                if ($importedAt && $order->updated_at && $order->updated_at->gt($importedAt->copy()->addSeconds(1))) {
                    Log::warning('ShippingImport rollback skipped: order changed after import', [
                        'log_id'         => $log->id,
                        'order_id'       => $order->id,
                        'import_time'    => $importedAt->toIso8601String(),
                        'order_updated'  => $order->updated_at->toIso8601String(),
                        'old_status'     => $old['order_status'],
                        'current_status' => $order->current_status,
                    ]);
                    return;
                }

                $this->service->getOrderStatusUpdater()->apply(
                    order: $order,
                    newStatus: $old['order_status'],
                    eventAt: null,
                    force: true, // rollback is operator-initiated
                    suppressEasyOrdersLoop: false,
                    userId: $user->id,
                );
            }
        }
    }
}
