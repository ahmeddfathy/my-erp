<?php

namespace App\Modules\Shipping\Exports;

use App\Modules\Shipping\Models\Shipment;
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

class FinancialSettlementTemplateExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithCustomValueBinder, WithEvents
{
    public const MARKER_SHEET = '_mutfasla_template';
    public const MARKER_KEY = 'mutfasla_financial_settlement_template';
    public const MARKER_VERSION = '1';

    public function __construct(private array $filters = []) {}

    public function query()
    {
        $query = Shipment::query()->whereRaw('1 = 0');

        return $query;
    }

    public function headings(): array
    {
        return [
            'Order Id',
            'Tracking Number',
            'Order Number',
            'Shipping Fees',
            'Total Fees',
            'Net Value',
            'Cash-out ID',
            'Payment Status',
            'Completed At',
            'Confirmed At',
            'Paid At',
        ];
    }

    public function map($shipment): array
    {
        return [
            $shipment->order?->order_number ?? '',
            $shipment->bosta_tracking_number ?: $shipment->waybill_number,
            $shipment->order?->order_number ?? '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:K1');

                $spreadsheet = $sheet->getParent();
                $meta = $spreadsheet->createSheet();
                $meta->setTitle(self::MARKER_SHEET);
                $meta->setCellValue('A1', self::MARKER_KEY);
                $meta->setCellValue('B1', self::MARKER_VERSION);
                $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (in_array($cell->getColumn(), ['A', 'B', 'C', 'G'], true)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
