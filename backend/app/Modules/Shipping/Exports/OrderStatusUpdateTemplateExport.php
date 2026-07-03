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
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OrderStatusUpdateTemplateExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithCustomValueBinder, WithEvents
{
    public const MARKER_SHEET = '_mutfasla_template';
    public const MARKER_KEY = 'mutfasla_order_status_update_template';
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
            'Tracking Number',
            'Picked-Up Date',
            'Delivery State',
            'Updated at',
            'Delivered at',
            'Latest Exception Reason',
        ];
    }

    public function map($shipment): array
    {
        return [
            $shipment->bosta_tracking_number ?: $shipment->waybill_number,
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
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:F1');

                $spreadsheet = $sheet->getParent();
                $meta = $spreadsheet->createSheet();
                $meta->setTitle(self::MARKER_SHEET);
                $meta->setCellValue('A1', self::MARKER_KEY);
                $meta->setCellValue('B1', self::MARKER_VERSION);

                foreach (self::deliveryStateOptions() as $index => $state) {
                    $meta->setCellValue('D' . ($index + 1), $state);
                }

                $states = "'" . self::MARKER_SHEET . "'!\$D\$1:\$D\$" . count(self::deliveryStateOptions());
                for ($row = 2; $row <= 1000; $row++) {
                    $validation = $sheet->getCell("C{$row}")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_STOP);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setFormula1($states);
                }

                $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }

    public static function deliveryStateOptions(): array
    {
        return [
            'New',
            'In progress',
            'Route Assigned',
            'Picked up',
            'Picked up from business',
            'Received at warehouse',
            'Fulfilled',
            'In transit',
            'In transit between hubs',
            'Heading to customer',
            'Heading to you',
            'Out for delivery',
            'Delivered',
            'Successful',
            'Returned to business',
            'Returned to origin',
            'Returned',
            'Returned to stock',
            'Exception',
            'On hold',
            'Investigation',
            'Awaiting your action',
            'Terminated',
            'Canceled',
            'Lost',
            'Damaged',
            'Archived',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getColumn() === 'A') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
