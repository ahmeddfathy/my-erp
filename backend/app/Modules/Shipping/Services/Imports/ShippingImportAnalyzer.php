<?php

namespace App\Modules\Shipping\Services\Imports;

use App\Modules\OrdersOperations\Models\Order;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\BostaService;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Support\Facades\Log;

class ShippingImportAnalyzer
{
    private ShippingImportService $service;

    public function __construct(ShippingImportService $service)
    {
        $this->service = $service;
    }

    public function buildPreview(string $fullPath, array $data): array
    {
        $columnMapping = $data['column_mapping'] ?? [];
        $statusMapping = $data['status_mapping'] ?? [];
        $trackingType  = $data['tracking_column_type'] ?? 'bosta_tracking';
        $providerKey   = $data['provider_key'] ?? $this->service->getStatusMapper()->guessProviderKeyFromCompany($data['shipping_company'] ?? null);
        $importType    = $data['import_type'] ?? 'status_update';
        $mapper = $this->service->getProviders()->get($providerKey);
        
        $reader = $this->service->getSheetReader();
        $rows   = $reader->readSheet($fullPath);
        $reader->validateHeaderMapping($columnMapping, $importType);

        // Track duplicates inside the sheet itself.
        $seenInSheet = [];
        $allTrackings = [];
        foreach ($rows['raw_rows'] as $i => $row) {
            $tracking = $importType === 'awb_batch'
                ? $reader->cleanIdentifier($reader->extractValue($row, $columnMapping, 'order_number'))
                : ($importType === 'financial_settlement'
                ? $reader->extractSettlementLookup($row, $columnMapping)
                : $reader->extractTracking($row, $columnMapping));
            if ($tracking === '') {
                continue;
            }
            $seenInSheet[$tracking] = ($seenInSheet[$tracking] ?? 0) + 1;
            $allTrackings[] = $tracking;
        }

        $allTrackings = array_unique($allTrackings);
        
        $preloadedData = [];
        if (!empty($allTrackings)) {
            if ($importType === 'awb_batch') {
                $orders = Order::withoutGlobalScopes()
                    ->whereIn('order_number', $allTrackings)
                    ->with('shipment')
                    ->get();
                foreach ($orders as $order) {
                    $preloadedData[$order->order_number] = $order;
                }
            } elseif ($importType === 'financial_settlement') {
                $shipments = Shipment::with(['order' => fn($q) => $q->withoutGlobalScopes()])
                    ->where(function ($q) use ($allTrackings) {
                        $q->whereIn('bosta_tracking_number', $allTrackings)
                          ->orWhereIn('waybill_number', $allTrackings)
                          ->orWhereHas('order', function ($oq) use ($allTrackings) {
                              $oq->withoutGlobalScopes()->whereIn('order_number', $allTrackings);
                          });
                    })->get();
                foreach ($shipments as $shipment) {
                    if ($shipment->bosta_tracking_number) $preloadedData[$shipment->bosta_tracking_number] = $shipment;
                    if ($shipment->waybill_number) $preloadedData[$shipment->waybill_number] = $shipment;
                    if ($shipment->order) {
                        $preloadedData[$shipment->order->order_number] = $shipment;
                    }
                }
            } else {
                $query = Shipment::query()->with(['order' => fn($q) => $q->withoutGlobalScopes()]);
                if ($trackingType === 'waybill') {
                    $query->whereIn('waybill_number', $allTrackings);
                } else {
                    $query->where(function ($q) use ($allTrackings) {
                        $q->whereIn('bosta_tracking_number', $allTrackings)
                          ->orWhereIn('waybill_number', $allTrackings);
                    });
                }
                $shipments = $query->get();
                foreach ($shipments as $shipment) {
                    if ($shipment->bosta_tracking_number) $preloadedData[$shipment->bosta_tracking_number][] = $shipment;
                    if ($shipment->waybill_number) $preloadedData[$shipment->waybill_number][] = $shipment;
                }
            }
        }

        $rowAnalyses = [];
        $safeCount = $warningCount = $failedCount = $skippedCount = $duplicateCount = 0;

        foreach ($rows['raw_rows'] as $idx => $row) {
            $rowNumber = $idx + 1; // human-friendly (1-based, excluding header)
            $analysis = $importType === 'awb_batch'
                ? $this->analyzeAwbBatchRow($row, $rowNumber, $columnMapping, $seenInSheet, $preloadedData, $data['shipping_company_id'] ?? null)
                : ($importType === 'financial_settlement'
                ? $this->analyzeFinancialSettlementRow($row, $rowNumber, $columnMapping, $seenInSheet, $preloadedData)
                : $this->analyzeRow(
                    row: $row,
                    rowNumber: $rowNumber,
                    columnMapping: $columnMapping,
                    statusMapping: $statusMapping,
                    trackingType: $trackingType,
                    providerKey: $providerKey,
                    mapper: $mapper,
                    seenInSheet: $seenInSheet,
                    preloadedData: $preloadedData,
                ));

            $rowAnalyses[] = $analysis;
            switch ($analysis['outcome']) {
                case 'success': $safeCount++;       break;
                case 'warning': $warningCount++;    break;
                case 'failed':  $failedCount++;     break;
                case 'skipped': $skippedCount++;    break;
            }
            if (! empty($analysis['is_sheet_duplicate'])) {
                $duplicateCount++;
            }
        }

        return [
            'summary' => [
                'total'      => count($rowAnalyses),
                'safe'       => $safeCount,
                'warning'    => $warningCount,
                'failed'     => $failedCount,
                'skipped'    => $skippedCount,
                'duplicates' => $duplicateCount,
                'provider'   => [
                    'key'  => $mapper->key(),
                    'name' => $mapper->name(),
                ],
                'import_type' => $importType,
            ],
            'rows'         => $rowAnalyses,
            'has_blocking' => $failedCount > 0,
            'has_warnings' => $warningCount > 0,
        ];
    }

