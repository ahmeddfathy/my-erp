<?php

namespace App\Modules\Shipping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\ShippingImport;
use App\Modules\Shipping\Services\Providers\ShippingProviderMapperRegistry;
use App\Modules\Shipping\Services\ShippingImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingImportController extends Controller
{
    private const IMPORT_FILE_RULE = 'required|file|max:10240';

    public function __construct(
        private readonly ShippingImportService $service,
        private readonly ShippingProviderMapperRegistry $providers,
    ) {}

    /**
     * POST /shipping-imports/analyze
     * Read columns, suggest mapping, list providers. No DB writes.
     */
    public function analyze(Request $request): JsonResponse
    {
        $request->validate([
            'file' => self::IMPORT_FILE_RULE,
            'import_type' => 'nullable|in:status_update,financial_settlement,awb_batch',
        ]);

        $result = $this->service->analyzeFile($request->file('file'), $request->input('import_type'));

        return response()->json($result);
    }

    /**
     * POST /shipping-imports/preview
     * Dry-run the import with the confirmed mapping. Returns per-row warnings
     * so the user can review dangerous changes before committing.
     */
    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'file'                            => self::IMPORT_FILE_RULE,
            'column_mapping'                  => 'required|array',
            'column_mapping.*'                => 'nullable|string',
            'import_type'                     => 'nullable|in:status_update,financial_settlement,awb_batch',
            'status_mapping'                  => 'nullable|array',
            'tracking_column_type'            => 'nullable|in:bosta_tracking,waybill',
            'provider_key'                    => 'nullable|string|max:50',
            'shipping_company'                => 'nullable|string|max:100',
            'shipping_company_id'             => 'nullable|integer|exists:shipping_companies,id',
        ]);

        $this->authorizeImportType($request);

        $payload = $request->all() + ['file' => $request->file('file')];
        $preview = $this->service->previewImport($payload);

        return response()->json($preview);
    }

    /**
     * POST /shipping-imports
     * Execute the import. Requires the same body as preview plus an optional
     * force_unsafe flag to apply rows that came back with warnings.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file'                            => self::IMPORT_FILE_RULE,
            'column_mapping'                  => 'required|array',
            'column_mapping.*'                => 'nullable|string',
            'import_type'                     => 'nullable|in:status_update,financial_settlement,awb_batch',
            'status_mapping'                  => 'nullable|array',
            'tracking_column_type'            => 'nullable|in:bosta_tracking,waybill',
            'provider_key'                    => 'nullable|string|max:50',
            'shipping_company'                => 'nullable|string|max:100',
            'shipping_company_id'             => 'nullable|integer|exists:shipping_companies,id',
            'force_unsafe'                    => 'nullable|boolean',
            'notes'                           => 'nullable|string|max:500',
        ]);

        $this->authorizeImportType($request);

        $import = $this->service->executeImport(
            $request->all() + ['file' => $request->file('file')],
            $request->user(),
        );

        return response()->json([
            'message' => 'تم الاستيراد بنجاح',
            'import'  => $this->formatImport($import),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $imports = ShippingImport::with(['createdBy:id,name', 'revertedBy:id,name'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $imports->map(fn($i) => $this->formatImport($i)),
            'meta' => [
                'current_page' => $imports->currentPage(),
                'last_page'    => $imports->lastPage(),
                'total'        => $imports->total(),
            ],
        ]);
    }

    /**
     * GET /shipping-imports/providers
     * Stable list of shipping provider mappers for the frontend dropdown.
     */
    public function providers(): JsonResponse
    {
        return response()->json([
            'providers' => $this->providers->listForUi(),
        ]);
    }

    public function logs(ShippingImport $shippingImport, Request $request): JsonResponse
    {
        $result = $request->get('result');

        $logs = $shippingImport->logs()
            ->with(['order' => fn($q) => $q->withoutGlobalScopes()])
            ->when($result, fn($q) => $q->where('result', $result))
            ->orderBy('row_number')
            ->paginate(50);

        return response()->json([
            'import' => $this->formatImport($shippingImport),
            'data'   => $logs->items(),
            'meta'   => [
                'current_page' => $logs->currentPage(),
                'last_page'    => $logs->lastPage(),
                'total'        => $logs->total(),
            ],
        ]);
    }

    public function revert(ShippingImport $shippingImport, Request $request): JsonResponse
    {
        $this->service->revertImport($shippingImport, $request->user());

        return response()->json([
            'message' => 'تم التراجع عن الاستيراد بنجاح',
            'import'  => $this->formatImport($shippingImport->fresh()),
        ]);
    }

    private function formatImport(ShippingImport $import): array
    {
        return [
            'id'                  => $import->id,
            'original_filename'   => $import->original_filename,
            'shipping_company'    => $import->shipping_company,
            'provider_key'        => $import->provider_key,
            'import_type'         => $import->import_type,
            'status'              => $import->status,
            'total_rows'          => $import->total_rows,
            'success_rows'        => $import->success_rows,
            'skipped_rows'        => $import->skipped_rows,
            'failed_rows'         => $import->failed_rows,
            'warning_rows'        => $import->warning_rows,
            'force_unsafe'        => $import->force_unsafe,
            'column_mapping'      => $import->column_mapping,
            'status_mapping'      => $import->status_mapping,
            'tracking_column_type' => $import->tracking_column_type,
            'notes'               => $import->notes,
            'can_revert'          => $import->canBeReverted(),
            'reverted_at'         => $import->reverted_at?->toIso8601String(),
            'reverted_by'         => $import->revertedBy?->name,
            'created_by'          => $import->createdBy?->name,
            'created_at'          => $import->created_at->toIso8601String(),
        ];
    }

    private function authorizeImportType(Request $request): void
    {
        $importType = $request->input('import_type', 'status_update');
        $user = $request->user();

        if (in_array($importType, ['status_update', 'awb_batch'], true) && ! $user?->can('shipping.manage')) {
            abort(403, 'تحديث حالات الشحن متاح من شاشة الشحن فقط.');
        }

        if ($importType === 'financial_settlement' && ! ($user?->can('shipping.manage') || $user?->can('accounting.reconcile'))) {
            abort(403, 'استيراد الدورة المالية متاح للمحاسبة فقط.');
        }
    }
}
