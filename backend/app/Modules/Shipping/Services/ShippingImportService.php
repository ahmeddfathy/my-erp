<?php

namespace App\Modules\Shipping\Services;

use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Services\OrderStatusUpdater;
use App\Modules\Shipping\Exports\FinancialSettlementTemplateExport;
use App\Modules\Shipping\Exports\OrderStatusUpdateTemplateExport;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingImport;
use App\Modules\Shipping\Models\ShippingImportLog;
use App\Modules\Shipping\Services\BostaFinancialReconciliationService;
use App\Modules\Shipping\Services\Providers\MappedStatus;
use App\Modules\Shipping\Services\Providers\ShippingProviderMapperRegistry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Modules\Shipping\Services\Imports\ShippingImportStatusMapper;
use App\Modules\Shipping\Services\Imports\ShippingImportSheetReader;
use App\Modules\Shipping\Services\Imports\ShippingImportAnalyzer;
use App\Modules\Shipping\Services\Imports\ShippingImportApplier;
use App\Modules\Shipping\Services\Imports\ShippingImportReverter;

/**
 * Provider-agnostic shipping sheet importer.
 *
 * Pipeline:
 *   1. analyzeFile() — read headers, sample rows, suggest column mapping.
 *   2. previewImport() — dry-run; resolve mapper, evaluate every row, emit warnings.
 *   3. executeImport() — wraps preview, then applies changes if not blocked
 *      (or if operator forced through warnings).
 *
 * Critical invariants:
 *   - `shipments.bosta_state` is INT and reserved for Bosta. Never write a
 *     free-text label there. Only write a numeric code when the active
 *     provider's mapper.supportsBostaStateColumn() === true.
 *   - Status changes on Orders go through OrderStatusUpdater (NOT updateQuietly)
 *     so status logs / audit / EasyOrders outbound sync all fire.
 */
class ShippingImportService
{
    private ?ShippingImportStatusMapper $statusMapper = null;
    private ?ShippingImportSheetReader $sheetReader = null;
    private ?ShippingImportAnalyzer $analyzer = null;
    private ?ShippingImportApplier $applier = null;
    private ?ShippingImportReverter $reverter = null;

    public function __construct(
        private readonly ShippingProviderMapperRegistry $providers,
        private readonly OrderStatusUpdater $orderStatusUpdater,
        private readonly BostaFinancialReconciliationService $bostaFinancialReconciliation,
    ) {}

    public function getProviders(): ShippingProviderMapperRegistry
    {
        return $this->providers;
    }

    public function getOrderStatusUpdater(): OrderStatusUpdater
    {
        return $this->orderStatusUpdater;
    }

    public function getBostaFinancialReconciliation(): BostaFinancialReconciliationService
    {
        return $this->bostaFinancialReconciliation;
    }

    public function getStatusMapper(): ShippingImportStatusMapper
    {
        if ($this->statusMapper === null) {
            $this->statusMapper = new ShippingImportStatusMapper($this);
        }
        return $this->statusMapper;
    }

    public function getSheetReader(): ShippingImportSheetReader
    {
        if ($this->sheetReader === null) {
            $this->sheetReader = new ShippingImportSheetReader($this);
        }
        return $this->sheetReader;
    }

    public function getAnalyzer(): ShippingImportAnalyzer
    {
        if ($this->analyzer === null) {
            $this->analyzer = new ShippingImportAnalyzer($this);
        }
        return $this->analyzer;
    }

    public function getApplier(): ShippingImportApplier
    {
        if ($this->applier === null) {
            $this->applier = new ShippingImportApplier($this);
        }
        return $this->applier;
    }

    public function getReverter(): ShippingImportReverter
    {
        if ($this->reverter === null) {
            $this->reverter = new ShippingImportReverter($this);
        }
        return $this->reverter;
    }

