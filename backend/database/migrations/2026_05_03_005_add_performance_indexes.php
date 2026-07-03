<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * PHASE 2 FIX: Add missing performance indexes.
 * Uses try/catch for all index operations — safe on both MySQL and SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Orders: composite indexes ─────────────────────────────────────────
        $this->safeAddIndex('orders', fn($t) =>
            $t->index(['store_id', 'current_status'], 'orders_store_status_idx'));

        $this->safeAddIndex('orders', fn($t) =>
            $t->index(['current_owner_id', 'current_status'], 'orders_owner_status_idx'));

        $this->safeAddIndex('orders', fn($t) =>
            $t->index(['preparation_deadline', 'current_status'], 'orders_deadline_status_idx'));

        // ── Internal Notifications ────────────────────────────────────────────
        $this->safeAddIndex('internal_notifications', fn($t) =>
            $t->index(['user_id', 'is_read', 'created_at'], 'notif_user_read_idx'));

        // ── Stock Movements ───────────────────────────────────────────────────
        $this->safeAddIndex('stock_movements', fn($t) =>
            $t->index(['reference_type', 'reference_id', 'movement_type'], 'stock_mov_ref_type_idx'));

        // ── Order Status Logs ─────────────────────────────────────────────────
        $this->safeAddIndex('order_status_logs', fn($t) =>
            $t->index(['order_id', 'created_at'], 'status_log_order_idx'));

        // ── Payroll Entries ───────────────────────────────────────────────────
        $this->safeAddIndex('payroll_entries', fn($t) =>
            $t->index(['payroll_period_id', 'employee_id'], 'payroll_period_emp_idx'));
    }

    public function down(): void
    {
        $this->safeDropIndex('orders', 'orders_store_status_idx');
        $this->safeDropIndex('orders', 'orders_owner_status_idx');
        $this->safeDropIndex('orders', 'orders_deadline_status_idx');
        $this->safeDropIndex('internal_notifications', 'notif_user_read_idx');
        $this->safeDropIndex('stock_movements', 'stock_mov_ref_type_idx');
        $this->safeDropIndex('order_status_logs', 'status_log_order_idx');
        $this->safeDropIndex('payroll_entries', 'payroll_period_emp_idx');
    }

    private function safeAddIndex(string $table, callable $callback): void
    {
        try {
            Schema::table($table, $callback);
        } catch (\Exception $e) {
            // Index already exists or table doesn't exist — skip
        }
    }

    private function safeDropIndex(string $table, string $indexName): void
    {
        try {
            Schema::table($table, fn($t) => $t->dropIndex($indexName));
        } catch (\Exception $e) {
            // Index doesn't exist — skip
        }
    }
};
