<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels — Store-System
|--------------------------------------------------------------------------
|
| Channels:
|   - notifications.{userId}   → per-user private
|   - orders                   → team leaders + confirmation + admins
|   - warehouse                → warehouse_manager + keepers
|   - shipping                 → shipping team + shipping officers
|   - accounting               → accountants + admins
|   - inventory                → warehouse + admins (live stock updates)
|   - returns                  → returns team + admins
|
*/

// ── Per-user notification channel ──────────────────────────────────────────
Broadcast::channel('notifications.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// ── Orders channel ──────────────────────────────────────────────────────────
Broadcast::channel('orders', function ($user) {
    return $user->is_active
        && (
            $user->can('orders.view_all')
            || $user->can('orders.view_own')
            || $user->can('orders.assign')
        );
});

// ── Warehouse channel ───────────────────────────────────────────────────────
Broadcast::channel('warehouse', function ($user) {
    return $user->is_active
        && (
            $user->can('warehouse.manage')
            || $user->can('warehouse.view')
        );
});

// ── Shipping channel ────────────────────────────────────────────────────────
Broadcast::channel('shipping', function ($user) {
    return $user->is_active
        && (
            $user->can('shipping.view')
            || $user->can('shipping.manage')
        );
});

// ── Accounting channel ──────────────────────────────────────────────────────
// Live payments, collections, expenses
Broadcast::channel('accounting', function ($user) {
    return $user->is_active
        && (
            $user->can('accounting.view')
            || $user->can('accounting.manage')
        );
});

// ── Inventory channel ───────────────────────────────────────────────────────
// Live stock reservations / releases / restores / adjustments
Broadcast::channel('inventory', function ($user) {
    return $user->is_active
        && (
            $user->can('inventory.view')
            || $user->can('inventory.manage')
            || $user->can('warehouse.view')
            || $user->can('warehouse.manage')
        );
});

// ── Returns channel ─────────────────────────────────────────────────────────
// Live return/exchange creation, approval, completion
Broadcast::channel('returns', function ($user) {
    return $user->is_active
        && (
            $user->can('returns.view')
            || $user->can('returns.manage')
            || $user->can('orders.view_all')
        );
});

// ── Default user channel (Laravel convention) ───────────────────────────────
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