    /**
     * Sheet columns the operator can map. Most are pass-through; the mapper
     * decides how to interpret status_code / status_label per provider.
     */
    public const SYSTEM_FIELDS = [
        'picked_up_date'   => ['label' => 'Picked-Up Date',        'required' => false],
        'tracking_number'  => ['label' => 'رقم التتبع',          'required' => true],
        'order_number'     => ['label' => 'Order Number / Reference', 'required' => false],
        'awb'              => ['label' => 'AWB / Waybill',           'required' => false],
        'delegate_id'      => ['label' => 'Delegate ID',             'required' => false],
        'order_id'         => ['label' => 'Order Id / Provider Id',  'required' => false],
        'status_code'      => ['label' => 'Status Code',             'required' => false],
        'status_label'     => ['label' => 'Status Label',            'required' => false],
        'delivery_state'   => ['label' => 'حالة الشحنة',         'required' => false],
        'event_date'       => ['label' => 'تاريخ الحدث',         'required' => false],
        'exception_reason' => ['label' => 'سبب الإرجاع/المشكلة', 'required' => false],
        'attempts'         => ['label' => 'عدد المحاولات',       'required' => false],
        'business_name'    => ['label' => 'Business Name',          'required' => false],
        'cod'              => ['label' => 'COD',                    'required' => false],
        'shipping_fees'    => ['label' => 'Shipping Fees',          'required' => false],
        'vat'              => ['label' => 'VAT',                    'required' => false],
        'opening_package_fees' => ['label' => 'Opening Package Fees', 'required' => false],
        'total_fees'       => ['label' => 'Total Fees',             'required' => false],
        'net_value'        => ['label' => 'Net Value',              'required' => false],
        'cashout_id'       => ['label' => 'Cash-out ID',            'required' => false],
        'payment_status'   => ['label' => 'Payment Status',         'required' => false],
        'completed_at'     => ['label' => 'Completed At',           'required' => false],
        'confirmed_at'     => ['label' => 'Confirmed At',           'required' => false],
        'paid_at'          => ['label' => 'Paid At',                'required' => false],
        'bosta_type'       => ['label' => 'Bosta Type',             'required' => false],
    ];

    public const ORDER_STATUSES = [
        'skip'                      => 'تجاهل (لا تغيير)',
        'exception'                 => 'استثناء / NDR (حالة شحنة فقط)',
        'out_for_delivery'          => 'خرج للتسليم',
        'delivered'                 => 'تم التسليم',
        'exchanged'                 => 'تم الاستبدال',
        'returned'                  => 'مرتجع',
        'return_completed'          => 'تم الاسترجاع',
        'failed_shipping'           => 'فشل الشحن',
        'cancelled_before_shipping' => 'ملغي',
        'on_hold'                   => 'قيد الانتظار',
        'shipped'                   => 'تم الشحن',
        'shipment_created'          => 'تم الإنشاء (شحن)',
    ];

    public const COLUMN_HINTS = [
        'picked_up_date'   => ['picked-up date', 'picked up date', 'pickedup date', 'pickup date'],
        'tracking_number'  => ['tracking number', 'tracking', 'awb', 'track no', 'waybill', 'رقم التتبع', 'تتبع'],
        'order_number'     => ['order_number', 'order number', 'order no', 'reference', 'ref'],
        'awb'              => ['awb', 'waybill', 'tracking number', 'tracking'],
        'delegate_id'      => ['delegate_id', 'delegate id', 'courier id'],
        'order_id'         => ['order_id', 'order id', 'order', 'bosta order id', 'delivery id', 'shipment id'],
        'status_code'      => ['status code', 'state code', 'code', 'state'],
        'status_label'     => ['status label', 'status', 'delivery status', 'label'],
        'delivery_state'   => ['delivery state', 'state', 'status', 'حالة', 'الحالة', 'delivery status'],
        'event_date'       => ['event date', 'updated at', 'delivered at', 'date', 'تاريخ', 'تاريخ الحدث', 'timestamp'],
        'exception_reason' => ['exception reason', 'exception', 'latest exception reason', 'سبب', 'reason'],
        'attempts'         => ['number of attempts', 'attempts', 'tries', 'محاولات'],
        'business_name'    => ['business_name', 'business name', 'brand', 'merchant'],
        'cod'              => ['cod'],
        'shipping_fees'    => ['shipping_fees', 'shipping fees', 'shipping fee'],
        'vat'              => ['vat', 'tax'],
        'opening_package_fees' => ['opening_package_fees', 'opening package fees', 'opening fees'],
        'total_fees'       => ['total_fees', 'total fees'],
        'net_value'        => ['net_value', 'net value', 'net'],
        'cashout_id'       => ['cash_out_id', 'cashout_id', 'cash out id', 'cash-out id', 'cashout'],
        'payment_status'   => ['payment_status', 'payment status'],
        'completed_at'     => ['completed_at', 'completed at', 'completed date'],
        'confirmed_at'     => ['confirmed_at', 'confirmed at', 'confirmed date'],
        'paid_at'          => ['paid_at', 'paid at', 'payment date'],
        'bosta_type'       => ['bosta type', 'type', 'نوع الشحنة', 'النوع'],
    ];

