<?php

namespace Tests\Feature\Foundation;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\OrdersOperations\Models\Order;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        // Ensure admin user exists — password matches SEED_DEFAULT_ADMIN_PASSWORD in .env
        $this->createAdminUser('admin@mutfasla.com', 'password');
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@mutfasla.com')->firstOrFail();
    }

    // ─── Auth ────────────────────────────────────────────────────────────────

    /** Req 1.1 — valid login returns 200 + token + user + roles + permissions */
    public function test_login_with_valid_credentials_returns_token_and_user(): void
    {
        $response = $this->postJson('/api/login', [
            'email'    => 'admin@mutfasla.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['token', 'user'])
                 ->assertJsonPath('user.email', 'admin@mutfasla.com')
                 ->assertJsonPath('user.dashboard_role', 'admin');

        $this->assertNotEmpty($response->json('token'));
    }

    /** Req 1.2 — wrong credentials return 401 */
    public function test_login_with_wrong_credentials_returns_401(): void
    {
        $this->postJson('/api/login', [
            'email'    => 'admin@mutfasla.com',
            'password' => 'wrongpassword',
        ])->assertStatus(401);
    }

    /** Req 1.3 — logout invalidates token */
    public function test_logout_invalidates_token(): void
    {
        $loginResponse = $this->postJson('/api/login', [
            'email'    => 'admin@mutfasla.com',
            'password' => 'password',
        ]);
        $token = $loginResponse->json('token');

        // Logout using the token
        $this->withToken($token)
             ->postJson('/api/logout')
             ->assertStatus(200);

        // The token should now be deleted from personal_access_tokens
        // Verify by checking the DB directly
        $tokenId = explode('|', $token)[0] ?? null;
        if ($tokenId) {
            $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
        } else {
            // Fallback: assert no tokens exist for admin
            $admin = $this->adminUser();
            $this->assertEquals(0, $admin->tokens()->count(), 'Token should be deleted after logout');
        }
    }

    /** Req 1.7 — unauthenticated access to protected endpoint returns 401 */
    public function test_unauthenticated_access_to_protected_endpoint_returns_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    // ─── User Management ─────────────────────────────────────────────────────

    /** Req 1.4 — create user succeeds with valid data */
    public function test_create_user_succeeds_with_valid_data(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/users', [
                'name'     => 'Test User',
                'email'    => 'testuser@example.com',
                'password' => 'password123',
                'role'     => 'moderation',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('user.email', 'testuser@example.com');

        $this->assertDatabaseHas('users', ['email' => 'testuser@example.com']);
    }

    /** Req 1.5 — create user fails with duplicate email (422) */
    public function test_create_user_fails_with_duplicate_email(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/users', [
                'name'     => 'Dup User',
                'email'    => 'admin@mutfasla.com',
                'password' => 'password123',
                'role'     => 'moderation',
            ])->assertStatus(422);
    }

    /** Req 1.6 — update user (name, is_active toggle) */
    public function test_update_user_name_and_is_active(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('moderation');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/users/{$user->id}", [
                'name'      => 'Updated Name',
                'is_active' => false,
            ])->assertStatus(200)
              ->assertJsonPath('user.name', 'Updated Name');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name']);
    }

    /** Req 1.6 — delete user */
    public function test_delete_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole('moderation');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/users/{$user->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // ─── Roles & Permissions ─────────────────────────────────────────────────

    /** Req 2.1 — all 7 roles exist in DB after seeding */
    public function test_all_seven_roles_exist_after_seeding(): void
    {
        $expectedRoles = [
            'admin', 'moderation', 'confirmation', 'shipping_team',
            'warehouse_manager', 'accountant', 'hr_approver',
        ];

        foreach ($expectedRoles as $roleName) {
            $this->assertDatabaseHas('roles', ['name' => $roleName]);
        }

        // Count only 'web' guard roles (sanctum guard roles may also exist)
        $webRoleCount = \Spatie\Permission\Models\Role::where('guard_name', 'web')->count();
        $this->assertGreaterThanOrEqual(7, $webRoleCount,
            "Expected at least 7 web guard roles, got {$webRoleCount}"
        );
    }

    /** Req 2.2 — syncPermissions endpoint works for a role */
    public function test_sync_permissions_endpoint_works(): void
    {
        $role = Role::where('name', 'moderation')->first();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/roles/{$role->id}/permissions", [
                'permissions' => ['catalog.view', 'orders.create'],
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Permissions synced successfully');

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('catalog.view'));
        $this->assertTrue($role->hasPermissionTo('orders.create'));
    }

    /** Req 2.3 — non-admin accessing users endpoint returns 403 */
    public function test_non_admin_accessing_users_returns_403(): void
    {
        $moderator = User::factory()->create(['is_active' => true]);
        $moderator->assignRole('moderation'); // moderation has no users.view permission

        $this->actingAs($moderator, 'sanctum')
            ->getJson('/api/users')
            ->assertStatus(403);
    }

    // ─── Stores ──────────────────────────────────────────────────────────────

    /** Req 3.1 — CRUD store works for admin */
    public function test_crud_store_works_for_admin(): void
    {
        $admin = $this->adminUser();

        // Create
        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/stores', [
                'name'      => 'My Store',
                'is_active' => true,
            ]);
        $createResponse->assertStatus(201);
        $storeId = $createResponse->json('store.id');

        // Read
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/stores/{$storeId}")
            ->assertStatus(200)
            ->assertJsonPath('name', 'My Store');

        // Update
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/stores/{$storeId}", ['name' => 'Updated Store'])
            ->assertStatus(200)
            ->assertJsonPath('store.name', 'Updated Store');

        // Delete
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/stores/{$storeId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('stores', ['id' => $storeId]);
    }


}
