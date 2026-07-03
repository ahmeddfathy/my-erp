<?php

namespace App\Modules\CRM\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CRM\Services\FollowupService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class FollowupController extends Controller
{
    protected FollowupService $followupService;

    public function __construct(FollowupService $followupService)
    {
        $this->followupService = $followupService;
    }

    /**
     * Get all followups for the current user's store
     */
    public function index(Request $request): JsonResponse
    {
        $storeId = $request->user()->assigned_store_id;
        $status = $request->get('status');
        $followupTypeId = $request->get('followup_type_id');
        $dateFilter = $request->get('date_filter');
        
        $query = \App\Modules\CRM\Models\CustomerFollowup::query()
            ->with(['customer', 'followupType', 'order'])
            ->orderBy('scheduled_date', 'desc');

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($cq) use ($search) {
                    $cq->search($search);
                })
                ->orWhereHas('order', function ($oq) use ($search) {
                    $oq->where('order_number', 'like', "%{$search}%");
                })
                ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($followupTypeId) {
            $query->where('followup_type_id', $followupTypeId);
        }

        if ($dateFilter) {
            switch ($dateFilter) {
                case 'overdue':
                    $query->overdue();
                    break;
                case 'today':
                    $query->dueToday();
                    break;
                case 'this_week':
                    $query->whereBetween('scheduled_date', [
                        Carbon::now()->startOfWeek(),
                        Carbon::now()->endOfWeek()
                    ]);
                    break;
                case 'this_month':
                    $query->whereBetween('scheduled_date', [
                        Carbon::now()->startOfMonth(),
                        Carbon::now()->endOfMonth()
                    ]);
                    break;
            }
        }

        $followups = $query->paginate(20);

        // Add computed properties
        $followups->getCollection()->transform(function ($followup) {
            $followup->is_overdue = $followup->isOverdue();
            $followup->is_due_today = $followup->isDueToday();
            return $followup;
        });

