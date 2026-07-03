<?php

namespace App\Modules\Foundation\AccessControl\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(
            User::with('roles')
                ->paginate(15)
                ->through(fn (User $user) => $user->withApiRoleMetadata())
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required_without:roles|string|exists:roles,name',
            'roles' => 'required_without:role|array|min:1',
            'roles.*' => 'string|exists:roles,name',
            'primary_role' => 'nullable|string|exists:roles,name',
            'is_active' => 'boolean',
            'assigned_store_id' => 'nullable|exists:stores,id',
        ]);

        $roleNames = $this->normalizedRoleNames($validated);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
            'assigned_store_id' => $validated['assigned_store_id'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $user->syncRoles($roleNames);
        $primaryName = $this->resolvePrimaryRoleName($validated['primary_role'] ?? null, $roleNames);
        $user->setPrimaryRoleByName($primaryName);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $user->fresh()->load('roles')->withApiRoleMetadata(),
        ]);
    }

    public function show(User $user)
    {
        return response()->json($user->load('roles')->withApiRoleMetadata());
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|string|exists:roles,name',
            'roles' => 'sometimes|array|min:1',
            'roles.*' => 'string|exists:roles,name',
            'primary_role' => 'nullable|string|exists:roles,name',
            'is_active' => 'sometimes|boolean',
            'assigned_store_id' => 'nullable|exists:stores,id',
        ]);

        $updateData = $request->only(['name', 'email', 'is_active', 'assigned_store_id']);
        $updateData['updated_by'] = Auth::id();

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if (! empty($validated['roles'])) {
            $roleNames = array_values(array_unique($validated['roles']));
            $user->syncRoles($roleNames);
            $primaryName = $this->resolvePrimaryRoleName($validated['primary_role'] ?? null, $roleNames);
            $user->setPrimaryRoleByName($primaryName);
        } elseif (! empty($validated['role'])) {
            $user->syncRoles([$validated['role']]);
            $user->setPrimaryRoleByName($validated['role']);
        } elseif ($request->filled('primary_role')) {
            if (! $user->hasRole($validated['primary_role'])) {
                return response()->json([
                    'message' => 'الدور المعروض يجب أن يكون من ضمن أدوار المستخدم الحالية.',
                ], 422);
            }
            $user->setPrimaryRoleByName($validated['primary_role']);
        }

        return response()->json([
            'message' => 'User updated successfully',
            'user' => $user->fresh()->load('roles')->withApiRoleMetadata(),
        ]);
    }

    public function destroy(User $user)
    {
        // Prevent self-deletion
        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        // Prevent deleting the last admin
        if ($user->hasRole('admin')) {
            $adminCount = User::role('admin')->where('is_active', true)->count();
            if ($adminCount <= 1) {
                return response()->json(['message' => 'Cannot delete the last admin account.'], 403);
            }
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully']);
    }

    public function toggleActive(User $user)
    {
        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'message' => 'User status updated',
            'is_active' => $user->is_active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    private function normalizedRoleNames(array $validated): array
    {
        if (! empty($validated['roles'])) {
            return array_values(array_unique($validated['roles']));
        }

        return [$validated['role']];
    }

    /**
     * @param  list<string>  $roleNames
     */
    private function resolvePrimaryRoleName(?string $requested, array $roleNames): string
    {
        if ($requested !== null && $requested !== '' && in_array($requested, $roleNames, true)) {
            return $requested;
        }

        return $roleNames[0];
    }
}
