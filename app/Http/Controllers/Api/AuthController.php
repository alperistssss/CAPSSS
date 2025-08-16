<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Activitylog\Models\Activity;

class AuthController extends Controller
{
    /**
     * User registration
     */
    public function register(Request $request): JsonResponse
    {
        // Rate limiting for registration
        $key = 'register:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => 'Too many registration attempts',
                'retry_after' => $seconds
            ], 429);
        }

        RateLimiter::hit($key, 300); // 5 minutes

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'nullable|string|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'password' => [
                'required',
                'string',
                'min:12',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/',
                'confirmed'
            ],
            'password_confirmation' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'postal_code' => $request->postal_code,
                'country' => $request->country,
                'password' => Hash::make($request->password),
                'role' => 'customer',
                'status' => 'pending',
            ]);

            // Assign customer role
            $user->assignRole('customer');

            // Log registration
            activity()
                ->causedBy($user)
                ->log('User registered');

            return response()->json([
                'message' => 'Registration successful. Please check your email for verification.',
                'user' => $user->only(['id', 'name', 'email', 'role', 'status'])
            ], 201);

        } catch (\Exception $e) {
            \Log::error('Registration failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Registration failed. Please try again.'
            ], 500);
        }
    }

    /**
     * User login
     */
    public function login(Request $request): JsonResponse
    {
        // Rate limiting for login
        $key = 'login:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => 'Too many login attempts',
                'retry_after' => $seconds
            ], 429);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                RateLimiter::hit($key, 300);
                return response()->json([
                    'error' => 'Invalid credentials'
                ], 401);
            }

            // Check if account is locked
            if ($user->isLocked()) {
                return response()->json([
                    'error' => 'Account is temporarily locked due to multiple failed login attempts'
                ], 423);
            }

            // Check if account is active
            if (!$user->isActive()) {
                return response()->json([
                    'error' => 'Account is not active'
                ], 423);
            }

            // Verify password
            if (!Hash::check($request->password, $user->password)) {
                $user->incrementLoginAttempts();
                RateLimiter::hit($key, 300);
                
                return response()->json([
                    'error' => 'Invalid credentials'
                ], 401);
            }

            // Reset login attempts on successful login
            $user->resetLoginAttempts();
            $user->recordSuccessfulLogin($request->ip(), $request->userAgent());

            // Create token
            $deviceName = $request->device_name ?? $request->ip();
            $token = $user->createToken($deviceName, $this->getTokenAbilities($user))->plainTextToken;

            // Log successful login
            activity()
                ->causedBy($user)
                ->log('User logged in successfully');

            return response()->json([
                'message' => 'Login successful',
                'user' => $user->only(['id', 'name', 'email', 'role', 'status']),
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => now()->addDays(30)->toISOString(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
                'roles' => $user->getRoleNames(),
            ]);

        } catch (\Exception $e) {
            \Log::error('Login failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Login failed. Please try again.'
            ], 500);
        }
    }

    /**
     * User logout
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if ($user) {
                // Revoke current token
                $user->currentAccessToken()->delete();

                // Log logout
                activity()
                    ->causedBy($user)
                    ->log('User logged out');

                return response()->json([
                    'message' => 'Logged out successfully'
                ]);
            }

            return response()->json([
                'error' => 'No authenticated user'
            ], 401);

        } catch (\Exception $e) {
            \Log::error('Logout failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Logout failed'
            ], 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function user(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'error' => 'Unauthenticated'
                ], 401);
            }

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $user->role,
                    'status' => $user->status,
                    'is_verified' => $user->is_verified,
                    'two_factor_enabled' => $user->two_factor_enabled,
                    'last_login_at' => $user->last_login_at,
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                    'roles' => $user->getRoleNames(),
                    'security_status' => $user->getSecurityStatus(),
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Get user failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Failed to get user information'
            ], 500);
        }
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'error' => 'Unauthenticated'
                ], 401);
            }

            // Revoke current token
            $user->currentAccessToken()->delete();

            // Create new token
            $deviceName = $request->device_name ?? $request->ip();
            $token = $user->createToken($deviceName, $this->getTokenAbilities($user))->plainTextToken;

            // Log token refresh
            activity()
                ->causedBy($user)
                ->log('Token refreshed');

            return response()->json([
                'message' => 'Token refreshed successfully',
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => now()->addDays(30)->toISOString(),
            ]);

        } catch (\Exception $e) {
            \Log::error('Token refresh failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Token refresh failed'
            ], 500);
        }
    }

    /**
     * Get token abilities based on user role
     */
    protected function getTokenAbilities(User $user): array
    {
        $abilities = ['read'];

        if ($user->isAdmin()) {
            $abilities = ['*'];
        } elseif ($user->isStaff()) {
            $abilities = ['read', 'create', 'update'];
        }

        return $abilities;
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => [
                'required',
                'string',
                'min:12',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/',
                'different:current_password'
            ],
            'new_password_confirmation' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = $request->user();
            
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'error' => 'Current password is incorrect'
                ], 422);
            }

            $user->update([
                'password' => Hash::make($request->new_password)
            ]);

            // Revoke all tokens to force re-login
            $user->tokens()->delete();

            // Log password change
            activity()
                ->causedBy($user)
                ->log('Password changed');

            return response()->json([
                'message' => 'Password changed successfully. Please login again.'
            ]);

        } catch (\Exception $e) {
            \Log::error('Password change failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Password change failed'
            ], 500);
        }
    }

    /**
     * Request password reset
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        // Rate limiting for password reset
        $key = 'password_reset:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'error' => 'Too many password reset attempts',
                'retry_after' => $seconds
            ], 429);
        }

        RateLimiter::hit($key, 3600); // 1 hour

        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();
            
            if (!$user->isActive()) {
                return response()->json([
                    'error' => 'Account is not active'
                ], 423);
            }

            // Generate reset token
            $token = Str::random(64);
            $user->update([
                'password_reset_token' => $token,
                'password_reset_expires_at' => now()->addHours(1)
            ]);

            // Send reset email (implement email service)
            // Mail::to($user)->send(new PasswordResetMail($token));

            // Log password reset request
            activity()
                ->causedBy($user)
                ->log('Password reset requested');

            return response()->json([
                'message' => 'Password reset link sent to your email'
            ]);

        } catch (\Exception $e) {
            \Log::error('Password reset request failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Password reset request failed'
            ], 500);
        }
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'email' => 'required|string|email',
            'password' => [
                'required',
                'string',
                'min:12',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/',
                'confirmed'
            ],
            'password_confirmation' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::where('email', $request->email)
                ->where('password_reset_token', $request->token)
                ->where('password_reset_expires_at', '>', now())
                ->first();

            if (!$user) {
                return response()->json([
                    'error' => 'Invalid or expired reset token'
                ], 422);
            }

            $user->update([
                'password' => Hash::make($request->password),
                'password_reset_token' => null,
                'password_reset_expires_at' => null
            ]);

            // Revoke all tokens
            $user->tokens()->delete();

            // Log password reset
            activity()
                ->causedBy($user)
                ->log('Password reset completed');

            return response()->json([
                'message' => 'Password reset successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Password reset failed: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Password reset failed'
            ], 500);
        }
    }
}