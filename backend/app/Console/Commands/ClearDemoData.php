<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clears demo / seeded transactional data from the database so the dashboards
 * reflect real business data only.
 *
 * Preserves: users, roles, permissions, catalog (products/variants), stores,
 *            settings, lookup tables. Removes: orders, payments, shipments,
 *            revenues, expenses, campaigns, collections, returns, notifications,
 *            warehouse tasks, HR advances, customer followups.
 *
 * Usage:
 *   php artisan demo:clear            (asks for confirmation)
 *   php artisan demo:clear --force    (skips confirmation)
 */
class ClearDemoData extends Command
{
    protected $signature = 'demo:clear {--force : Skip confirmation prompt}';

    protected $description = 'Clear all demo / transactional data to start with a clean dashboard';

    /**
     * Tables to truncate, ordered so child tables are cleared before parents.
     * Anything that doesn't exist is silently skipped.
     */
    private array $tables = [
        // ── Accounting ──
        'collections',
        'revenues',
        'expenses',
        'campaigns',
        'cash_account_transactions',

        // ── Returns / Exchanges ──
        'order_returns',
        'return_items',
        'exchanges',

        // ── Shipping ──
        'shipment_events',
        'shipment_items',
        'shipments',

        // ── Warehouse ──
        'warehouse_task_items',
        'warehouse_tasks',
        'stock_movements',

        // ── Orders ──
        'order_status_logs',
        'order_follow_ups',
        'order_notes',
        'order_items',
        'orders',

        // ── CRM ──
        'customer_followups',
        'followup_logs',
        'customers',

        // ── HR transactional ──
        'payroll_entries',

        // ── Notifications ──
        'notifications',
        'notification_logs',

        // ── Audit / activity ──
        'activity_log',
    ];

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('This will permanently delete all orders, shipments, revenues, expenses, customers and related transactional data. Continue?', false)) {
            $this->info('Cancelled.');
            return self::SUCCESS;
        }

        $this->info('Clearing demo data...');

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $cleared = [];
        $skipped = [];

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $cleared[] = $table;
            } else {
                $skipped[] = $table;
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Reset stock quantities to zero (keep stock rows, just zero them out)
        if (Schema::hasTable('stocks')) {
            DB::table('stocks')->update([
                'available_quantity' => 0,
                'reserved_quantity'  => 0,
            ]);
            $cleared[] = 'stocks (zeroed)';
        }

        // Reset cash account balances to zero
        if (Schema::hasTable('cash_accounts')) {
            DB::table('cash_accounts')->update([
                'current_balance' => 0.00,
            ]);
            $cleared[] = 'cash_accounts (balance zeroed)';
        }

        $this->newLine();
        $this->info('Cleared ' . count($cleared) . ' tables:');
        foreach ($cleared as $t) {
            $this->line('  ✓ ' . $t);
        }

        if (!empty($skipped)) {
            $this->newLine();
            $this->comment('Skipped ' . count($skipped) . ' tables (not found):');
            foreach ($skipped as $t) {
                $this->line('  - ' . $t);
            }
        }

        $this->newLine();
        $this->info('Done. Your dashboards will now reflect real data only.');

        return self::SUCCESS;
    }
}
