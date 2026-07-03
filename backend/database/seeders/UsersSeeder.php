<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        if (!RoleSeeder::shouldSeedDemoUsers()) {
            return;
        }

        $password = RoleSeeder::demoUserPassword();

        $users = [
            [
                'name'     => 'Sara - Moderation',
                'email'    => 'moderation@magic.com',
                'password' => $password,
                'role'     => 'moderation',
            ],
            [
                'name'     => 'Mohamed - Confirmation',
                'email'    => 'confirm1@magic.com',
                'password' => $password,
                'role'     => 'confirmation',
            ],
            [
                'name'     => 'Nour - Confirmation',
                'email'    => 'confirm2@magic.com',
                'password' => $password,
                'role'     => 'confirmation',
            ],
            [
                'name'     => 'Khaled - Warehouse Manager',
                'email'    => 'warehouse.manager@magic.com',
                'password' => $password,
                'role'     => 'warehouse_manager',
            ],
            [
                'name'     => 'Reem - Shipping Team',
                'email'    => 'shipping@magic.com',
                'password' => $password,
                'role'     => 'shipping_team',
            ],
            [
                'name'     => 'Fady - Shipping Officer',
                'email'    => 'shipping.officer@magic.com',
                'password' => $password,
                'role'     => 'shipping_team',
            ],
            [
                'name'     => 'Hassan - Accountant',
                'email'    => 'accountant@magic.com',
                'password' => $password,
                'role'     => 'accountant',
            ],
        ];

        foreach ($users as $userData) {
            $role = $userData['role'];
            unset($userData['role']);

            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make($userData['password']),
                    'is_active' => true,
                ])
            );

            $user->syncRoles([$role]);
            $user->setPrimaryRoleByName($role);
        }
    }
}
