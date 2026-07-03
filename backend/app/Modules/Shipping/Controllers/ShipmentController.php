<?php

namespace App\Modules\Shipping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Exports\BostaReadyOrdersExport;
use App\Modules\Shipping\Exports\ShipmentsExport;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Requests\StoreShipmentRequest;
use App\Modules\Shipping\Resources\ShipmentResource;
use App\Modules\Shipping\Services\BostaService;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\InventoryWarehouse\Services\WarehouseTaskService;
use App\Events\WarehouseTaskCreatedEvent;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * TASK-10: ShipmentController is now a thin HTTP layer.
 * All business logic has been moved to ShippingService.
 */
class ShipmentController extends Controller
{
    public function __construct(private readonly ShippingService $shippingService) {}
    public function index(Request $request)
    {
        $query = Shipment::with([
            'order.items.variant.product',
            'order.items.variant.color',
            'order.items.variant.size',
            'company',
            'delegate',
        ])->latest();

        if ($request->company_id) {
            if ($request->company_id === 'all_companies') {
                $query->whereNotNull('shipping_company_id');
            } else {
                $query->where('shipping_company_id', $request->company_id);
            }
        }

        if ($request->delegate_id) {
            if ($request->delegate_id === 'all_delegates') {
                $query->whereNotNull('delegate_id');
            } else {
                $query->where('delegate_id', $request->delegate_id);
            }
        }

        if ($request->governorate) {
            $query->where('governorate', $request->governorate);
        }

        if ($request->search) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('waybill_number', 'like', "%{$search}%")
                  ->orWhere('bosta_tracking_number', 'like', "%{$search}%")
                  ->orWhere('external_waybill', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($sub) use ($search) {
                      $sub->where('order_number', 'like', "%{$search}%")
                          ->orWhere('customer_name', 'like', "%{$search}%")
                          ->orWhere('customer_phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Clone query for stats calculation before applying shipment_type or status filters
        $statsQuery = clone $query;
        $returnTypeValues = BostaService::returnPickupTypeValues();
        $exchangeTypeValues = [
            BostaService::TYPE_EXCHANGE,
            BostaService::TYPE_EXCHANGE_FORWARD,
            BostaService::TYPE_EXCHANGE_RETURN,
            'EXCHANGE',
            'EXCHANGE_FORWARD',
            'EXCHANGE_RETURN',
            'EXCHANGE_forward',
            'EXCHANGE_return',
            'exchange',
            'exchange_forward',
            'exchange_return',
            'EXC',
            'EX',
        ];
        $nonStandardTypeValues = array_values(array_unique(array_merge($returnTypeValues, $exchangeTypeValues)));
        
        $returnShipmentScope = function ($q) use ($returnTypeValues) {
            $q->whereIn('bosta_type', $returnTypeValues);
        };
        $exchangeShipmentScope = function ($q) use ($exchangeTypeValues) {
            $q->whereIn('bosta_type', $exchangeTypeValues)
              ->orWhereHas('order', function ($sub) {
                  $sub->where('source', 'exchange')
                      ->orWhere('order_number', 'like', 'EXC-%')
                      ->orWhere('order_number', 'like', 'EX-%');
              });
        };
        $standardShipmentScope = function ($q) use ($nonStandardTypeValues) {
            $q->where(function ($sub) use ($nonStandardTypeValues) {
                $sub->whereNotIn('bosta_type', $nonStandardTypeValues)
                    ->orWhereNull('bosta_type');
            })
            ->where(function ($sub) {
                $sub->whereNull('order_id')
                    ->orWhereHas('order', function ($sub2) {
                        $sub2->where('source', '!=', 'exchange')
                             ->where('order_number', 'not like', 'EXC-%')
                             ->where('order_number', 'not like', 'EX-%');
                    });
            });
        };

        // Apply shipment_type filter to the main table query
        if ($request->shipment_type) {
            $type = $request->shipment_type;
            if ($type === 'return') {
                $query->where($returnShipmentScope);
            } elseif ($type === 'exchange') {
                $query->where($exchangeShipmentScope);
            } elseif ($type === 'standard') {
                $query->where($standardShipmentScope);
            }
        }

        if ($request->status === 'pending_awb') {
            $query->where(function ($q) {
                $q->where('type', 'integrated')
                  ->where(function ($sub) {
                      $sub->whereNull('waybill_number')->orWhere('waybill_number', '');
                  })
                  ->where(function ($sub) {
                      $sub->whereNull('bosta_tracking_number')->orWhere('bosta_tracking_number', '');
                  })
                  ->where(function ($sub) {
                      $sub->whereNull('external_waybill')->orWhere('external_waybill', '');
                  });
            });
        } elseif ($request->status) {
            $query->where('status', $request->status);
            if (
                !$request->shipment_type
                && in_array($request->status, ['delivered', 'returned', 'failed', 'exception'], true)
            ) {
                $query->where($standardShipmentScope);
            }
        }

        $getStatsForQuery = function ($baseQuery) {
            return [
                'total'            => $baseQuery->count(),
                'created'          => (clone $baseQuery)->where('status', 'created')->count(),
                'in_transit'       => (clone $baseQuery)->where('status', 'in_transit')->count(),
                'out_for_delivery' => (clone $baseQuery)->where('status', 'out_for_delivery')->count(),
                'delivered'        => (clone $baseQuery)->where('status', 'delivered')->count(),
                'exception'        => (clone $baseQuery)->where('status', 'exception')->count(),
                'returned_failed'  => (clone $baseQuery)->whereIn('status', ['returned', 'failed'])->count(),
                'pending_awb'      => (clone $baseQuery)->where('type', 'integrated')
                                                         ->where(function($q) {
                                                             $q->whereNull('waybill_number')->orWhere('waybill_number', '');
                                                         })
                                                         ->where(function($q) {
                                                             $q->whereNull('bosta_tracking_number')->orWhere('bosta_tracking_number', '');
                                                         })
                                                         ->where(function($q) {
                                                             $q->whereNull('external_waybill')->orWhere('external_waybill', '');
                                                         })->count(),
            ];
        };

        $allStats = $getStatsForQuery($statsQuery);

        $standardQuery = (clone $statsQuery)->where($standardShipmentScope);
        $standardStats = $getStatsForQuery($standardQuery);

        $exchangeQuery = (clone $statsQuery)->where($exchangeShipmentScope);
        $exchangeStats = $getStatsForQuery($exchangeQuery);

        $returnQuery = (clone $statsQuery)->where($returnShipmentScope);
        $returnStats = $getStatsForQuery($returnQuery);

        $topLevelStats = $allStats;
        if ($request->shipment_type === 'standard') {
            $topLevelStats = $standardStats;
        } elseif ($request->shipment_type === 'exchange') {
            $topLevelStats = $exchangeStats;
        } elseif ($request->shipment_type === 'return') {
            $topLevelStats = $returnStats;
        } else {
            $topLevelStats['delivered'] = $standardStats['delivered'];
            $topLevelStats['exception'] = $standardStats['exception'];
            $topLevelStats['returned_failed'] = $standardStats['returned_failed'];
        }

        $stats = array_merge($topLevelStats, [
            'by_type' => [
                'all'      => $allStats,
                'standard' => $standardStats,
                'exchange' => $exchangeStats,
                'return'   => $returnStats,
            ]
        ]);

        $perPage = (int) $request->input('per_page', 200);
        if ($perPage < 1 || $perPage > 500) {
            $perPage = 200;
        }

        $resourceCollection = ShipmentResource::collection($query->paginate($perPage));
        $resourceCollection->additional(['stats' => $stats]);
        return $resourceCollection;
    }

    /**
     * POST /shipments — Create shipment for a shippable order
     */
    public function store(StoreShipmentRequest $request)
    {
        try {
            $validated = $request->validated();
            if ($request->has('bosta_package_type')) {
                $validated['bosta_package_type'] = $request->input('bosta_package_type');
            }
            $order    = Order::findOrFail($validated['order_id']);
            $shipment = $this->shippingService->createShipment($order, $validated);

            // Auto-create warehouse task (idempotent — won't duplicate)
            $taskService = app(WarehouseTaskService::class);
            $task = $taskService->createForOrder($order->id, auth()->id());

            broadcast(new WarehouseTaskCreatedEvent(
                taskId:       $task->id ?? 0,
                orderId:      $order->id,
                orderNumber:  $order->order_number,
                customerName: $order->customer_name,
                governorate:  $order->governorate ?? '',
            ));

            return response()->json([
                'message'   => 'تم إنشاء الشحنة',
                'shipment'  => new ShipmentResource($shipment),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function show(Shipment $shipment)
    {
        return new ShipmentResource($shipment->load([
            'order.items.variant.product',
            'order.items.variant.color',
            'order.items.variant.size',
            'company',
        ]));
    }

    /**
     * PUT /shipments/{shipment} — Update shipment details (waybill number, notes)
     */
    public function update(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'waybill_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        if (!empty($validated['waybill_number']) && $validated['waybill_number'] !== $shipment->waybill_number) {
            $exists = Shipment::where('waybill_number', $validated['waybill_number'])
                ->where('id', '!=', $shipment->id)
                ->exists();
            if ($exists) {
                return response()->json(['message' => 'رقم البوليصة مسجل مسبقاً لشحنة أخرى.'], 422);
            }
        }

        $oldWaybill = $shipment->waybill_number;

        $shipment->update([
            'waybill_number'   => $validated['waybill_number'] ?: null,
            'external_waybill' => $validated['waybill_number'] ?: null,
            'notes'            => $validated['notes'] ?? $shipment->notes,
            'updated_by'       => auth()->id(),
        ]);

        if (empty($oldWaybill) && !empty($shipment->waybill_number) && $shipment->order_id) {
            $warehouseTaskService = app(\App\Modules\InventoryWarehouse\Services\WarehouseTaskService::class);
            $warehouseTaskService->createForOrder($shipment->order_id, auth()->id());
        }

        return response()->json([
            'message'  => 'تم تحديث الشحنة بنجاح.',
            'shipment' => new ShipmentResource($shipment->fresh(['order', 'company'])),
        ]);
    }

    /**
     * PUT /shipments/{shipment}/status — Update shipment status
     */
    public function updateStatus(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'status'      => 'required|in:created,in_transit,out_for_delivery,delivered,returned,failed,exception',
            'notes'       => 'nullable|string',
        ]);

        try {
            $user = $request->user();
            if ($user && !$user->can('shipping.manage') && $user->can('warehouse.manage')) {
                if ($validated['status'] !== 'in_transit') {
                    return response()->json(['message' => 'المخزن يمكنه فقط تسجيل تسليم الشحنة لشركة الشحن.'], 403);
                }
                if ($shipment->status !== 'created') {
                    return response()->json(['message' => 'يمكن تسليم الشحنة لشركة الشحن فقط وهي في حالة تم إنشاء البوليصة.'], 422);
                }
            }

            // Block manual updates if the status is changing and the return/exchange has already been received in the warehouse
            if ($shipment->status !== $validated['status'] && $shipment->order_id) {
                $hasCompletedReturn = \App\Modules\ReturnsExchanges\Models\OrderReturn::where('order_id', $shipment->order_id)
                    ->where('status', 'completed')
                    ->exists();
                if ($hasCompletedReturn) {
                    return response()->json([
                        'error' => 'لا يمكن تعديل حالة الشحنة لأنه تم استلام المرتجع بالفعل في المخزن.'
                    ], 422);
                }

                $hasCompletedExchange = \App\Modules\ReturnsExchanges\Models\OrderExchange::where('order_id', $shipment->order_id)
                    ->where('status', 'completed')
                    ->exists();
                if ($hasCompletedExchange) {
                    return response()->json([
                        'error' => 'لا يمكن تعديل حالة الشحنة لأنه تم استلام مرتجع الاستبدال بالفعل في المخزن.'
                    ], 422);
                }
            }

            $updated = $this->shippingService->updateStatus(
                $shipment,
                $validated['status'],
                $validated['notes'] ?? null
            );

            return response()->json(['message' => 'تم تحديث حالة الشحنة', 'shipment' => new ShipmentResource($updated)]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * PUT /shipments/{shipment}/tracking — Update manually entered carrier references.
     */
    public function updateTracking(Request $request, Shipment $shipment)
    {
        $validated = $request->validate([
            'external_waybill'          => 'nullable|string|max:100',
            'provider_tracking_number' => 'nullable|string|max:100',
            'provider_name'            => 'nullable|string|max:50',
        ]);

        $externalWaybill = trim((string) ($validated['external_waybill'] ?? ''));
        $providerTracking = trim((string) ($validated['provider_tracking_number'] ?? ''));
        $providerName = trim((string) ($validated['provider_name'] ?? ''));

        if ($externalWaybill !== '') {
            $duplicate = Shipment::query()
                ->whereKeyNot($shipment->id)
                ->where('external_waybill', $externalWaybill)
                ->when($shipment->shipping_company_id, fn ($q) => $q->where('shipping_company_id', $shipment->shipping_company_id))
                ->exists();

            if ($duplicate) {
                return response()->json(['message' => 'رقم البوليصة مستخدم بالفعل في شحنة أخرى.'], 422);
            }
        }

        $updates = [
            'external_waybill'          => $externalWaybill !== '' ? $externalWaybill : null,
            'provider_tracking_number' => $providerTracking !== '' ? $providerTracking : null,
            'provider_name'            => $providerName !== '' ? $providerName : null,
            'updated_by'               => $request->user()?->id,
        ];

        $companyName = $shipment->company?->name ?? '';
        $looksLikeBosta = $providerTracking !== ''
            && (
                str_contains(mb_strtolower($providerName), 'bosta')
                || str_contains(mb_strtolower($companyName), 'bosta')
                || str_contains($externalWaybill, 'BT')
            );

        if ($looksLikeBosta) {
            $updates['bosta_tracking_number'] = $providerTracking;
        } elseif (!$shipment->bosta_id && $shipment->type !== 'integrated') {
            $updates['bosta_tracking_number'] = null;
        }

        $shipment->update($updates);

        return response()->json([
            'message'  => 'تم تحديث بيانات البوليصة والتتبع.',
            'shipment' => new ShipmentResource($shipment->fresh()->load('order', 'company')),
        ]);
    }

    /**
     * GET /shipments/export — Export shipments to Excel
     */
    public function export(Request $request)
    {
        $filters  = $request->only(['shipment_ids', 'order_ids', 'company_id', 'status', 'date_from', 'date_to']);
        $filename = 'shipments_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new ShipmentsExport($filters), $filename);
    }

    /**
     * GET /shipments/ready-to-ship — Orders eligible for shipment creation
     */
    public function readyToShip()
    {
        $query = Order::with([
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'store',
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
        ])
            ->whereIn('current_status', ShippingService::SHIPPABLE_ORDER_STATUSES)
            ->where(function ($q) {
                $q->whereNull('shipment_id')
                  ->orWhereIn('current_status', ['return_approved', 'exchange_approved']);
            })
            ->latest();

        return response()->json($query->paginate(20));
    }

    /**
     * GET /shipments/export-ready-bosta — Export all currently ready orders in Bosta format.
     */
    public function exportReadyBosta(Request $request)
    {
        $query = Order::with([
                'items.variant.product',
                'items.variant.color',
                'items.variant.size',
                'shippingCompany',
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
            ])
            ->whereIn('current_status', ShippingService::SHIPPABLE_ORDER_STATUSES)
            ->where(function ($q) {
                $q->whereNull('shipment_id')
                  ->orWhereIn('current_status', ['return_approved', 'exchange_approved']);
            })
            ->latest();

        if ($request->filled('order_ids')) {
            $orderIdsInput = $request->input('order_ids');
            $orderIds = collect(is_array($orderIdsInput) ? $orderIdsInput : explode(',', (string) $orderIdsInput))
                ->map(fn ($id) => (int) trim($id))
                ->filter()
                ->values();

            if ($orderIds->isNotEmpty()) {
                $query->whereIn('id', $orderIds);
            }
        }

        $orderIdsToExport = $query->pluck('id')->toArray();
        $filename = 'bosta_ready_orders_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new BostaReadyOrdersExport($orderIdsToExport), $filename);
    }

    /**
     * POST /shipments/{shipment}/cancel — Cancel a shipment
     */
    public function cancel(Request $request, Shipment $shipment)
    {
        try {
            $this->shippingService->cancel($shipment, $request->input('reason', 'Cancelled by operator'));
            return response()->json(['message' => 'تم إلغاء الشحنة بنجاح.']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /shipments/bulk-cancel — Cancel multiple shipments at once
     */
    public function bulkCancel(Request $request)
    {
        $validated = $request->validate([
            'shipment_ids'   => 'required|array|min:1',
            'shipment_ids.*' => 'integer|exists:shipments,id',
            'reason'         => 'nullable|string',
        ]);

        $results = $this->shippingService->bulkCancel(
            $validated['shipment_ids'],
            $validated['reason'] ?? 'Bulk cancelled by operator'
        );

        return response()->json(['message' => 'اكتمل الإلغاء الجماعي.', 'details' => $results]);
    }

    /**
     * POST /shipments/awb-batch — Bulk update AWB numbers from Excel data.
     */
    public function bulkUpdateStatus(Request $request)
    {
        $validated = $request->validate([
            'shipment_ids'   => 'required|array|min:1',
            'shipment_ids.*' => 'integer|exists:shipments,id',
            'status'         => 'required|in:created,in_transit,out_for_delivery,delivered,returned,failed,exception',
            'notes'          => 'nullable|string',
        ]);

        $user = $request->user();
        if ($user && !$user->can('shipping.manage') && $user->can('warehouse.manage')) {
            if ($validated['status'] !== 'in_transit') {
                return response()->json(['message' => 'المخزن يمكنه فقط تسجيل تسليم الشحنات لشركة الشحن.'], 403);
            }

            $invalidCount = Shipment::whereIn('id', $validated['shipment_ids'])
                ->where('status', '!=', 'created')
                ->count();

            if ($invalidCount > 0) {
                return response()->json(['message' => 'كل الشحنات المحددة يجب أن تكون في حالة تم إنشاء البوليصة.'], 422);
            }
        }

        $results = $this->shippingService->bulkUpdateStatus(
            $validated['shipment_ids'],
            $validated['status'],
            $validated['notes'] ?? null
        );

        return response()->json(['message' => 'تم تحديث الشحنات المحددة.', 'details' => $results]);
    }

    public function awbBatch(Request $request)
    {
        $request->validate([
            'rows'                => 'required_without:file|array|min:1',
            'rows.*.order_number' => 'required_without:file|string',
            'rows.*.awb'          => 'required_without:file|string',
            'file'                => 'required_without:rows|file|mimes:xlsx,xls,csv',
        ]);

        $rows = $request->input('rows', []);

        if ($request->hasFile('file')) {
            $rows = $this->parseAwbFile($request->file('file'));
        }

        $result = $this->shippingService->batchUpdateAwb($rows);

        return response()->json([
            'message'   => "تم تحديث {$result['updated']} شحنة",
            'updated'   => $result['updated'],
            'not_found' => $result['not_found'],
            'errors'    => $result['errors'],
        ]);
    }

    /**
     * Parse uploaded Excel/CSV for AWB batch.
     */
    private function parseAwbFile($file): array
    {
        $rows = [];
        $path = $file->getRealPath();
        $ext  = strtolower($file->getClientOriginalExtension());

        if ($ext === 'csv') {
            $handle = fopen($path, 'r');
            $header = null;
            while (($line = fgetcsv($handle)) !== false) {
                if (!$header) { $header = array_map('strtolower', $line); continue; }
                $rows[] = array_combine($header, $line);
            }
            fclose($handle);
        } else {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet       = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $header      = array_map('strtolower', array_shift($sheet));
            foreach ($sheet as $row) {
                if (array_filter($row)) {
                    $rows[] = array_combine($header, $row);
                }
            }
        }

        return $rows;
    }

    /**
     * POST /shipments/bosta-awb — Get official Bosta AWB PDF.
     */
    public function bostaAwbPdf(Request $request)
    {
        $validated = $request->validate([
            'shipment_ids'   => 'required|array|min:1',
            'shipment_ids.*' => 'integer|exists:shipments,id',
            'type'           => 'nullable|in:A4,A6',
            'lang'           => 'nullable|in:ar,en',
        ]);

        $shipments = Shipment::whereIn('id', $validated['shipment_ids'])
            ->whereNotNull('bosta_tracking_number')
            ->get();
        if ($shipments->isEmpty()) {
            return response()->json(['message' => 'No Bosta-linked shipments with tracking numbers were found.'], 404);
        }

        $trackingNumbers = $shipments->pluck('bosta_tracking_number')
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->values()
            ->toArray();
        if (empty($trackingNumbers)) {
            return response()->json(['message' => 'Official Bosta AWB is not available yet for selected shipments.'], 422);
        }

        $bosta = new BostaService();
        $result = $bosta->printAwbs(
            $trackingNumbers,
            $validated['type'] ?? 'A4',
            $validated['lang'] ?? 'ar'
        );

        if ($result['error']) {
            return response()->json(['message' => $result['error']], 500);
        }

        if ($result['email_sent']) {
            return response()->json([
                'message'    => 'Bosta will send the AWB PDF by email for this large batch.',
                'email_sent' => true,
                'count'      => count($trackingNumbers),
            ]);
        }

        return response($result['pdf'], 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="bosta_awb_' . now()->format('Ymd_His') . '.pdf"');
    }

    /**
     * GET /shipments/{shipment}/awb-meta - canonical AWB and print metadata.
     */
    public function awbMeta(Shipment $shipment)
    {
        $tracking = trim((string) ($shipment->bosta_tracking_number ?? ''));
        $canPrintOfficial = $tracking !== '';
        $isBostaManaged = $shipment->isBostaManaged();

        return response()->json([
            'shipment_id'        => $shipment->id,
            'carrier'            => $shipment->company?->name ?? ($isBostaManaged ? 'Bosta' : 'Manual'),
            'waybill_number'     => $shipment->waybill_number,
            'external_waybill'   => $shipment->external_waybill,
            'tracking_number'    => $tracking ?: null,
            'is_bosta_managed'   => $isBostaManaged,
            'print_source'       => $canPrintOfficial ? 'bosta_official' : 'internal',
            'can_print_official' => $canPrintOfficial,
            'print_message'      => $canPrintOfficial
                ? 'Ready to print official Bosta AWB.'
                : 'Official Bosta AWB is not available yet.',
        ]);
    }

    /**
     * POST /shipments/preview - Preview shipment details for selected orders
     */
    public function previewShipments(Request $request)
    {
        $validated = $request->validate([
            'order_ids'   => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with(['items.variant.product', 'store'])
            ->whereIn('id', $validated['order_ids'])
            ->get();

        $preview = $orders->map(function ($order) {
            $exchange = \App\Modules\ReturnsExchanges\Models\OrderExchange::where('new_order_id', $order->id)->first();
            $isExchange = $exchange !== null;

            $exchangeDesc = '';
            if ($isExchange) {
                $exchange->loadMissing('items.variant.product');
                $replacement = $exchange->items()->where('direction', 'replacement')->get();
                $returned = $exchange->items()->where('direction', 'returned')->get();
                
                $deliveredDesc = $replacement->map(fn($item) => ($item->variant?->product?->name ?? 'صنف') . ' ×' . $item->qty)->implode(', ');
                $returnedDesc = $returned->map(fn($item) => ($item->variant?->product?->name ?? 'صنف') . ' ×' . $item->qty)->implode(', ');
                
                $exchangeDesc = "【استبدال】 تسليم: [{$deliveredDesc}] | استلام مرتجع: [{$returnedDesc}]";
            } else {
                $normalDesc = $order->items->map(fn($item) => ($item->variant?->product?->name ?? 'صنف') . ' ×' . $item->qty)->implode(', ');
                $exchangeDesc = "تسليم: [{$normalDesc}]";
            }

            return [
                'order_id'         => $order->id,
                'order_number'     => $order->order_number,
                'customer_name'    => $order->customer_name,
                'customer_phone'   => $order->customer_phone,
                'customer_address' => $order->customer_address,
                'governorate'      => $order->governorate,
                'region'           => $order->region,
                'cod_amount'       => (float) ($order->remaining_amount ?? 0),
                'package_type'     => BostaService::normalizePackageType(null),
                'is_exchange'      => $isExchange,
                'exchange_desc'    => $exchangeDesc,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $preview,
        ]);
    }

    /**
     * POST /shipments/bulk-create — Bulk create shipments with custom modifications
     */
    public function bulkCreateShipments(Request $request)
    {
        $validated = $request->validate([
            'type'                   => 'required|in:manual,integrated',
            'shipping_company_id'    => 'nullable|exists:shipping_companies,id',
            'shipments'              => 'required|array|min:1',
            'shipments.*.order_id'   => 'required|exists:orders,id',
            'shipments.*.customer_name'    => 'nullable|string|max:255',
            'shipments.*.customer_phone'   => 'nullable|string|max:20',
            'shipments.*.customer_address' => 'nullable|string|max:1000',
            'shipments.*.governorate'      => 'nullable|string|max:255',
            'shipments.*.region'           => 'nullable|string|max:255',
            'shipments.*.cod_amount'       => 'nullable|numeric|min:0',
            'shipments.*.package_type'     => 'nullable|string',
            'shipments.*.notes'            => 'nullable|string|max:1000',
        ]);

        if ($validated['type'] === 'integrated') {
            $bostaConfigurationMessage = (new BostaService())->missingConfigurationMessage();

            if ($bostaConfigurationMessage !== null) {
                $orderIds = collect($validated['shipments'])->pluck('order_id')->all();
                $orderNumbers = Order::whereIn('id', $orderIds)->pluck('order_number', 'id');
                $results = collect($validated['shipments'])->map(function ($item) use ($orderNumbers, $bostaConfigurationMessage) {
                    return [
                        'order_id'     => $item['order_id'],
                        'order_number' => $orderNumbers[$item['order_id']] ?? null,
                        'success'      => false,
                        'error'        => $bostaConfigurationMessage,
                    ];
                })->all();

                return response()->json([
                    'success' => false,
                    'message' => $bostaConfigurationMessage,
                    'results' => $results,
                ], 422);
            }
        }

        $results = [];

        foreach ($validated['shipments'] as $item) {
            try {
                $res = \Illuminate\Support\Facades\DB::transaction(function () use ($item, $validated) {
                    $order = Order::findOrFail($item['order_id']);

                    // Update order details with overrides if provided
                    $orderUpdates = [];
                    if (isset($item['customer_name']))    $orderUpdates['customer_name'] = $item['customer_name'];
                    if (isset($item['customer_phone']))   $orderUpdates['customer_phone'] = $item['customer_phone'];
                    if (isset($item['customer_address'])) $orderUpdates['customer_address'] = $item['customer_address'];
                    if (isset($item['governorate']))      $orderUpdates['governorate'] = $item['governorate'];
                    if (isset($item['region']))           $orderUpdates['region'] = $item['region'];
                    if (isset($item['cod_amount']))       $orderUpdates['remaining_amount'] = $item['cod_amount'];

                    if (!empty($orderUpdates)) {
                        $order->update($orderUpdates);
                    }

                    $shipmentData = [
                        'type'                => $validated['type'],
                        'shipping_company_id' => $validated['shipping_company_id'] ?? null,
                        'bosta_package_type'  => $item['package_type'] ?? null,
                        'notes'               => $item['notes'] ?? null,
                    ];

                    $shipment = $this->shippingService->createShipment($order, $shipmentData);

                    return [
                        'order_id'     => $order->id,
                        'order_number' => $order->order_number,
                        'success'      => true,
                        'waybill'      => $shipment->waybill_number,
                    ];
                });

                $results[] = $res;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Bulk shipment creation failed for order #' . ($item['order_id'] ?? 'unknown'), [
                    'error' => $e->getMessage()
                ]);

                $results[] = [
                    'order_id' => $item['order_id'],
                    'success'  => false,
                    'error'    => $e->getMessage(),
                ];
            }
        }

        $successCount = collect($results)->where('success', true)->count();
        $failedCount = count($results) - $successCount;

        return response()->json([
            'success'       => $successCount > 0,
            'message'       => $successCount > 0
                ? ($failedCount > 0 ? 'اكتملت معالجة الشحنات مع وجود أخطاء.' : 'اكتملت معالجة الشحنات بنجاح.')
                : 'فشل إرسال كل الشحنات. راجع تفاصيل الأخطاء.',
            'results'       => $results,
            'success_count' => $successCount,
            'failed_count'  => $failedCount,
        ]);
    }
}
