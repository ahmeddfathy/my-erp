<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$admin = App\Models\User::where('email', 'admin@mutfasla.com')->first();

if (!$admin) {
    echo "Admin user not found!\n";
    exit(1);
}

echo "Admin User Found:\n";
echo "  ID: {$admin->id}\n";
echo "  Name: {$admin->name}\n";
echo "  Email: {$admin->email}\n";
echo "  Roles: " . $admin->roles->pluck('name')->implode(', ') . "\n";
echo "\nPermissions Check:\n";
echo "  stores.manage: " . ($admin->hasPermissionTo('stores.manage') ? 'YES' : 'NO') . "\n";
echo "  users.view: " . ($admin->hasPermissionTo('users.view') ? 'YES' : 'NO') . "\n";
echo "  hr.view: " . ($admin->hasPermissionTo('hr.view') ? 'YES' : 'NO') . "\n";
echo "  warehouse.view: " . ($admin->hasPermissionTo('warehouse.view') ? 'YES' : 'NO') . "\n";
echo "\nTotal Permissions: " . $admin->getAllPermissions()->count() . "\n";
