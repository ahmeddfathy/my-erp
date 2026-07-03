<?php

namespace App\Modules\Shipping\Services;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Support\Facades\DB;

class BostaFinancialReconciliationService
{
    /**
     * Store provider settlement data on the shipment only. The accountant later
     * approves it from the collections screen, which creates the collection and
     * accounting entries.
     *
     * @param array{
     *   provider_order_id:string,
     *   business_name:?string,
     *   order_status:?string,
     *   cod:float,
     *   shipping_fees:float,
     *   flex_ship_amount:float,
     *   vat:float,
     *   opening_package_fees:float,
     *   total_fees:float,
     *   net_value:float,
     *   cashout_id:?string,
     *   payment_status:?string,
     *   completed_at:?string,
     *   confirmed_at:?string,
     *   paid_at:?string,
     *   raw:array<string,mixed>
     * } $record
     */
    public function reconcile(Order $order, Shipment $shipment, array $record, User $user): array
    {
        return DB::transaction(function () use ($shipment, $record, $user) {
            $cod = round((float) $record['cod'], 2);
            $shippingFees = round((float) $record['shipping_fees'], 2);
            $flexShipAmount = round((float) ($record['flex_ship_amount'] ?? 0), 2);
            $vat = round((float) $record['vat'], 2);
            $openingFees = round((float) $record['opening_package_fees'], 2);
            $totalFees = round((float) $record['total_fees'], 2);
            $netValue = round((float) $record['net_value'], 2);
            $cashoutId = $record['cashout_id'] ?? null;
            $status = strtoupper((string) ($record['order_status'] ?? ''));

            $shipment->update([
                'bosta_brand_name'                => $record['business_name'] ?? $shipment->bosta_brand_name,
                'bosta_cod'                       => $cod,
                'bosta_shipping_fees'             => $shippingFees,
                'bosta_flex_ship_amount'          => $flexShipAmount,
                'bosta_vat'                       => $vat,
                'bosta_opening_package_fees'      => $openingFees,
                'bosta_total_fees'                => $totalFees,
                'bosta_net_value'                 => $netValue,
                'bosta_cashout_id'                => $cashoutId,
                'bosta_payment_status'            => $record['payment_status'] ?? null,
                'bosta_completed_at'              => $record['completed_at'] ?? null,
                'bosta_confirmed_at'              => $record['confirmed_at'] ?? null,
                'bosta_paid_at'                   => $record['paid_at'] ?? null,
                'bosta_financial_status'          => $status ?: null,
                'bosta_financial_payload'         => $record['raw'],
                'bosta_financial_reconciled_at'   => now(),
                'actual_cost'                     => max(0, round($totalFees - $flexShipAmount, 2)),
                'updated_by'                      => $user->id,
            ]);

            return [
                'shipment_id' => $shipment->id,
                'collection_id' => null,
                'revenue_id' => null,
                'expense_id' => null,
            ];
        });
    }
}
