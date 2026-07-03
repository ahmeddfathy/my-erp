<?php

namespace App\Modules\Accounting\Resources;

use App\Modules\OrdersOperations\Resources\OrderAccountingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountingCollectionRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'order_id'            => $this->order_id,
            'financial_status'    => $this->financial_status,
            'collected_amount'    => (float) $this->collected_amount,
            'shipping_cost'       => (float) $this->shipping_cost,
            'shipping_cost_diff'  => (float) $this->shipping_cost_diff,
            'notes'               => $this->notes,
            'approved_by'         => $this->approved_by,
            'approved_at'         => $this->approved_at?->toDateTimeString(),
            'created_by'          => $this->created_by,
            'created_at'          => $this->created_at?->toDateTimeString(),
            'updated_at'          => $this->updated_at?->toDateTimeString(),
            'order'               => OrderAccountingResource::make($this->whenLoaded('order')),
            'approver'            => $this->whenLoaded('approver', fn () => [
                'id'   => $this->approver->id,
                'name' => $this->approver->name,
            ]),
            'creator'             => $this->whenLoaded('creator', fn () => [
                'id'   => $this->creator->id,
                'name' => $this->creator->name,
            ]),
        ];
    }
}
