<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Models\User;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * Ensure the admin test user exists after seeding.
     *
     * NOTE: Do NOT use Hash::make() — the User model has 'password' => 'hashed'
     * cast which auto-hashes on save. Pass plain text password directly.
     * The default password matches SEED_DEFAULT_ADMIN_PASSWORD in .env ('password').
     */
    protected function createAdminUser(
        string $email = 'admin@mutfasla.com',
        string $password = 'password'
    ): User {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name'      => 'Super Admin',
                'password'  => $password,   // 'hashed' cast handles hashing
                'is_active' => true,
            ]
        );

        if (! $user->hasRole('admin')) {
            $user->assignRole('admin');
        }

        $user->loadMissing('roles');
        if ($user->roles->count() === 1) {
            $user->setPrimaryRoleByName($user->roles->first()->name);
        }

        return $user;
    }

    /**
     * Create a test store with a unique slug.
     * Avoids NOT NULL constraint on stores.slug.
     */
    protected function createStore(array $attributes = []): Store
    {
        $name = $attributes['name'] ?? 'Test Store ' . Str::random(4);
        $slug = $attributes['slug'] ?? Str::slug($name) . '-' . Str::random(4);

        return Store::firstOrCreate(
            ['slug' => $slug],
            array_merge([
                'name'      => $name,
                'is_active' => true,
            ], $attributes)
        );
    }
}
