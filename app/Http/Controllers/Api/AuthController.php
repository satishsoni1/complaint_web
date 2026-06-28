<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|regex:/^[6-9]\d{9}$/',
        ]);

        $otp = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $cacheKey = 'otp_' . $request->phone;

        Cache::put($cacheKey, $otp, now()->addMinutes(10));

        // In production: integrate SMS gateway here
        // SmsService::send($request->phone, "Your OTP is: $otp");

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'otp' => $otp, // Remove in production
            'expires_in' => 600,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|regex:/^[6-9]\d{9}$/',
            'otp' => 'required|string|size:4',
            'name' => 'sometimes|nullable|string|max:100',
            'device_token' => 'sometimes|nullable|string',
            'platform' => 'sometimes|nullable|in:android,ios,web',
            'app_version' => 'sometimes|nullable|string',
        ]);

        $cacheKey = 'otp_' . $request->phone;
        $storedOtp = Cache::get($cacheKey);

        if (!$storedOtp || $storedOtp !== $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP',
            ], 422);
        }

        Cache::forget($cacheKey);

        $citizenRole = Role::where('name', 'citizen')->first();
        $isNew = !User::where('phone', $request->phone)->exists();

        $user = User::updateOrCreate(
            ['phone' => $request->phone],
            [
                'name'        => $request->name ?? 'User ' . substr($request->phone, -4),
                'is_verified' => true,
                'role_id'     => $citizenRole?->id,
            ]
        );

        if ($request->filled('name')) {
            $user->update(['name' => $request->name]);
        }

        // Register device if token provided
        if ($request->device_token) {
            Device::updateOrCreate(
                ['device_token' => $request->device_token],
                [
                    'user_id' => $user->id,
                    'platform' => $request->platform ?? 'android',
                    'app_version' => $request->app_version,
                    'is_active' => true,
                    'last_seen_at' => now(),
                ]
            );
        }

        $token = $user->createToken('mobile_app', ['*'], now()->addDays(30))->plainTextToken;

        AuditLog::record($isNew ? 'user_registered' : 'user_login', $user);

        return response()->json([
            'success' => true,
            'message' => $isNew ? 'Registration successful' : 'Login successful',
            'is_new_user' => $isNew,
            'token' => $token,
            'user' => $this->userResponse($user),
        ]);
    }

    public function adminLogin(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->with('role')->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials']);
        }

        if (!$user->is_active) {
            return response()->json(['success' => false, 'message' => 'Account is inactive'], 403);
        }

        if (!$user->isAdmin() && !$user->isEmployee()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access'], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('admin_panel', ['*'], now()->addHours(8))->plainTextToken;

        AuditLog::record('admin_login', $user);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $this->userResponse($user),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('role', 'employee.division');

        return response()->json([
            'success' => true,
            'data' => $this->userResponse($user),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:100',
            'name_mr' => 'sometimes|string|max:100',
            'email' => 'sometimes|email|unique:users,email,' . $request->user()->id,
            'ward_no' => 'sometimes|string|max:10',
            'address' => 'sometimes|string|max:255',
        ]);

        $user = $request->user();
        $old = $user->only(['name', 'email', 'ward_no', 'address']);

        $user->update($request->only(['name', 'name_mr', 'email', 'ward_no', 'address']));

        AuditLog::record('profile_updated', $user, $old, $request->only(['name', 'email', 'ward_no', 'address']));

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $this->userResponse($user->fresh('role')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->device_token) {
            Device::where('device_token', $request->device_token)
                ->where('user_id', $request->user()->id)
                ->update(['is_active' => false]);
        }

        $request->user()->currentAccessToken()->delete();
        AuditLog::record('logout', $request->user());

        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }

    private function userResponse(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'name_mr' => $user->name_mr,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar_url,
            'ward_no' => $user->ward_no,
            'address' => $user->address,
            'role' => $user->role?->name,
            'is_verified' => $user->is_verified,
            'is_active' => $user->is_active,
            'employee' => $user->employee ? [
                'id' => $user->employee->id,
                'code' => $user->employee->employee_code,
                'designation' => $user->employee->designation,
                'designation_mr' => $user->employee->designation_mr,
                'division_id' => $user->employee->division_id,
                'division_name' => $user->employee->division?->name,
            ] : null,
            'created_at' => $user->created_at,
        ];
    }
}
