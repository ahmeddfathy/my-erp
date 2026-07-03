<?php

namespace App\Modules\OrdersOperations\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Order payload for accounting / finance users — no customer PII.
 */
class OrderAccountingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'order_number'       => $this->order_number,
            'source'             => $this->source,
            'current_status'     => $this->current_status,
            'total_amount'       => (float) $this->total_amount,
            'discount_amount'    => (float) $this->discount_amount,
            'deposit_amount'     => (float) $this->deposit_amount,
            'remaining_amount'   => (float) $this->remaining_amount,
            'preparation_deadline' => $this->preparation_deadline?->toDateTimeString(),
            'shipment_id'        => $this->shipment_id,
            'shipping_settlement' => $this->whenLoaded('shipment', fn () => $this->shipment ? [
                'cod'                  => $this->shipment->bosta_cod,
                'shipping_fees'        => $this->shipment->bosta_shipping_fees,
                'vat'                  => $this->shipment->bosta_vat,
                'opening_package_fees' => $this->shipment->bosta_opening_package_fees,
                'total_fees'           => $this->shipment->bosta_total_fees,
                'net_value'            => $this->shipment->bosta_net_value,
                'cashout_id'           => $this->shipment->bosta_cashout_id,
                'payment_status'       => $this->shipment->bosta_payment_status,
                'completed_at'         => $this->shipment->bosta_completed_at?->toDateString(),
                'confirmed_at'         => $this->shipment->bosta_confirmed_at?->toDateString(),
                'paid_at'              => $this->shipment->bosta_paid_at?->toDateString(),
                'financial_status'     => $this->shipment->bosta_financial_status,
                'reconciled_at'        => $this->shipment->bosta_financial_reconciled_at?->toDateTimeString(),
                'waybill_number'       => $this->shipment->waybill_number ?: $this->shipment->bosta_tracking_number ?: $this->shipment->external_waybill,
                'shipping_company'     => $this->shipment->relationLoaded('company') && $this->shipment->company ? [
                    'id'   => $this->shipment->company->id,
                    'name' => $this->shipment->company->name,
                ] : null,
            ] : null),
            'store'              => $this->whenLoaded('store', fn () => [
                'id'   => $this->store->id,
                'name' => $this->store->name,
            ]),
            'items'              => $this->whenLoaded('items', fn () =>
                $this->items->map(fn ($item) => [
                    'id'         => $item->id,
                    'variant_id' => $item->variant_id,
                    'qty'        => $item->qty,
                    'unit_price' => (float) $item->unit_price,
                    'unit_cost'  => (float) ($item->unit_cost ?? 0),
                    'variant'    => ($item->variant_id === null) ? [
                        'id'         => null,
                        'sku'        => $item->variant_sku ?: $item->product_sku,
                        'cost_price' => (float) ($item->unit_cost ?? 0),
                        'product'    => [
                            'id'   => null,
                            'name' => $item->product_name ?: 'منتج غير معروف',
                        ],
                        'color'      => $item->color,
                        'size'       => $item->size,
                    ] : ($item->relationLoaded('variant') && $item->variant ? [
                        'id'         => $item->variant->id,
                        'sku'        => $item->variant->sku,
                        'cost_price' => (float) ($item->variant->cost_price ?? 0),
                        'product'    => ($item->variant->relationLoaded('product') && $item->variant->product) ? [
                            'id'   => $item->variant->product->id,
                            'name' => $item->variant->product->name,
                        ] : null,
                        'color'      => $item->variant->relationLoaded('color') ? $item->variant->color?->name : null,
                        'size'       => $item->variant->relationLoaded('size') ? $item->variant->size?->name : null,
                    ] : null),
                ])
            ),
            'customer_name'      => $this->customer_name,
            'governorate'        => $this->governorate,
            'shipping_cost'      => (float) ($this->shipping_cost ?? 0),
            'shipping_company'   => $this->whenLoaded('shippingCompany', fn () => $this->shippingCompany ? [
                'id'   => $this->shippingCompany->id,
                'name' => $this->shippingCompany->name,
            ] : null),
            'movement_type'      => $this->when(true, function () {
                if ($this->source === 'exchange') {
                    return 'exchange';
                }
                $returns = $this->relationLoaded('returns') ? $this->returns->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                $exchanges = $this->relationLoaded('exchanges') ? $this->exchanges->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                if ($returns->isNotEmpty()) return 'return';
                if ($exchanges->isNotEmpty()) return 'exchange';
                return 'normal';
            }),
            'movement_status'    => $this->when(true, function () {
                $returns = $this->relationLoaded('returns') ? $this->returns->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                $exchanges = $this->relationLoaded('exchanges') ? $this->exchanges->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                if ($returns->isNotEmpty()) {
                    return $returns->sortByDesc('created_at')->first()?->status;
                }
                if ($exchanges->isNotEmpty()) {
                    return $exchanges->sortByDesc('created_at')->first()?->status;
                }
                return null;
            }),
            'movement_outcome'   => $this->when(true, function () {
                $returns = $this->relationLoaded('returns') ? $this->returns->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                $exchanges = $this->relationLoaded('exchanges') ? $this->exchanges->whereNotIn('status', ['pending', 'rejected', 'cancelled_by_customer']) : collect();
                if ($returns->isNotEmpty()) {
                    $status = $returns->sortByDesc('created_at')->first()?->status;
                    if ($status === 'completed') return 'success';
                    if ($status === 'pickup_failed') return 'failed';
                    return 'in_progress';
                }
                if ($exchanges->isNotEmpty()) {
                    $status = $exchanges->sortByDesc('created_at')->first()?->status;
                    if ($status === 'completed') return 'success';
                    if (in_array($status, ['replacement_failed', 'replacement_failed_received'], true)) return 'failed';
                    return 'in_progress';
                }
                return null;
            }),
            'returns'            => $this->whenLoaded('returns', fn () => $this->returns->map(fn($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'refund_approved' => in_array($r->status, ['refund_approved', 'completed']),
                'shipping_fee_bearer' => $r->shipping_fee_bearer,
                'return_waybill' => $r->return_waybill,
            ])),
            'exchanges'          => $this->whenLoaded('exchanges', fn () => $this->exchanges->map(fn($e) => [
                'id' => $e->id,
                'status' => $e->status,
                'refund_approved' => in_array($e->status, ['accountant_approved', 'completed']),
                'shipping_fee_bearer' => $e->shipping_fee_bearer,
            ])),
            'created_at'         => $this->created_at?->toDateTimeString(),
            'updated_at'         => $this->updated_at?->toDateTimeString(),
        ];
    }
}
