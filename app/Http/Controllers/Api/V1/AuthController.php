<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'password'  => ['required', 'string', 'min:8'],
            'role'      => ['required', 'in:Driver,Station_Operator'],
        ]);

        $user = User::create([
            'full_name'      => $validated['full_name'],
            'email'          => $validated['email'],
            'phone'          => $validated['phone'] ?? null,
            'password'       => Hash::make($validated['password']),
            'role'           => $validated['role'],
            'account_status' => 'Active',
        ]);

        $token = $user->createToken('smart_station_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Account registered successfully.',
            'data'    => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if ($user->account_status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
            ], 403);
        }

        $token = $user->createToken('smart_station_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data'    => [
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    /**
     * Demo only: issue a token for one of the seeded demo accounts without a password.
     * Disabled (404) unless DEMO_MODE=true.
     */
    public function demoLogin(Request $request): JsonResponse
    {
        abort_unless(config('smartstation.demo_mode'), 404);

        $validated = $request->validate([
            'email' => ['required', 'email', 'ends_with:@smartstation.eg'],
        ]);

        $user = User::where('email', $validated['email'])->where('account_status', 'Active')->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Demo account not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Demo login successful.',
            'data'    => [
                'user'       => $user,
                'token'      => $user->createToken('smart_station_demo_token')->plainTextToken,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Authenticated user profile retrieved.',
            'data'    => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Admin: List all registered users
     */
    public function adminUsers(Request $request): JsonResponse
    {
        return $this->listResponse($request, User::latest(), 'Users retrieved.');
    }

    /**
     * Admin: Activate or suspend a user account
     */
    public function updateUserStatus(Request $request, string $userId): JsonResponse
    {
        $validated = $request->validate([
            'account_status' => ['required', 'in:Active,Suspended'],
        ]);

        $user = User::where('user_id', $userId)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found.'], 404);
        }

        if ($user->user_id === $request->user()->user_id) {
            return response()->json(['success' => false, 'message' => 'You cannot change your own account status.'], 422);
        }

        $user->update(['account_status' => $validated['account_status']]);

        return response()->json([
            'success' => true,
            'message' => 'User account status updated.',
            'data'    => $user,
        ]);
    }
}