    public function analyzeFile(UploadedFile $file, ?string $requestedImportType = null): array
    {
        $path = $file->store('shipping-imports/temp', 'local');
        $fullPath = Storage::disk('local')->path($path);

        $reader = $this->getSheetReader();
        $analyzer = $this->getAnalyzer();

        $rows = $reader->readSheet($fullPath);
        $templateType = $requestedImportType ?: ($reader->detectTemplateType($fullPath) ?? $reader->detectTemplateTypeFromHeaders($rows['headers']));
        if ($templateType === null) {
            Storage::disk('local')->delete($path);
            throw ValidationException::withMessages([
                'file' => 'لازم الملف يحتوي على هيدرز السيستم المطلوبة. نزّل القالب، انسخ الهيدر على شيتك، وارفعه تاني.',
            ]);
        }
        $headers = $rows['headers'];
        $totalRows = $rows['total_rows'];
        $sampleRows = $rows['sample_rows'];
        $uniqueStates = $reader->collectUniqueLabels($rows['raw_rows'], $headers);
        $uniqueStatusTypePairs = $analyzer->collectUniqueStatusTypePairs($rows['raw_rows'], $headers);

        $suggested = [];
        foreach (self::SYSTEM_FIELDS as $field => $meta) {
            $col = $reader->suggestColumnForField($headers, $field);
            if ($col !== null) {
                $suggested[$field] = $col;
            }
        }
        if ($templateType === 'awb_batch') {
            $suggested = array_filter([
                'order_number' => $reader->suggestColumnForField($headers, 'order_number'),
                'awb'          => $reader->suggestColumnForField($headers, 'awb'),
                'delegate_id'  => $reader->suggestColumnForField($headers, 'delegate_id'),
            ]);
        } elseif ($templateType === 'status_update') {
            $suggested = array_filter([
                'tracking_number'  => in_array('Tracking Number', $headers, true) ? 'Tracking Number' : $reader->suggestColumnForField($headers, 'tracking_number'),
                'picked_up_date'   => in_array('Picked-Up Date', $headers, true) ? 'Picked-Up Date' : $reader->suggestColumnForField($headers, 'picked_up_date'),
                'status_code'      => $reader->suggestColumnForField($headers, 'status_code'),
                'status_label'     => $reader->suggestColumnForField($headers, 'status_label'),
                'bosta_type'       => in_array('Bosta Type', $headers, true) ? 'Bosta Type' : $reader->suggestColumnForField($headers, 'bosta_type'),
                'delivery_state'   => in_array('Delivery State', $headers, true) ? 'Delivery State' : $reader->suggestColumnForField($headers, 'delivery_state'),
                'event_date'       => in_array('Updated at', $headers, true) ? 'Updated at' : (in_array('Delivered at', $headers, true) ? 'Delivered at' : $reader->suggestColumnForField($headers, 'event_date')),
                'exception_reason' => in_array('Latest Exception Reason', $headers, true) ? 'Latest Exception Reason' : $reader->suggestColumnForField($headers, 'exception_reason'),
            ]);
        } elseif ($templateType === 'financial_settlement') {
            $suggested = array_filter([
                'order_id'         => in_array('Order Id', $headers, true) ? 'Order Id' : null,
                'tracking_number'  => in_array('Tracking Number', $headers, true) ? 'Tracking Number' : null,
                'shipping_fees'    => in_array('Shipping Fees', $headers, true) ? 'Shipping Fees' : null,
                'total_fees'       => in_array('Total Fees', $headers, true) ? 'Total Fees' : null,
                'net_value'        => in_array('Net Value', $headers, true) ? 'Net Value' : null,
                'cashout_id'       => in_array('Cash-out ID', $headers, true) ? 'Cash-out ID' : null,
                'payment_status'   => in_array('Payment Status', $headers, true) ? 'Payment Status' : null,
                'completed_at'     => in_array('Completed At', $headers, true) ? 'Completed At' : null,
                'confirmed_at'     => in_array('Confirmed At', $headers, true) ? 'Confirmed At' : null,
                'paid_at'          => in_array('Paid At', $headers, true) ? 'Paid At' : null,
            ]);
        }

        $suggestedStatusMapping = [];
        foreach ($uniqueStates as $state) {
            $suggestedStatusMapping[$state] = $this->guessSystemStatus($state);
        }
        foreach ($uniqueStatusTypePairs as $pair) {
            $suggestedStatusMapping[$pair['mapping_key']] = $pair['suggested_status'];
        }

        Storage::disk('local')->delete($path);

        return [
            'columns'                  => $headers,
            'total_rows'               => $totalRows,
            'suggested_mapping'        => $suggested,
            'unique_states'            => $uniqueStates,
            'unique_status_type_pairs' => $uniqueStatusTypePairs,
            'suggested_status_mapping' => $suggestedStatusMapping,
            'system_fields'            => self::SYSTEM_FIELDS,
            'order_statuses'           => self::ORDER_STATUSES,
            'sample_rows'              => $sampleRows,
            'providers'                => $this->providers->listForUi(),
            'template_type'            => $templateType,
        ];
    }

