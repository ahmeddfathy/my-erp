<?php

namespace App\Modules\Foundation\AccessControl\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Login endpoint
     * ✅ FIXED: Use actual user permissions instead of wildcard
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            Log::warning('Failed login attempt', ['email' => $user?->email ?? $request->email]);
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        if (!$user->is_active) {
            Log::warning('Login attempt for inactive user', ['user_id' => $user->id]);
            return response()->json([
                'message' => 'Your account has been deactivated. Contact an administrator.',
            ], 403);
        }

        $expirationMinutes = (int) config('sanctum.expiration', 0);
        $expiresAt = $expirationMinutes > 0
            ? Carbon::now()->addMinutes($expirationMinutes)
            : null;

        // ✅ FIXED: Use actual permissions instead of wildcard
        $permissions = $user->getAllPermissions()->pluck('name')->toArray();
        $token = $user->createToken('auth_token', $permissions, $expiresAt)->plainTextToken;

        $user->load('roles');
        $user->all_permissions = $permissions;

        Log::info('User logged in', ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            // ✅ FIXED: Limit response data
            'user' => $user->only(['id', 'name', 'email', 'roles', 'all_permissions']),
        ], 200);
    }

    /**
     * Logout endpoint
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        Log::info('User logged out', ['user_id' => $user->id]);

        return response()->json([
            'message' => 'Logged out successfully',
        ], 200);
    }

    /**
     * Change password endpoint
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            Log::warning('Failed password change attempt', ['user_id' => $user->id]);
            return response()->json([
                'message' => 'Current password is incorrect',
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        // ✅ FIXED: Revoke all tokens on password change
        $user->tokens()->delete();

        Log::info('User changed password', ['user_id' => $user->id]);

        return response()->json([
            'message' => 'Password changed successfully. Please log in again on all devices.',
        ], 200);
    }
}
