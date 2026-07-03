<?php

namespace App\Modules\Shipping\Exports;

use App\Modules\OrdersOperations\Models\Order;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BostaReadyOrdersExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithCustomValueBinder, WithEvents
{
    public function __construct(private array $orderIds = []) {}

    public function query()
    {
        return Order::with([
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'returns' => function ($q) {
                $q->where('status', 'approved')->with([
                    'items.variant.product',
                    'items.variant.color',
                    'items.variant.size'
                ]);
            },
            'exchanges' => function ($q) {
                $q->where('status', 'approved')->with([
                    'items.variant.product',
                    'items.variant.color',
                    'items.variant.size'
                ]);
            }
        ])->whereIn('id', $this->orderIds);
    }

    public function headings(): array
    {
        return [
            'الريفيرنس',
            'اسم العميل',
            'التليفون',
            'المحافظة',
            'العنوان',
            'مبلغ التحصيل',
            'وصف الشحنة',
            'وصف المنتج',
            'عدد القطع',
            'يسمح بفتح الشحنة ؟',
            'تطبيق رسوم فليكس ؟',
        ];
    }

    public function map($order): array
    {
        $isReturn = $order->current_status === 'return_approved';
        $isExchange = $order->current_status === 'exchange_approved';

        $itemsToExport = collect();

        if ($isReturn) {
            $activeReturn = $order->returns->first();
            if ($activeReturn) {
                foreach ($activeReturn->items as $ri) {
                    $itemsToExport->push((object)[
                        'product_name' => $ri->variant?->product?->name ?? $ri->product_name ?? 'Item',
                        'color' => $ri->variant?->color?->name,
                        'size' => $ri->variant?->size?->name,
                        'qty' => $ri->quantity
                    ]);
                }
            }
        } elseif ($isExchange) {
            $activeExchange = $order->exchanges->first();
            if ($activeExchange) {
                foreach ($activeExchange->items->where('direction', 'returned') as $ei) {
                    $itemsToExport->push((object)[
                        'product_name' => $ei->variant?->product?->name ?? $ei->product_name ?? 'Item',
                        'color' => $ei->variant?->color?->name,
                        'size' => $ei->variant?->size?->name,
                        'qty' => $ei->qty
                    ]);
                }
            }
        } else {
            foreach ($order->items as $item) {
                $itemsToExport->push((object)[
                    'product_name' => $item->variant?->product?->name ?? $item->product_name ?? 'Item',
                    'color' => $item->variant?->color?->name,
                    'size' => $item->variant?->size?->name,
                    'qty' => $item->qty ?? 1
                ]);
            }
        }

        $itemsDesc = $itemsToExport->map(function ($item) {
            $parts = array_filter([$item->color, $item->size]);
            $name = $item->product_name . ($parts ? ' (' . implode(' / ', $parts) . ')' : '');

            return "{$name} x{$item->qty}";
        })->implode(', ');

        $piecesCount = (int) $itemsToExport->sum('qty');
        $shipmentDescription = $this->cellText($order->notes ?: $itemsDesc);

        return [
            $this->cellText($order->order_number),
            $this->cellText($order->customer_name),
            $this->cellText($order->customer_phone),
            $this->cellText($order->governorate ?: 'Cairo'),
            $this->cellText($order->customer_address),
            number_format($order->remaining_amount ?? 0, 2, '.', ''),
            $shipmentDescription,
            $this->cellText($itemsDesc),
            $piecesCount,
            'لا',
            'لا',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            ],
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        $value = $this->cellText($value);

        if (in_array($cell->getColumn(), ['A', 'C', 'J', 'K'], true)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setRightToLeft(true);
                $sheet->freezePane('A2');
            },
        ];
    }

    private function cellText($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if ($value instanceof \JsonSerializable) {
            $value = $value->jsonSerialize();
        } elseif ($value instanceof \Illuminate\Contracts\Support\Arrayable) {
            $value = $value->toArray();
        }

        if (is_array($value)) {
            $parts = [];
            array_walk_recursive($value, function ($item) use (&$parts) {
                if ($item !== null && !is_array($item) && !is_object($item)) {
                    $parts[] = (string) $item;
                }
            });

            return implode(' - ', array_values(array_filter($parts, fn ($part) => $part !== '')));
        }

        return method_exists($value, '__toString') ? (string) $value : '';
    }
}