    public function previewImport(array $data): array
    {
        $file = $data['file'];
        $path = $file->store('shipping-imports/temp', 'local');
        $fullPath = Storage::disk('local')->path($path);

        try {
            return $this->getAnalyzer()->buildPreview($fullPath, $data);
        } finally {
            Storage::disk('local')->delete($path);
        }
    }

    public function executeImport(array $data, User $user): ShippingImport
    {
        $file            = $data['file'];
        $columnMapping   = $data['column_mapping'];
        $statusMapping   = $data['status_mapping'] ?? [];
        $trackingType    = $data['tracking_column_type'] ?? 'bosta_tracking';
        $providerKey     = $data['provider_key'] ?? $this->guessProviderKeyFromCompany($data['shipping_company'] ?? null);
        $importType      = $data['import_type'] ?? 'status_update';
        $force           = (bool) ($data['force_unsafe'] ?? false);

        $path = $file->store('shipping-imports', 'local');
        $fullPath = Storage::disk('local')->path($path);

        $import = ShippingImport::create([
            'original_filename'    => $file->getClientOriginalName(),
            'file_path'            => $path,
            'shipping_company'     => $data['shipping_company'] ?? null,
            'provider_key'         => $providerKey,
            'import_type'          => $importType,
            'column_mapping'       => $columnMapping,
            'status_mapping'       => $statusMapping,
            'tracking_column_type' => $trackingType,
            'force_unsafe'         => $force,
            'status'               => 'processing',
            'notes'                => $data['notes'] ?? null,
            'created_by'           => $user->id,
        ]);

        try {
            $preview = $this->getAnalyzer()->buildPreview($fullPath, [
                'column_mapping'       => $columnMapping,
                'status_mapping'       => $statusMapping,
                'tracking_column_type' => $trackingType,
                'provider_key'         => $providerKey,
                'import_type'          => $importType,
                'shipping_company_id'  => $data['shipping_company_id'] ?? null,
            ]);

            $totalRows = $preview['summary']['total'];
            $import->update(['total_rows' => $totalRows]);

            $success = $skipped = $failed = $warning = 0;

            foreach ($preview['rows'] as $rowAnalysis) {
                $outcome = $this->getApplier()->applyRow($import, $rowAnalysis, $force, $providerKey, $user);
                match ($outcome) {
                    'success' => $success++,
                    'warning' => $warning++,
                    'skipped' => $skipped++,
                    default   => $failed++,
                };
            }

            $import->update([
                'status'        => 'completed',
                'success_rows'  => $success + $warning,
                'warning_rows'  => $warning,
                'skipped_rows'  => $skipped,
                'failed_rows'   => $failed,
            ]);
        } catch (\Throwable $e) {
            $import->update(['status' => 'failed', 'notes' => $e->getMessage()]);
            Log::error('ShippingImport failed', ['import_id' => $import->id, 'error' => $e->getMessage()]);
        }

        return $import->fresh();
    }

    public function revertImport(ShippingImport $import, User $user): void
    {
        if (! $import->canBeReverted()) {
            throw new \RuntimeException('هذا الاستيراد لا يمكن التراجع عنه.');
        }

        DB::transaction(function () use ($import, $user) {
            $logs = $import->logs()
                ->whereIn('result', ['success', 'warning'])
                ->where('reverted', false)
                ->get();

            foreach ($logs as $log) {
                try {
                    $this->getReverter()->revertLog($log, $user);
                    $log->update(['reverted' => true, 'reverted_at' => now()]);
                } catch (\Throwable $e) {
                    Log::error('Revert failed for log', ['log_id' => $log->id, 'error' => $e->getMessage()]);
                }
            }

            $import->update([
                'status'      => 'reverted',
                'reverted_at' => now(),
                'reverted_by' => $user->id,
            ]);
        });
    }

