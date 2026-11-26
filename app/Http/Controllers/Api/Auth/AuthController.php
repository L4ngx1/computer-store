<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\ApiController;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends ApiController
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($credentials['email']));
        $throttleKey = 'api-login:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->error("Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.", 429);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey);

            return $this->error('Tài khoản hoặc mật khẩu không chính xác.', 401);
        }

        if ($user->is_locked) {
            return $this->error('Tài khoản của bạn đã bị khóa.', 403);
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $token = $user->issueApiToken();

        AuditLog::create([
            'user_id' => $user->id,
            'actor_id' => $user->id,
            'action' => 'api.login',
            'description' => 'Đăng nhập qua API',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $this->success([
            'user' => $user->fresh(),
            'api_token' => $token,
            'token_type' => 'Bearer',
        ], 'Đăng nhập thành công.');
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            return $this->error('Bạn chưa đăng nhập.', 401);
        }

        $user->revokeApiToken();

        return $this->success(null, 'Đăng xuất thành công.');
    }

    public function register(Request $request): JsonResponse
    {
        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
        ]);

        $user = new User();
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => 'customer',
        ])->save();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email xác minh khi đăng ký qua API: ' . $e->getMessage());
        }

        $token = $user->issueApiToken();

        return $this->success([
            'user' => $user->fresh(),
            'api_token' => $token,
            'token_type' => 'Bearer',
        ], 'Đăng ký thành công. Vui lòng xác minh email để sử dụng đầy đủ tính năng.', 201);
    }

    public function me(Request $request): JsonResponse
    {
        if (! $request->user()) {
            return $this->error('Bạn chưa đăng nhập.', 401);
        }

        return $this->success([
            'user' => $request->user(),
        ], 'Lấy thông tin người dùng hiện tại thành công.');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            return $this->error('Bạn chưa đăng nhập.', 401);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
        ]);

        $user->update($validated);

        return $this->success([
            'user' => $user->fresh(),
        ], 'Cập nhật hồ sơ thành công.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            return $this->error('Bạn chưa đăng nhập.', 401);
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return $this->error('Mật khẩu hiện tại không đúng.', 422);
        }

        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $newToken = $user->issueApiToken();

        return $this->success([
            'api_token' => $newToken,
            'token_type' => 'Bearer',
        ], 'Đổi mật khẩu thành công.');
    }
}
