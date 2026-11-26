<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', Password::min(8)->letters()->numbers(), 'confirmed'],
        ], [
            'first_name.required' => 'Tên là bắt buộc.',
            'first_name.max' => 'Tên không được vượt quá 255 ký tự.',
            'last_name.max' => 'Họ không được vượt quá 255 ký tự.',
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Mật khẩu là bắt buộc.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.letters' => 'Mật khẩu phải chứa ít nhất một chữ cái.',
            'password.numbers' => 'Mật khẩu phải chứa ít nhất một chữ số.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        // Ghép họ trước tên sau theo thói quen Việt Nam (last_name = Họ, first_name = Tên)
        $name = trim(($validated['last_name'] ? $validated['last_name'] . ' ' : '') . $validated['first_name']);

        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ])->save();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email xác minh khi đăng ký: ' . $e->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();

        CartController::mergeSessionCart($user->id);

        return redirect()->route('verification.notice')
            ->with('success', 'Đăng ký thành công! Vui lòng xác minh email để sử dụng đầy đủ tính năng.');
    }
}
