<?php

namespace App\Modules\Shipping\Resources;

use App\Modules\OrdersOperations\Resources\OrderAccountingResource;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user   = $request->user();
        $redact = $user
            && $user->can('accounting.view')
            && !$user->can('shipping.create')
            && !$user->can('shipping.manage');

        $orderData = null;
        if ($this->relationLoaded('order') && $this->order) {
            $orderData = $redact
                ? (new OrderAccountingResource($this->order))->toArray($request)
                : $this->order;
        }

        $codCollectionStatus = null;
        if ($this->relationLoaded('order') && $this->order) {
            $hasCollection = $this->order->collection_status === 'collected';
            $codCollectionStatus = $hasCollection ? 'collected' : 'not_collected';
        }

        return [
            'id'                      => $this->id,
            'waybill_number'          => $this->waybill_number,
            'bosta_id'                => $this->bosta_id,
            'bosta_tracking_number'   => $this->bosta_tracking_number,
            'bosta_type'              => $this->bosta_type,
            'external_waybill'        => $this->external_waybill,
            'order_id'                => $this->order_id,
            'link_source'             => $this->link_source ?? Shipment::LINK_SOURCE_ORDER,
            'shipping_company_id'     => $this->shipping_company_id,
            'batch_id'                => $this->batch_id,
            'type'                    => $this->type,
            'status'                  => $this->status,
            'governorate'             => $this->governorate,
            'shipping_cost'           => $this->shipping_cost !== null ? (float) $this->shipping_cost : null,
            'actual_cost'             => $this->actual_cost !== null ? (float) $this->actual_cost : null,
            'shipped_at'              => $this->shipped_at?->toDateTimeString(),
            'delivered_at'            => $this->delivered_at?->toDateTimeString(),
            'notes'                   => $this->notes,
            'created_by'              => $this->created_by,
            'updated_by'              => $this->updated_by,
            'created_at'              => $this->created_at?->toDateTimeString(),
            'updated_at'              => $this->updated_at?->toDateTimeString(),
            'provider_name'           => $this->provider_name,
            'provider_tracking_number'=> $this->provider_tracking_number,
            'provider_status_code'    => $this->provider_status_code,
            'provider_status_label'   => $this->provider_status_label,
            'provider_event_at'       => $this->provider_event_at?->toDateTimeString(),
            'bosta_state'             => $this->bosta_state,
            'bosta_cod'               => $this->bosta_cod,
            'bosta_attempts'          => $this->bosta_attempts,
            'bosta_exception_reason'  => $this->bosta_exception_reason,
            'bosta_event_at'          => $this->bosta_event_at?->toDateTimeString(),
            'bosta_last_synced_at'    => $this->bosta_last_synced_at?->toDateTimeString(),
            'bosta_delivery_promise_date' => $this->bosta_delivery_promise_date?->toDateString(),
            'cod_collection_status'   => $codCollectionStatus,
            'company'                 => $this->whenLoaded('company'),
            'order'                   => $orderData,

            // Bosta financial & settlement fields
            'bosta_brand_name'                => $this->bosta_brand_name,
            'bosta_shipping_fees'             => $this->bosta_shipping_fees !== null ? (float) $this->bosta_shipping_fees : null,
            'bosta_vat'                       => $this->bosta_vat !== null ? (float) $this->bosta_vat : null,
            'bosta_opening_package_fees'      => $this->bosta_opening_package_fees !== null ? (float) $this->bosta_opening_package_fees : null,
            'bosta_total_fees'                => $this->bosta_total_fees !== null ? (float) $this->bosta_total_fees : null,
            'bosta_net_value'                 => $this->bosta_net_value !== null ? (float) $this->bosta_net_value : null,
            'bosta_cashout_id'                => $this->bosta_cashout_id,
            'bosta_payment_status'            => $this->bosta_payment_status,
            'bosta_completed_at'              => $this->bosta_completed_at?->toDateTimeString(),
            'bosta_confirmed_at'              => $this->bosta_confirmed_at?->toDateTimeString(),
            'bosta_paid_at'                   => $this->bosta_paid_at?->toDateTimeString(),
            'bosta_financial_status'          => $this->bosta_financial_status,
            'bosta_financial_payload'         => $this->bosta_financial_payload,
            'bosta_financial_reconciled_at'   => $this->bosta_financial_reconciled_at?->toDateTimeString(),
            'financial_settlement_status'     => $this->financial_settlement_status,
            'settled_cod_amount'              => $this->settled_cod_amount !== null ? (float) $this->settled_cod_amount : null,
            'settled_shipping_fee'            => $this->settled_shipping_fee !== null ? (float) $this->settled_shipping_fee : null,
            'settled_return_amount'           => $this->settled_return_amount !== null ? (float) $this->settled_return_amount : null,
            'settled_exchange_amount'         => $this->settled_exchange_amount !== null ? (float) $this->settled_exchange_amount : null,
            'settled_company_due'             => $this->settled_company_due !== null ? (float) $this->settled_company_due : null,
            'settlement_adjustment_amount'    => $this->settlement_adjustment_amount !== null ? (float) $this->settlement_adjustment_amount : null,
            'settlement_difference_amount'    => $this->settlement_difference_amount !== null ? (float) $this->settlement_difference_amount : null,
        ];
    }
}
