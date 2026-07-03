<?php

namespace App\Modules\OrdersOperations\Controllers\Concerns;

use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Builder;

trait AuthorizesOrderAccess
{
    protected function scopeOrdersForViewer(Builder $query): Builder
    {
        $user = auth()->user();

        if ($user) {
            // If user can only view own orders, filter to orders assigned to them, created by them, or unassigned
            if (!$user->can('orders.view_all') && $user->can('orders.view_own')) {
                $query->where(function ($q) use ($user) {
                    $q->where('current_owner_id', $user->id)
                      ->orWhere('created_by', $user->id)
                      ->orWhereNull('current_owner_id');
                });
            }

            // If user has an assigned_store_id, scope to that store only
            if ($user->assigned_store_id) {
                $query->where('store_id', $user->assigned_store_id);
            }
        }

        return $query;
    }

    protected function authorizeOrderView(Order $order): void
    {
        $user = auth()->user();

        abort_if(!$user, 401);

        if ($user->can('orders.view_all')) {
            return;
        }

        if ($user->can('orders.view_own')) {
            if ((int) $order->current_owner_id === (int) $user->id) {
                return;
            }
            if ((int) $order->created_by === (int) $user->id) {
                return;
            }
            if (is_null($order->current_owner_id)) {
                return;
            }
        }

        abort(403, 'You are not authorized to access this order.');
    }

    protected function isModerationOnly(): bool
    {
        $user = auth()->user();
        return $user
            && $user->hasRole('moderation')
            && !$user->hasRole('confirmation')
            && !$user->hasRole('admin');
    }

    protected function authorizeOrderEdit(Order $order): void
    {
        $user = auth()->user();

        abort_if(!$user, 401);

        // Admins and users with orders.view_all can edit any order
        if ($user->can('orders.view_all')) {
            return;
        }

        // Users can edit orders assigned to them, created by them, or unassigned if they have edit permission
        if ($user->can('orders.edit') || $user->can('orders.view_own')) {
            if ((int) $order->current_owner_id === (int) $user->id) {
                return;
            }
            if ((int) $order->created_by === (int) $user->id) {
                return;
            }
            if (is_null($order->current_owner_id) && $user->can('orders.edit')) {
                return;
            }
        }

        abort(403, 'You are not authorized to edit this order.');
    }

    protected function ensureConfirmationOwnsOrder(Order $order): ?\Illuminate\Http\JsonResponse
    {
        $user = auth()->user();

        if (
            $user
            && $user->hasRole('confirmation')
            && !$user->hasRole('admin')
            && (int) $order->current_owner_id !== (int) $user->id
        ) {
            return response()->json([
                'message' => 'يجب استلام الطلب أولاً قبل تغيير حالته.',
            ], 403);
        }

        return null;
    }
}
