<?php

namespace Tests\Feature\Foundation;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DebugTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_user_creation(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        // Check if user was created by seeder
        $userFromSeeder = User::where('email', 'admin@mutfasla.com')->first();
        dump('User from seeder:', $userFromSeeder?->email, 'password_hash:', $userFromSeeder?->password);

        // Create user manually
        $user = $this->createAdminUser('admin@mutfasla.com', 'password123');
        dump('User after createAdminUser:', $user->email);

        // Check password
        $freshUser = User::where('email', 'admin@mutfasla.com')->first();
        dump('Fresh user password hash:', $freshUser?->password);
        dump('Hash check result:', Hash::check('password123', $freshUser?->password ?? ''));

        // Try login
        $response = $this->postJson('/api/login', [
            'email'    => 'admin@mutfasla.com',
            'password' => 'password123',
        ]);

        dump('Login response status:', $response->status());
        dump('Login response body:', $response->json());

        $this->assertTrue(true); // always pass
    }
}