    // ─────────────────────────────────────────────────────────────
    // Preview / row analysis (no writes)
    // ─────────────────────────────────────────────────────────────

    private function buildPreview(string $fullPath, array $data): array
    {
        return $this->getAnalyzer()->buildPreview($fullPath, $data);
    }

    private function analyzeRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $statusMapping,
        string $trackingType,
        string $providerKey,
        $mapper,
        array $seenInSheet,
        array $preloadedData = [],
    ): array {
        return $this->getAnalyzer()->analyzeRow($row, $rowNumber, $columnMapping, $statusMapping, $trackingType, $providerKey, $mapper, $seenInSheet, $preloadedData);
    }

    private function analyzeFinancialSettlementRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $seenInSheet,
        array $preloadedData = [],
    ): array {
        return $this->getAnalyzer()->analyzeFinancialSettlementRow($row, $rowNumber, $columnMapping, $seenInSheet, $preloadedData);
    }

    private function analyzeAwbBatchRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $seenInSheet,
        array $preloadedData = [],
        $shippingCompanyId = null,
    ): array {
        return $this->getAnalyzer()->analyzeAwbBatchRow($row, $rowNumber, $columnMapping, $seenInSheet, $preloadedData, $shippingCompanyId);
    }

    private function applyRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $force,
        string $providerKey,
        User $user,
    ): string {
        return $this->getApplier()->applyRow($import, $rowAnalysis, $force, $providerKey, $user);
    }

    private function applyAwbBatchRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $isWarning,
        User $user,
    ): string {
        return $this->getApplier()->applyAwbBatchRow($import, $rowAnalysis, $isWarning, $user);
    }

    private function applyFinancialSettlementRow(
        ShippingImport $import,
        array $rowAnalysis,
        bool $isWarning,
        User $user,
    ): string {
        return $this->getApplier()->applyFinancialSettlementRow($import, $rowAnalysis, $isWarning, $user);
    }

    private function revertLog(ShippingImportLog $log, User $user): void
    {
        $this->getReverter()->revertLog($log, $user);
    }

    private function resolveShippingCost(?string $governorate, ?int $companyId, ?int $delegateId): float
    {
        return $this->getApplier()->resolveShippingCost($governorate, $companyId, $delegateId);
    }

    private function readSheet(string $fullPath): array
    {
        return $this->getSheetReader()->readSheet($fullPath);
    }

    private function assertTemplate(string $fullPath, string $expectedMarker, string $expectedVersion, string $message): void
    {
        $this->getSheetReader()->assertTemplate($fullPath, $expectedMarker, $expectedVersion, $message);
    }

    private function detectTemplateType(string $fullPath): ?string
    {
        return $this->getSheetReader()->detectTemplateType($fullPath);
    }

    private function detectTemplateTypeFromHeaders(array $headers): ?string
    {
        return $this->getSheetReader()->detectTemplateTypeFromHeaders($headers);
    }

    private function validateHeaderMapping(array $columnMapping, string $importType): void
    {
        $this->getSheetReader()->validateHeaderMapping($columnMapping, $importType);
    }

    private function collectUniqueLabels(array $rawRows, array $headers): array
    {
        return $this->getSheetReader()->collectUniqueLabels($rawRows, $headers);
    }

    private function extractTracking(array $row, array $columnMapping): string
    {
        return $this->getSheetReader()->extractTracking($row, $columnMapping);
    }

    private function extractSettlementLookup(array $row, array $columnMapping): string
    {
        return $this->getSheetReader()->extractSettlementLookup($row, $columnMapping);
    }

    private function cleanIdentifier(mixed $value): string
    {
        return $this->getSheetReader()->cleanIdentifier($value);
    }

    private function resolveShipmentForSettlement(string $lookup): ?Shipment
    {
        return $this->getSheetReader()->resolveShipmentForSettlement($lookup);
    }

    private function extractFinancialRecord(array $row, array $columnMapping, string $lookup): array
    {
        return $this->getSheetReader()->extractFinancialRecord($row, $columnMapping, $lookup);
    }

    private function extractValue(array $row, array $columnMapping, string $field): ?string
    {
        return $this->getSheetReader()->extractValue($row, $columnMapping, $field);
    }

    private function extractDecimal(array $row, array $columnMapping, string $field): ?float
    {
        return $this->getSheetReader()->extractDecimal($row, $columnMapping, $field);
    }

    private function extractDate(array $row, array $columnMapping, string $field): ?string
    {
        return $this->getSheetReader()->extractDate($row, $columnMapping, $field);
    }

    private function parseEventDate(array $row, array $columnMapping): ?Carbon
    {
        return $this->parseDateTimeField($row, $columnMapping, 'event_date');
    }

    private function parseDateTimeField(array $row, array $columnMapping, string $field): ?Carbon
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

    private function suggestColumnForField(array $headers, string $field): ?string
    {
        $hints = self::COLUMN_HINTS[$field] ?? [];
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

    private function guessSystemStatus(string $excelState): string
    {
        return $this->getStatusMapper()->guessSystemStatus($excelState);
    }

    private function guessProviderKeyFromCompany(?string $name): string
    {
        return $this->getStatusMapper()->guessProviderKeyFromCompany($name);
    }

    public function collectUniqueStatusTypePairs(array $rawRows, array $headers): array
    {
        $stateColumn = $this->suggestColumnForField($headers, 'delivery_state')
            ?? $this->suggestColumnForField($headers, 'status_label')
            ?? $this->suggestColumnForField($headers, 'status_code');
        $typeColumn = in_array('Type', $headers, true)
            ? 'Type'
            : (in_array('Bosta Type', $headers, true) ? 'Bosta Type' : $this->suggestColumnForField($headers, 'bosta_type'));

        if (! $stateColumn || ! $typeColumn) {
            return [];
        }

        $pairs = [];
        foreach ($rawRows as $row) {
            $state = trim((string) ($row[$stateColumn] ?? ''));
            $type = trim((string) ($row[$typeColumn] ?? ''));
            if ($state === '' || $type === '') {
                continue;
            }

            $normalizedType = BostaService::normalizeBostaType($type);
            $key = 'bosta_type:' . $type . '|state:' . $state;
            if (! isset($pairs[$key])) {
                $pairs[$key] = [
                    'state' => $state,
                    'bosta_type' => $type,
                    'normalized_type' => $normalizedType,
                    'mapping_key' => $key,
                    'suggested_status' => $this->guessBostaPairStatus($state, $normalizedType ?? $type),
                    'count' => 0,
                ];
            }
            $pairs[$key]['count']++;
        }

        $pairs = array_values($pairs);
        
        $typeSort = function($t) {
            return match (BostaService::normalizeBostaType($t) ?? strtoupper($t)) {
                BostaService::TYPE_SEND => 10,
                BostaService::TYPE_EXCHANGE_FORWARD => 20,
                BostaService::TYPE_EXCHANGE_RETURN => 30,
                BostaService::TYPE_EXCHANGE => 40,
                BostaService::TYPE_CUSTOMER_RETURN_PICKUP => 50,
                BostaService::TYPE_RTO => 60,
                BostaService::TYPE_PICK_AND_CHOOSE => 70,
                default => 90,
            };
        };

        $stateSort = function($s) {
            $label = mb_strtolower(trim($s));
            $label = preg_replace('/\s+/u', ' ', $label) ?? $label;
            return match (true) {
                in_array($label, ['created', 'new', 'pickup requested'], true) => 10,
                str_contains($label, 'received at warehouse') || str_contains($label, 'ready to dispatch') => 20,
                str_contains($label, 'in transit') || str_contains($label, 'picked up') || str_contains($label, 'heading') => 30,
                str_contains($label, 'out for delivery') => 40,
                str_contains($label, 'exception') || str_contains($label, 'ndr') || str_contains($label, 'on hold') || str_contains($label, 'awaiting') => 50,
                str_contains($label, 'delivered') || str_contains($label, 'successful') => 60,
                str_contains($label, 'exchanged') || str_contains($label, 'returned') => 70,
                str_contains($label, 'not found') => 90,
                default => 80,
            };
        };

        usort($pairs, fn (array $a, array $b) => [
            $typeSort($a['bosta_type']),
            $a['bosta_type'],
            $stateSort($a['state']),
            $a['state'],
        ] <=> [
            $typeSort($b['bosta_type']),
            $b['bosta_type'],
            $stateSort($b['state']),
            $b['state'],
        ]);

        return $pairs;
    }

    private function guessBostaPairStatus(string $statusLabel, string $bostaType): string
    {
        return $this->getStatusMapper()->guessBostaPairStatus($statusLabel, $bostaType);
    }
}