    /**
     * @param  array<string,mixed>  $row
     * @param  array<string,string>  $columnMapping
     * @param  array<string,string>  $statusMapping
     * @param  array<string,int>    $seenInSheet  tracking → count in sheet
     * @return array<string,mixed>
     */
    public function analyzeRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $statusMapping,
        string $trackingType,
        string $providerKey,
        \App\Modules\Shipping\Services\Providers\ShippingProviderMapperContract $mapper,
        array $seenInSheet,
        array $preloadedData = [],
    ): array {
        $reader = $this->service->getSheetReader();
        $tracking = $reader->extractTracking($row, $columnMapping);

        $base = [
            'row_number'      => $rowNumber,
            'tracking_number' => $tracking,
            'outcome'         => 'failed',
            'warnings'        => [],
            'failure_reason'  => null,
            'shipment_id'     => null,
            'order_id'        => null,
            'old'             => [],
            'new'             => [],
            'mapped_status'   => null,
            'is_sheet_duplicate' => false,
            'confidence'      => null,
        ];

        if ($tracking === '') {
            $base['failure_reason'] = 'رقم التتبع فارغ';
            return $base;
        }

        if (($seenInSheet[$tracking] ?? 0) > 1) {
            $base['is_sheet_duplicate'] = true;
        }

        // Resolve shipment(s).
        $matchingShipments = $preloadedData[$tracking] ?? [];
        if (empty($matchingShipments)) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'شحنة غير موجودة في النظام';
            return $base;
        }
        if (count($matchingShipments) > 1) {
            $base['failure_reason'] = 'رقم التتبع يطابق ' . count($matchingShipments) . ' شحنات — وضّح رقم البوليصة أو كود التتبع.';
            return $base;
        }

        $shipment = $matchingShipments[0];
        $order = $shipment->order;

        $base['shipment_id'] = $shipment->id;
        $base['order_id'] = $order?->id;

        // Sheet duplicate inside the same import → fail the second occurrence.
        if (! empty($base['is_sheet_duplicate'])) {
            $base['outcome']        = 'failed';
            $base['failure_reason'] = 'رقم التتبع مكرر في الشيت';
            return $base;
        }

        // Status mapping
        $statusCode  = $reader->extractValue($row, $columnMapping, 'status_code');
        $statusLabel = $reader->extractValue($row, $columnMapping, 'status_label')
            ?? $reader->extractValue($row, $columnMapping, 'delivery_state');

        if ($statusCode === null && $statusLabel !== null && is_numeric($statusLabel)) {
            $statusCode = $statusLabel;
        }
        if ($statusCode !== null && ! is_numeric($statusCode) && $statusLabel === null) {
            $statusLabel = $statusCode;
            $statusCode = null;
        }

        $bostaTypeRaw = $reader->extractValue($row, $columnMapping, 'bosta_type');
        $normalizedBostaType = null;
        $typeForPairMappingCandidates = [];
        $rawTypeForPairMapping = $bostaTypeRaw !== null ? trim((string) $bostaTypeRaw) : '';
        if ($rawTypeForPairMapping !== '') {
            $typeForPairMappingCandidates[] = $rawTypeForPairMapping;
        }
        $typeWarnings = [];
        if ($mapper->key() === 'bosta') {
            $normalizedBostaType = BostaService::normalizeBostaType($bostaTypeRaw ?? $shipment->bosta_type);
            if ($normalizedBostaType !== null) {
                $typeForPairMappingCandidates[] = $normalizedBostaType;
            }
            if ($bostaTypeRaw !== null && $normalizedBostaType === null) {
                $typeWarnings[] = 'Bosta Type غير معروف؛ استخدم SEND أو EXCHANGE_return أو EXCHANGE_forward أو CUSTOMER_RETURN_PICKUP أو RTO أو PICK_AND_CHOOSE.';
            }
        }

        $effectiveStatusMapping = $statusMapping;
        if ($normalizedBostaType !== null) {
            $effectiveStatusMapping['__bosta_type'] = $normalizedBostaType;
        }
        foreach (array_values(array_unique($typeForPairMappingCandidates)) as $typeForPairMapping) {
            if ($statusLabel !== null && $statusLabel !== '') {
                $pairKey = 'bosta_type:' . $typeForPairMapping . '|state:' . $statusLabel;
                if (isset($statusMapping[$pairKey])) {
                    $effectiveStatusMapping[$statusLabel] = $statusMapping[$pairKey];
                    break;
                }
            }
        }

        $mapped = ($statusCode !== null || $statusLabel !== null)
            ? $mapper->mapStatus($statusCode, $statusLabel, $effectiveStatusMapping)
            : null;

        $base['mapped_status'] = $mapped?->toArray();
        if ($mapped !== null) {
            $base['confidence'] = $mapped->confidence;
        }

        // Event date for transition guard
        $eventAt = $reader->parseEventDate($row, $columnMapping);

        // Build proposed shipment + order changes
        $shipmentChanges = [];
        $orderChangeTo = null;
        $rowWarnings = $typeWarnings;

        // Bosta-only INT column: only write when the active mapper supports it AND we got a numeric code.
        if ($mapper->supportsBostaStateColumn() && $mapped?->rawCode !== null) {
            $shipmentChanges['bosta_state'] = $mapped->rawCode;
        }

        // Provider-agnostic columns (always safe to write).
        $shipmentChanges['provider_name']         = $mapper->key();
        if ($statusCode !== null && $statusCode !== '') {
            $shipmentChanges['provider_status_code'] = (string) $statusCode;
        }
        if ($statusLabel !== null && $statusLabel !== '') {
            $shipmentChanges['provider_status_label'] = $statusLabel;
        }
        if ($eventAt !== null) {
            $shipmentChanges['provider_event_at'] = $eventAt;
        }
        $pickedUpAt = $reader->parseDateTimeField($row, $columnMapping, 'picked_up_date');
        if ($pickedUpAt !== null) {
            $shipmentChanges['shipped_at'] = $pickedUpAt;
        }

        // Mirror status onto shipment
        if ($mapped !== null && $mapped->shipmentStatus !== null) {
            $shipmentChanges['status'] = $mapped->shipmentStatus;
            if ($mapped->shipmentStatus === 'delivered') {
                $shipmentChanges['delivered_at'] = $eventAt ?? now();
            }
        }

        // Other free-text/numeric fields
        $exception = $reader->extractValue($row, $columnMapping, 'exception_reason');
        if ($exception !== null && $exception !== '') {
            $shipmentChanges['bosta_exception_reason'] = (string) $exception;
        }
        $attempts = $reader->extractValue($row, $columnMapping, 'attempts');
        if ($attempts !== null && $attempts !== '') {
            $shipmentChanges['bosta_attempts'] = (int) $attempts;
        }

        // Order status proposal
        if ($mapped !== null && $mapped->orderStatus !== null && $order !== null) {
            $orderChangeTo = $mapped->orderStatus;
            $isReturnFlow = in_array($order->current_status, ['return_requested', 'return_completed', 'returned', 'refunded'], true);
            $isExchangeOrder = ($order->source === 'exchange' || str_starts_with($order->order_number, 'EXC-') || $order->exchangeSource()->exists());

            if ($orderChangeTo === 'delivered') {
                if ($isReturnFlow) {
                    $orderChangeTo = 'return_completed';
                } elseif ($isExchangeOrder) {
                    $orderChangeTo = 'exchanged';
                }
            } elseif (($orderChangeTo === 'shipped' || $orderChangeTo === 'out_for_delivery') && $isReturnFlow) {
                $orderChangeTo = null;
            }

            $orderEval = $this->service->getOrderStatusUpdater()->evaluate($order, $orderChangeTo, $eventAt);
            if (! $orderEval['allowed']) {
                $rowWarnings = array_merge($rowWarnings, $orderEval['blocking']);
            }
            $rowWarnings = array_merge($rowWarnings, $orderEval['warnings']);
        } elseif ($mapped !== null && $mapped->confidence === 'unknown' && ($statusLabel !== null || $statusCode !== null)) {
            $rowWarnings[] = 'لم يتم التعرف على حالة الشيت — أضف mapping يدوي.';
        }

        // External shipments without a linked order (e.g. imported from Bosta only)
        if ($order === null && $orderChangeTo !== null) {
            $rowWarnings[] = 'الشحنة غير مرتبطة بأوردر — تغيير حالة الأوردر سيتم تجاهله.';
            $orderChangeTo = null;
        }

        $old = [
            'shipment_status'                 => $shipment->status,
            'shipment_bosta_state'            => $shipment->bosta_state,
            'shipment_bosta_cod'              => $shipment->bosta_cod,
            'shipment_bosta_attempts'         => $shipment->bosta_attempts,
            'shipment_bosta_exception_reason' => $shipment->bosta_exception_reason,
            'shipment_actual_cost'            => $shipment->actual_cost,
            'shipment_delivered_at'           => $shipment->delivered_at?->toIso8601String(),
            'shipment_shipped_at'             => $shipment->shipped_at?->toIso8601String(),
            'shipment_provider_name'          => $shipment->provider_name,
            'shipment_provider_status_code'   => $shipment->provider_status_code,
            'shipment_provider_status_label'  => $shipment->provider_status_label,
            'shipment_provider_event_at'      => $shipment->provider_event_at?->toIso8601String(),
            'order_status'                    => $order?->current_status,
            'order_updated_at'                => $order?->updated_at?->toIso8601String(),
        ];

        $new = [
            'shipment' => $shipmentChanges,
            'order'    => $orderChangeTo !== null ? ['current_status' => $orderChangeTo] : [],
        ];

        $base['old'] = $old;
        $base['new'] = $new;
        $base['warnings'] = $rowWarnings;

        // Decide outcome
        if (empty($shipmentChanges) && $orderChangeTo === null) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'لا توجد تغييرات';
            return $base;
        }

        if (count($rowWarnings) === 0) {
            $base['outcome'] = 'success';
        } else {
            $base['outcome'] = 'warning';
        }

        return $base;
    }

    public function analyzeFinancialSettlementRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $seenInSheet,
        array $preloadedData = [],
    ): array {
        $reader = $this->service->getSheetReader();
        $lookup = $reader->extractSettlementLookup($row, $columnMapping);

        $base = [
            'row_number'      => $rowNumber,
            'tracking_number' => $lookup,
            'outcome'         => 'failed',
            'warnings'        => [],
            'failure_reason'  => null,
            'shipment_id'     => null,
            'order_id'        => null,
            'old'             => [],
            'new'             => [],
            'mapped_status'   => null,
            'is_sheet_duplicate' => false,
            'confidence'      => 'financial',
            'import_type'     => 'financial_settlement',
        ];

        if ($lookup === '') {
            $base['failure_reason'] = 'Order_Id / رقم التتبع فارغ';
            return $base;
        }

        if (($seenInSheet[$lookup] ?? 0) > 1) {
            $base['is_sheet_duplicate'] = true;
            $base['failure_reason'] = 'Order_Id مكرر في الشيت';
            return $base;
        }

        $shipment = $preloadedData[$lookup] ?? null;
        if (! $shipment) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'لم يتم العثور على شحنة/أوردر يطابق Order_Id';
            return $base;
        }

        $order = $shipment->order;
        if (! $order) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'الشحنة غير مرتبطة بأوردر محلي';
            return $base;
        }

        $record = $reader->extractFinancialRecord($row, $columnMapping, $lookup);
        if ($record['cod'] === null) {
            $record['cod'] = (float) ($order->remaining_amount ?? $order->total_amount ?? $shipment->bosta_cod ?? 0);
        }
        $missing = [];
        foreach (['total_fees', 'net_value'] as $required) {
            if ($record[$required] === null || $record[$required] === '') {
                $missing[] = $required;
            }
        }
        if ($missing) {
            $base['failure_reason'] = 'أعمدة مالية ناقصة: ' . implode(', ', $missing);
            return $base;
        }

        $base['shipment_id'] = $shipment->id;
        $base['order_id'] = $order->id;
        $base['old'] = [
            'shipment_actual_cost' => $shipment->actual_cost,
            'shipment_bosta_cod' => $shipment->bosta_cod,
            'shipment_bosta_shipping_fees' => $shipment->bosta_shipping_fees,
            'shipment_bosta_vat' => $shipment->bosta_vat,
            'shipment_bosta_opening_package_fees' => $shipment->bosta_opening_package_fees,
            'shipment_bosta_total_fees' => $shipment->bosta_total_fees,
            'shipment_bosta_cashout_id' => $shipment->bosta_cashout_id,
            'shipment_bosta_net_value' => $shipment->bosta_net_value,
            'shipment_bosta_payment_status' => $shipment->bosta_payment_status,
            'shipment_bosta_completed_at' => $shipment->bosta_completed_at?->toDateTimeString(),
            'shipment_bosta_confirmed_at' => $shipment->bosta_confirmed_at?->toDateTimeString(),
            'shipment_bosta_paid_at' => $shipment->bosta_paid_at?->toDateTimeString(),
            'shipment_bosta_financial_status' => $shipment->bosta_financial_status,
            'shipment_bosta_financial_payload' => $shipment->bosta_financial_payload,
            'shipment_bosta_financial_reconciled_at' => $shipment->bosta_financial_reconciled_at?->toDateTimeString(),
            'order_status' => $order->current_status,
            'collection_exists' => $order->collection()->exists(),
        ];
        $base['new'] = [
            'financial_record' => $record,
            'shipment' => [
                'bosta_cod' => (float) $record['cod'],
                'bosta_shipping_fees' => (float) $record['shipping_fees'],
                'bosta_vat' => (float) $record['vat'],
                'bosta_opening_package_fees' => (float) $record['opening_package_fees'],
                'bosta_total_fees' => (float) $record['total_fees'],
                'bosta_net_value' => (float) $record['net_value'],
                'bosta_cashout_id' => $record['cashout_id'] ?: null,
                'bosta_payment_status' => $record['payment_status'],
                'bosta_completed_at' => $record['completed_at'],
                'bosta_confirmed_at' => $record['confirmed_at'],
                'bosta_paid_at' => $record['paid_at'],
            ],
            'order' => [],
        ];

        if (! in_array($order->current_status, ['delivered', 'returned', 'return_completed', 'exchange_completed'], true)) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'الأوردر ليس في حالة نهائية/مسلمة؛ تم تخطيه وسيظهر في تفاصيل الاستيراد.';
            return $base;
        }

        $base['outcome'] = 'success';

        return $base;
    }

    public function analyzeAwbBatchRow(
        array $row,
        int $rowNumber,
        array $columnMapping,
        array $seenInSheet,
        array $preloadedData = [],
        $shippingCompanyId = null,
    ): array {
        $reader = $this->service->getSheetReader();
        $orderNumber = $reader->cleanIdentifier($reader->extractValue($row, $columnMapping, 'order_number'));
        $awb = $reader->cleanIdentifier($reader->extractValue($row, $columnMapping, 'awb'));
        $delegateId = trim((string) ($reader->extractValue($row, $columnMapping, 'delegate_id') ?? ''));

        $base = [
            'row_number' => $rowNumber,
            'tracking_number' => $orderNumber,
            'outcome' => 'failed',
            'warnings' => [],
            'failure_reason' => null,
            'shipment_id' => null,
            'order_id' => null,
            'old' => [],
            'new' => [],
            'mapped_status' => null,
            'is_sheet_duplicate' => false,
            'confidence' => 'awb_batch',
            'import_type' => 'awb_batch',
        ];

        if ($orderNumber === '' || $awb === '') {
            $base['failure_reason'] = 'order_number or awb is empty';
            return $base;
        }

        if (($seenInSheet[$orderNumber] ?? 0) > 1) {
            $base['is_sheet_duplicate'] = true;
            $base['failure_reason'] = 'Duplicate order number in sheet';
            return $base;
        }

        $order = $preloadedData[$orderNumber] ?? null;
        if (! $order) {
            $base['outcome'] = 'skipped';
            $base['failure_reason'] = 'Order not found';
            return $base;
        }

        $shipment = $order->shipment_id ? Shipment::find($order->shipment_id) : null;
        if ($shipment && $shipment->isBostaManaged()) {
            $base['failure_reason'] = 'Integrated Bosta shipment AWB cannot be replaced';
            return $base;
        }

        $base['shipment_id'] = $shipment?->id;
        $base['order_id'] = $order->id;
        $base['old'] = [
            'shipment_id' => $shipment?->id,
            'waybill_number' => $shipment?->waybill_number,
            'external_waybill' => $shipment?->external_waybill,
            'shipping_company_id' => $shipment?->shipping_company_id ?? $order->shipping_company_id,
            'delegate_id' => $shipment?->delegate_id ?? $order->delegate_id,
            'shipping_cost' => $shipment?->shipping_cost,
            'order_status' => $order->current_status,
            'order_shipment_id' => $order->shipment_id,
        ];
        $base['new'] = [
            'shipment' => [
                'waybill_number' => $awb,
                'external_waybill' => $awb,
                'shipping_company_id' => $shippingCompanyId ?: ($shipment?->shipping_company_id ?? $order->shipping_company_id),
                'delegate_id' => $delegateId !== '' ? (int) $delegateId : null,
            ],
            'order' => [
                'shipment_id' => $shipment?->id,
                'current_status' => 'shipment_created',
            ],
            'database_fields' => [
                'shipments.waybill_number',
                'shipments.external_waybill',
                'shipments.shipping_company_id',
                'shipments.delegate_id',
                'orders.shipment_id',
                'orders.current_status',
            ],
        ];
        $base['outcome'] = 'success';

        return $base;
    }

    public function collectUniqueStatusTypePairs(array $rawRows, array $headers): array
    {
        $reader = $this->service->getSheetReader();
        $stateColumn = $reader->suggestColumnForField($headers, 'delivery_state')
            ?? $reader->suggestColumnForField($headers, 'status_label')
            ?? $reader->suggestColumnForField($headers, 'status_code');
        $typeColumn = in_array('Type', $headers, true)
            ? 'Type'
            : (in_array('Bosta Type', $headers, true) ? 'Bosta Type' : $reader->suggestColumnForField($headers, 'bosta_type'));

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
                    'suggested_status' => $this->service->getStatusMapper()->guessBostaPairStatus($state, $normalizedType ?? $type),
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
}
