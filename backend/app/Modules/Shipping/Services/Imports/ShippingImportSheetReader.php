<?php

namespace App\Modules\Shipping\Services\Imports;

use App\Modules\Shipping\Exports\FinancialSettlementTemplateExport;
use App\Modules\Shipping\Exports\OrderStatusUpdateTemplateExport;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ShippingImportSheetReader
{
    private ShippingImportService $service;

    public function __construct(ShippingImportService $service)
    {
        $this->service = $service;
    }

    public function readSheet(string $fullPath): array
    {
        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fullPath);
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [];
        $highestCol = $sheet->getHighestDataColumn();
        $colCount = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);
        for ($c = 1; $c <= $colCount; $c++) {
            $val = $sheet->getCellByColumnAndRow($c, 1)->getValue();
            if ($val !== null && $val !== '') {
                $headers[] = (string) $val;
            }
        }

        $highestRow = $sheet->getHighestDataRow();
        $totalRows = max(0, $highestRow - 1);

        $rawRows = [];
        $sampleRows = [];
        for ($r = 2; $r <= $highestRow; $r++) {
            $row = [];
            foreach ($headers as $i => $header) {
                $row[$header] = $sheet->getCellByColumnAndRow($i + 1, $r)->getValue();
            }
            // skip fully empty rows
            $hasAny = false;
            foreach ($row as $v) {
                if ($v !== null && $v !== '') { $hasAny = true; break; }
            }
            if (! $hasAny) continue;

            $rawRows[] = $row;
            if (count($sampleRows) < 3) {
                $sampleRows[] = $row;
            }
        }

        return [
            'headers'    => $headers,
            'total_rows' => count($rawRows),
            'raw_rows'   => $rawRows,
            'sample_rows'=> $sampleRows,
        ];
    }

    public function assertTemplate(string $fullPath, string $expectedMarker, string $expectedVersion, string $message): void
    {
        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fullPath);
        $meta = $spreadsheet->getSheetByName(OrderStatusUpdateTemplateExport::MARKER_SHEET);
        $marker = $meta?->getCell('A1')->getValue();
        $version = $meta?->getCell('B1')->getValue();

        if ($marker !== $expectedMarker || (string) $version !== $expectedVersion) {
            throw ValidationException::withMessages([
                'file' => $message,
            ]);
        }
    }

    public function detectTemplateType(string $fullPath): ?string
    {
        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fullPath);
        $meta = $spreadsheet->getSheetByName(OrderStatusUpdateTemplateExport::MARKER_SHEET);
        $marker = $meta?->getCell('A1')->getValue();
        $version = (string) $meta?->getCell('B1')->getValue();

        if ($version !== OrderStatusUpdateTemplateExport::MARKER_VERSION) {
            return null;
        }

        return match ($marker) {
            OrderStatusUpdateTemplateExport::MARKER_KEY => 'status_update',
            FinancialSettlementTemplateExport::MARKER_KEY => 'financial_settlement',
            default => null,
        };
    }

    /**
     * Allow users to paste our headers onto provider sheets without preserving
     * the hidden template marker.
     *
     * @param array<int,string> $headers
     */
    public function detectTemplateTypeFromHeaders(array $headers): ?string
    {
        $has = fn(string $header): bool => in_array($header, $headers, true);

        if (($has('Order Id') || $has('Tracking Number')) && $has('Total Fees') && $has('Net Value')) {
            return 'financial_settlement';
        }

        if (($has('order_number') || $has('Order Number') || $has('reference')) && ($has('awb') || $has('AWB') || $has('waybill'))) {
            return 'awb_batch';
        }

        if ($has('Tracking Number') && (
            $has('Delivery State')
            || $has('Picked-Up Date')
            || $has('Updated at')
            || $has('Delivered at')
            || $has('Latest Exception Reason')
        )) {
            return 'status_update';
        }

        return null;
    }

    /**
     * @param array<string,string|null> $columnMapping
     */
    public function validateHeaderMapping(array $columnMapping, string $importType): void
    {
        if ($importType === 'financial_settlement') {
            $missing = [];
            if (empty($columnMapping['order_id']) && empty($columnMapping['tracking_number'])) {
                $missing[] = 'Order Id أو Tracking Number';
            }
            foreach (['total_fees' => 'Total Fees', 'net_value' => 'Net Value'] as $field => $label) {
                if (empty($columnMapping[$field])) {
                    $missing[] = $label;
                }
            }

            if ($missing) {
                throw ValidationException::withMessages([
                    'file' => 'هيدرز الدورة المالية ناقصة: ' . implode(', ', $missing),
                ]);
            }
            return;
        }

        if ($importType === 'awb_batch') {
            $missing = [];
            if (empty($columnMapping['order_number'])) {
                $missing[] = 'order_number';
            }
            if (empty($columnMapping['awb'])) {
                $missing[] = 'awb';
            }
            if ($missing) {
                throw ValidationException::withMessages([
                    'file' => 'AWB import headers missing: ' . implode(', ', $missing),
                ]);
            }
            return;
        }

        $hasAnyUpdateColumn = false;
        foreach (['status_code', 'status_label', 'delivery_state', 'picked_up_date', 'event_date', 'exception_reason'] as $field) {
            if (! empty($columnMapping[$field])) {
                $hasAnyUpdateColumn = true;
                break;
            }
        }

        $missing = [];
        if (empty($columnMapping['tracking_number'])) {
            $missing[] = 'Tracking Number';
        }
        if (! $hasAnyUpdateColumn) {
            $missing[] = 'Status Code أو Status Label أو Delivery State أو Picked-Up Date أو Updated at';
        }

        if ($missing) {
            throw ValidationException::withMessages([
                'file' => 'هيدرز تحديث الحالات ناقصة: ' . implode(', ', $missing),
            ]);
        }
    }

    /** Collect distinct values from the status-label column (any of label / delivery_state). */
    public function collectUniqueLabels(array $rawRows, array $headers): array
    {
        $found = [];
        foreach ($rawRows as $row) {
            foreach ($headers as $h) {
                $hn = strtolower($h);
                if (str_contains($hn, 'state') || str_contains($hn, 'status') || str_contains($hn, 'حال')) {
                    $v = $row[$h] ?? null;
                    if ($v !== null && $v !== '') {
                        $found[(string) $v] = true;
                    }
                }
            }
        }
        return array_keys($found);
    }

    public function suggestColumnForField(array $headers, string $field): ?string
    {
        $hints = ShippingImportService::COLUMN_HINTS[$field] ?? [];
        foreach ($hints as $hint) {
            foreach ($headers as $header) {
                $normalized = strtolower(trim($header));
                if (str_contains($normalized, $hint) || str_contains($hint, $normalized)) {
                    return $header;
                }
            }
        }
        return null;
    }

    public function extractValue(array $row, array $columnMapping, string $field): ?string
    {
        $col = $columnMapping[$field] ?? null;
        if (! $col) return null;
        $val = $row[$col] ?? null;
        if ($val === null || $val === '') return null;
        return is_string($val) ? trim($val) : (string) $val;
    }

    public function extractDecimal(array $row, array $columnMapping, string $field): ?float
    {
        $val = $this->extractValue($row, $columnMapping, $field);
        if ($val === null) return null;
        $clean = str_replace(',', '', $val);
        if (! is_numeric($clean)) return null;
        return (float) $clean;
    }

    public function extractDate(array $row, array $columnMapping, string $field): ?string
    {
        $col = $columnMapping[$field] ?? null;
        if (! $col) return null;

        $val = $row[$col] ?? null;
        if ($val === null || $val === '') return null;

        try {
            if (is_numeric($val)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val))->toDateString();
            }

            return Carbon::parse((string) $val)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function parseEventDate(array $row, array $columnMapping): ?Carbon
    {
        return $this->parseDateTimeField($row, $columnMapping, 'event_date');
    }

    public function parseDateTimeField(array $row, array $columnMapping, string $field): ?Carbon
    {
        $col = $columnMapping[$field] ?? null;
        if (! $col) return null;

        $raw = $row[$col] ?? null;
        if ($raw === null || $raw === '') return null;

        if (is_numeric($raw)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));
            } catch (\Throwable) {
                return null;
            }
        }

        $val = trim((string) $raw);
        if ($val === null) return null;
        try {
            return Carbon::parse($val);
        } catch (\Throwable) {
            return null;
        }
    }

    public function cleanIdentifier(mixed $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        if (str_ends_with($value, '.0')) {
            return substr($value, 0, -2);
        }

        if (preg_match('/^([+-]?\d+)(?:\.(\d+))?[eE]\+?(\d+)$/', $value, $match)) {
            $sign = str_starts_with($match[1], '-') ? '-' : '';
            $integer = ltrim($match[1], '+-');
            $fraction = $match[2] ?? '';
            $exponent = (int) $match[3];
            $digits = $integer . $fraction;
            $decimalPlaces = strlen($fraction);

            if ($exponent >= $decimalPlaces) {
                return $sign . $digits . str_repeat('0', $exponent - $decimalPlaces);
            }

            $splitAt = strlen($integer) + $exponent;
            return $sign . substr($digits, 0, $splitAt) . '.' . substr($digits, $splitAt);
        }

        return $value;
    }
}
