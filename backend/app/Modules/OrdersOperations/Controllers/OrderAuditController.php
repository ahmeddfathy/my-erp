<?php

namespace App\Modules\OrdersOperations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderAuditLog;
use Illuminate\Http\Request;

class OrderAuditController extends Controller
{
    /**
     * Get audit log for an order
     * GET /api/orders/{order}/audit-log
     */
    public function index(Order $order)
    {
        // Check authorization
        $user = auth()->user();
        if (!$user->can('orders.view_all') && !($user->can('orders.view_own') && $order->current_owner_id === $user->id)) {
            abort(403, 'غير مصرح بعرض سجل التتبع');
        }

        $logs = OrderAuditLog::where('order_id', $order->id)
            ->with('user:id,name,email')
            ->latest()
            ->paginate(20);

        return response()->json([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'audit_logs' => $logs,
        ]);
    }

    /**
     * Get summary of who changed what
     * GET /api/orders/{order}/audit-summary
     */
    public function summary(Order $order)
    {
        // Check authorization
        $user = auth()->user();
        if (!$user->can('orders.view_all') && !($user->can('orders.view_own') && $order->current_owner_id === $user->id)) {
            abort(403, 'غير مصرح بعرض الملخص');
        }

        $logs = OrderAuditLog::where('order_id', $order->id)
            ->with('user:id,name,email')
            ->get();

        // Group by action
        $summary = [
            'total_changes' => $logs->count(),
            'created_by' => $order->createdBy?->name ?? 'نظام',
            'created_at' => $order->created_at,
            'last_modified_by' => $logs->last()?->user?->name ?? 'لم يتم التعديل',
            'last_modified_at' => $logs->last()?->created_at ?? $order->created_at,
            'changes_by_user' => $logs->groupBy('changed_by')->map(function ($userLogs) {
                return [
                    'user_name' => $userLogs->first()->user?->name,
                    'user_email' => $userLogs->first()->user?->email,
                    'changes_count' => $userLogs->count(),
                    'actions' => $userLogs->pluck('action')->unique()->values(),
                ];
            })->values(),
            'actions_summary' => $logs->groupBy('action')->map(function ($actionLogs) {
                return $actionLogs->count();
            }),
        ];

        return response()->json($summary);
    }

    /**
     * Get detailed change history
     * GET /api/orders/{order}/change-history
     */
    public function changeHistory(Order $order)
    {
        // Check authorization
        $user = auth()->user();
        if (!$user->can('orders.view_all') && !($user->can('orders.view_own') && $order->current_owner_id === $user->id)) {
            abort(403, 'غير مصرح بعرض السجل');
        }

        $logs = OrderAuditLog::where('order_id', $order->id)
            ->with('user:id,name,email')
            ->latest()
            ->get();

        $history = $logs->map(function ($log) {
            return [
                'id' => $log->id,
                'timestamp' => $log->created_at,
                'action' => $log->action,
                'action_label' => $log->action_label,
                'user_name' => $log->user_name,
                'user_email' => $log->user?->email,
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
            ];
        });

        return response()->json([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'history' => $history,
        ]);
    }

    /**
     * Get who can edit this order
     * GET /api/orders/{order}/permissions
     */
    public function permissions(Order $order)
    {
        $user = auth()->user();

        $canEdit = $user->can('orders.edit') && (
            $user->can('orders.view_all') || 
            ($user->can('orders.view_own') && $order->current_owner_id === $user->id)
        );

        $canAssign = $user->can('orders.assign');
        $canViewAudit = $user->can('orders.view_all') || ($user->can('orders.view_own') && $order->current_owner_id === $user->id);

        return response()->json([
            'order_id' => $order->id,
            'current_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'permissions' => [
                'can_edit' => $canEdit,
                'can_add_items' => $canEdit,
                'can_remove_items' => $canEdit,
                'can_change_status' => $canEdit,
                'can_assign' => $canAssign,
                'can_add_notes' => $canEdit,
                'can_view_audit' => $canViewAudit,
            ],
            'current_owner' => [
                'id' => $order->owner?->id,
                'name' => $order->owner?->name,
                'email' => $order->owner?->email,
            ],
            'created_by' => [
                'id' => $order->createdBy?->id,
                'name' => $order->createdBy?->name,
                'email' => $order->createdBy?->email,
            ],
        ]);
    }
}
