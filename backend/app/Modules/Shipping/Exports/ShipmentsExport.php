<?php

namespace App\Modules\Shipping\Exports;

use App\Modules\Shipping\Models\Shipment;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class ShipmentsExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private array $filters = []) {}

    /** Accountant (etc.): export costs/AWB only — no customer PII. */
    private function redactCustomerColumns(): bool
    {
        $u = auth()->user();
        return $u
            && $u->can('accounting.view')
            && !$u->can('shipping.create')
            && !$u->can('shipping.manage');
    }

    public function query()
    {
        $query = Shipment::with([
            'order.items.variant.product',
            'order.items.variant.color',
            'order.items.variant.size',
            'company',
            'delegate',
        ])->latest();

        if (!empty($this->filters['shipment_ids'])) {
            $ids = is_array($this->filters['shipment_ids'])
                ? $this->filters['shipment_ids']
                : explode(',', (string) $this->filters['shipment_ids']);

            $query->whereIn('id', array_filter($ids));
        }
        if (!empty($this->filters['order_ids'])) {
            $query->whereIn('order_id', $this->filters['order_ids']);
        }
        if (!empty($this->filters['delegate_id'])) {
            $query->where('delegate_id', $this->filters['delegate_id']);
        }
        if (!empty($this->filters['company_id'])) {
            $query->where('shipping_company_id', $this->filters['company_id']);
        }
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }
        if (!empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }
        if (!empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'رقم البوليصة',
            'رقم الأوردر',
            'اسم العميل',
            'الهاتف',
            'العنوان',
            'المحافظة',
            'المنتجات',
            'المبلغ المتبقي (EGP)',
            'تكلفة الشحن (EGP)',
            'شركة الشحن / المندوب',
            'الحالة',
            'تاريخ الإنشاء',
        ];
    }

    public function map($shipment): array
    {
        $items = $shipment->order?->items?->map(function ($item) {
            $name  = $item->variant?->product?->name ?? 'Item';
            $color = $item->variant?->color?->name ?? '';
            $size  = $item->variant?->size?->name ?? '';
            $detail = array_filter([$color, $size]);
            return $name . (count($detail) ? ' (' . implode('/', $detail) . ')' : '') . ' ×' . $item->qty;
        })->implode(', ') ?? '';

        $via = $shipment->delegate?->name ?? $shipment->company?->name ?? '—';

        $redact = $this->redactCustomerColumns();

        $statusMap = [
            'created'          => 'تم الإنشاء',
            'out_for_delivery' => 'خرج للتسليم',
            'delivered'        => 'تم التسليم',
            'returned'         => 'مرتجع',
            'failed'           => 'فاشل',
        ];

        return [
            $shipment->waybill_number,
            $shipment->order?->order_number ?? '—',
            $redact ? '—' : ($shipment->order?->customer_name ?? '—'),
            $redact ? '—' : ($shipment->order?->customer_phone ?? '—'),
            $redact ? '—' : ($shipment->order?->customer_address ?? '—'),
            $redact ? '—' : ($shipment->governorate ?? '—'),
            $items,
            number_format($shipment->order?->remaining_amount ?? 0, 2),
            number_format($shipment->shipping_cost ?? 0, 2),
            $via,
            $statusMap[$shipment->status] ?? $shipment->status,
            $shipment->created_at?->format('Y-m-d H:i'),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getColumn() === 'A' || $cell->getColumn() === 'D') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
