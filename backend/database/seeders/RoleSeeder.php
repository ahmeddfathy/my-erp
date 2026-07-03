<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public static function permissions(): array
    {
        return [
            // ── Users & Roles ──────────────────────────────────────────────────
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'roles.view', 'roles.manage',

            // ── Stores & Settings ──────────────────────────────────────────────
            'stores.manage',          // create/edit stores
            'settings.manage',        // system settings (admin only)
            'templates.manage',       // WhatsApp templates (admin only)

            // ── Catalog ───────────────────────────────────────────────────────
            'catalog.view',           // view products / attributes
            'catalog.manage',         // create / edit products



            // ── Orders ────────────────────────────────────────────────────────
            'orders.view_all',        // see all orders (admin, shipping, warehouse_manager)
            'orders.view_own',        // see only assigned orders (moderation, confirmation)
            'orders.create',          // new order entry (moderation, admin)
            'orders.edit',            // edit order details
            'orders.edit_financials', // discount / deposit / remaining (confirmation, accountant)
            'orders.assign',          // distribute to team members (admin)
            'orders.confirm',         // confirm with customer (confirmation, admin)
            'orders.set_status',      // change order status (shipping_team, admin)
            'orders.follow_up',       // schedule follow-up (confirmation)
            'orders.cancel',          // cancel an order (admin)
            'orders.add_notes',       // add notes to any order

            // ── Inventory ────────────────────────────────────────────────────
            'inventory.view',
            'inventory.manage',

            // ── Warehouse Tasks ──────────────────────────────────────────────
            'warehouse.view',
            'warehouse.manage',        // operational: prepare, scan, returns
            'warehouse.reports',       // management-level reports (warehouse_manager only)

            // ── Shipping ─────────────────────────────────────────────────────
            'shipping.view',
            'shipping.manage',         // create shipments, update statuses
            'shipping.waybills',       // add/track waybill numbers (shipping team)

            // ── Returns ──────────────────────────────────────────────────────
            'returns.view',
            'returns.manage',

            // ── Accounting / Finance ─────────────────────────────────────────
            'accounting.view',
            'accounting.manage',       // record revenue / expenses
            'accounting.reconcile',    // mark order as collected/returned/exchanged
            'finance.view',            // general finance dashboard
            'finance.profitability',   // profitability reports (admin + accountant)

            // ── CRM ──────────────────────────────────────────────────────────
            'crm.view',
            'crm.manage',

            // ── Reports ──────────────────────────────────────────────────────
            'reports.view',            // basic operational reports
            'reports.financial',       // financial reports (admin + accountant)
        ];
    }

    public static function rolePermissions(array $permissions): array
    {
        return [

            /* ── Admin: full access ───────────────────────────────────────── */
            'admin' => $permissions,


            /* ── Moderation Team ──────────────────────────────────────────── */
            'moderation' => [
                'orders.view_all', 'orders.create', 'orders.edit',
                'orders.add_notes', 'returns.view', 'returns.manage',
            ],

            /* ── Confirmation Team ────────────────────────────────────────── */
            'confirmation' => [
                'orders.view_all', 'orders.edit', 'orders.confirm',
                'orders.follow_up', 'orders.add_notes',
                'orders.edit_financials',   // discount / deposit / remaining
                'returns.view', 'returns.manage',
            ],

            /* ── Shipping Team ────────────────────────────────────────────── */
            'shipping_team' => [
                'orders.view_all', 'orders.set_status',
                'shipping.view', 'shipping.manage', 'shipping.waybills',
            ],

            /* ── Warehouse Manager ────────────────────────────────────────── */
            'warehouse_manager' => [
                'inventory.view', 'inventory.manage',
                'warehouse.view', 'warehouse.manage', 'warehouse.reports',
                'returns.view', 'returns.manage',
            ],

            /* ── Accountant ───────────────────────────────────────────────── */
            'accountant' => [
                'accounting.view', 'accounting.manage', 'accounting.reconcile',
                'finance.view', 'finance.profitability',
                'reports.financial',  // تقارير مالية فقط
                'returns.view',
            ],

        ];
    }

    public static function shouldSeedDemoUsers(): bool
    {
        return app()->environment(['local', 'testing'])
            || filter_var((string) env('SEED_DEMO_USERS', false), FILTER_VALIDATE_BOOL);
    }

    public static function demoUserPassword(): string
    {
        $configuredPassword = (string) env('SEED_DEFAULT_ADMIN_PASSWORD', '');

        if ($configuredPassword !== '') {
            return $configuredPassword;
        }

        if (app()->environment(['local', 'testing'])) {
            return 'password123';
        }

        return Str::random(32);
    }

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = self::permissions();
        $roleMap     = self::rolePermissions($permissions);

        // Create permissions for BOTH guards (web + sanctum)
        foreach (['web', 'sanctum'] as $guard) {
            foreach ($permissions as $permission) {
                Permission::firstOrCreate([
                    'name'       => $permission,
                    'guard_name' => $guard,
                ]);
            }
        }

        // Create roles for web guard only (sanctum uses web roles via config)
        foreach ($roleMap as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($rolePermissions);
        }

        // Cleanup removed legacy roles to prevent privilege drift
        $allowedRoles = array_keys($roleMap);
        Role::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', $allowedRoles)
            ->each(function (Role $role): void {
                $role->syncPermissions([]);
                $role->delete();
            });

        if (!self::shouldSeedDemoUsers()) {
            return;
        }

        // Create admin user — support both email variants for backward compatibility
        $admin = User::firstOrCreate(
            ['email' => 'admin@mutfasla.com'],
            [
                'name'      => 'Super Admin',
                'password'  => Hash::make(self::demoUserPassword()),
                'is_active' => true,
            ]
        );
        $admin->syncRoles(['admin']);
        $admin->setPrimaryRoleByName('admin');

        // Also create the legacy email alias
        $adminLegacy = User::firstOrCreate(
            ['email' => 'admin@magic.com'],
            [
                'name'      => 'Super Admin (Legacy)',
                'password'  => Hash::make(self::demoUserPassword()),
                'is_active' => true,
            ]
        );
        $adminLegacy->syncRoles(['admin']);
        $adminLegacy->setPrimaryRoleByName('admin');
    }
}
