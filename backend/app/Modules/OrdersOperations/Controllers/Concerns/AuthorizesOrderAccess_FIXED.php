<?php

namespace App\Modules\OrdersOperations\Controllers\Concerns;

use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Database\Eloquent\Builder;

trait AuthorizesOrderAccess
{
    /**
     * ✅ FIXED: Complete authorization logic with else clause
     */
    protected function scopeOrdersForViewer(Builder $query): Builder
    {
        $user = auth()->user();

        abort_if(!$user, 401);

        // ✅ FIXED: Complete authorization logic
        if ($user->can('orders.view_all')) {
            // User can view all orders - no filter
        } elseif ($user->can('orders.view_own')) {
            // User can only view assigned orders
            $query->where('current_owner_id', $user->id);
        } else {
            // User has no permission - return empty result
            $query->whereRaw('1 = 0');
        }

        // ✅ FIXED: Apply store scope
        if ($user->assigned_store_id) {
            $query->where('store_id', $user->assigned_store_id);
        }

        return $query;
    }

    /**
     * ✅ FIXED: Complete authorization check
     */
    protected function authorizeOrderView(Order $order): void
    {
        $user = auth()->user();

        abort_if(!$user, 401);

        // ✅ FIXED: Complete authorization check
        if ($user->can('orders.view_all')) {
            return;
        }

        if ($user->can('orders.view_own') && (int) $order->current_owner_id === (int) $user->id) {
            return;
        }

        // ✅ FIXED: Check store scope
        if ($user->assigned_store_id && (int) $order->store_id !== (int) $user->assigned_store_id) {
            abort(403, 'You are not authorized to access this order.');
        }

        abort(403, 'You are not authorized to access this order.');
    }
}