        return response()->json($followups);
    }

    /**
     * Get a specific followup
     */
    public function show(int $id): JsonResponse
    {
        $storeId = request()->user()->assigned_store_id;
        
        $query = \App\Modules\CRM\Models\CustomerFollowup::with(['customer', 'followupType', 'order', 'creator', 'logs']);
        if ($storeId) {
            $query->where('store_id', $storeId);
        }
        $followup = $query->findOrFail($id);

        // Add computed properties
        $followup->is_overdue = $followup->isOverdue();
        $followup->is_due_today = $followup->isDueToday();

        return response()->json($followup);
    }

    /**
     * Create a new followup
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_id' => 'nullable|exists:orders,id',
            'followup_type_id' => 'required|exists:followup_types,id',
            'scheduled_date' => 'required|date',
            'notes' => 'nullable|string',
            'next_followup_date' => 'nullable|date|after:scheduled_date',
        ]);

        $storeId = $request->user()->assigned_store_id;
        if (!$storeId) {
            $customer = \App\Modules\CRM\Models\Customer::find($request->customer_id);
            $storeId = $customer?->store_id;
        }
        if (!$storeId && $request->order_id) {
            $order = \App\Modules\OrdersOperations\Models\Order::find($request->order_id);
            $storeId = $order?->store_id;
        }

        try {
            $followup = $this->followupService->scheduleFollowup([
                'store_id' => $storeId,
                'customer_id' => $request->customer_id,
                'order_id' => $request->order_id,
                'followup_type_id' => $request->followup_type_id,
                'scheduled_date' => $request->scheduled_date,
                'notes' => $request->notes,
                'next_followup_date' => $request->next_followup_date,
            ]);

            return response()->json([
                'message' => 'Followup scheduled successfully',
                'followup' => $followup->load(['customer', 'followupType', 'order'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to schedule followup',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Complete a followup
     */
    public function complete(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'notes' => 'nullable|string',
        ]);

        $storeId = $request->user()->assigned_store_id;
        
        $query = \App\Modules\CRM\Models\CustomerFollowup::query();
        if ($storeId) { $query->where('store_id', $storeId); }
        $followup = $query->findOrFail($id);

        try {
            $followup->complete($request->notes);

            return response()->json([
                'message' => 'Followup completed successfully',
                'followup' => $followup->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to complete followup',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cancel a followup
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => 'nullable|string',
        ]);

        $storeId = $request->user()->assigned_store_id;
        
        $query = \App\Modules\CRM\Models\CustomerFollowup::query();
        if ($storeId) { $query->where('store_id', $storeId); }
        $followup = $query->findOrFail($id);

        try {
            $followup->cancel($request->reason);

            return response()->json([
                'message' => 'Followup cancelled successfully',
                'followup' => $followup->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel followup',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get followup logs
     */
    public function logs(int $id): JsonResponse
    {
        $storeId = request()->user()->assigned_store_id;
        
        $query = \App\Modules\CRM\Models\CustomerFollowup::query();
        if ($storeId) { $query->where('store_id', $storeId); }
        $followup = $query->findOrFail($id);

        $logs = $followup->logs()->with('creator')->orderBy('created_at', 'desc')->get();

        return response()->json($logs);
    }

    /**
     * Get followup types
     */
    public function types(): JsonResponse
    {
        $user    = request()->user();
        $storeId = $user->assigned_store_id;

        $query = \App\Modules\CRM\Models\FollowupType::query()
            ->where('is_active', true);

        if ($user->hasRole('admin')) {
            // Admins see every active type (store-specific + global).
        } elseif ($storeId) {
            $query->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            });
        } else {
            $query->whereNull('store_id');
        }

        $types = $query->orderBy('name')->get();

        return response()->json($types);
    }

    /**
     * Store a new followup type
     */
    public function storeType(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'default_message' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $storeId = $request->user()->assigned_store_id;

        $type = \App\Modules\CRM\Models\FollowupType::create([
            'store_id' => $storeId,
            'name' => $request->name,
            'description' => $request->description,
            'default_message' => $request->default_message,
            'is_active' => $request->get('is_active', true),
        ]);

        return response()->json([
            'message' => 'Followup type created successfully',
            'type' => $type
        ], 201);
    }

    /**
     * Update a followup type
     */
    public function updateType(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'default_message' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $storeId = $request->user()->assigned_store_id;
        
        $type = \App\Modules\CRM\Models\FollowupType::where('store_id', $storeId)
            ->findOrFail($id);

        $type->update([
            'name' => $request->name,
            'description' => $request->description,
            'default_message' => $request->default_message,
            'is_active' => $request->get('is_active', true),
        ]);

        return response()->json([
            'message' => 'Followup type updated successfully',
            'type' => $type
        ]);
    }

    /**
     * Delete a followup type
     */
    public function destroyType(int $id): JsonResponse
    {
        $storeId = request()->user()->assigned_store_id;
        
        $type = \App\Modules\CRM\Models\FollowupType::where('store_id', $storeId)
            ->findOrFail($id);

        $type->delete();

        return response()->json([
            'message' => 'Followup type deleted successfully'
        ]);
    }

    /**
     * Get upcoming followups for dashboard
     */
    public function upcoming(Request $request): JsonResponse
    {
        $storeId = $request->user()->assigned_store_id;
        $limit = $request->get('limit', 10);

        $followups = $this->followupService->getUpcomingFollowups($storeId, $limit);

        // Add computed properties
        $followups->transform(function ($followup) {
            $followup->is_overdue = $followup->isOverdue();
            $followup->is_due_today = $followup->isDueToday();
            return $followup;
        });

        return response()->json($followups);
    }

    /**
     * Get followup statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        $storeId = $request->user()->assigned_store_id;
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : null;
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : null;

        $statistics = $this->followupService->getFollowupStatistics($storeId, $startDate, $endDate);

        return response()->json($statistics);
    }

    /**
     * Process scheduled followups (for cron job)
     */
    public function processScheduled(Request $request): JsonResponse
    {
        $storeId = $request->user()->assigned_store_id;

        try {
            $processed = $this->followupService->processScheduledFollowups();

            return response()->json([
                'message' => 'Scheduled followups processed successfully',
                'processed' => $processed
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process scheduled followups',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
