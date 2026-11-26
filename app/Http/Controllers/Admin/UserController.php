<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        $search = SearchHelper::stringParam($request, 'search');
        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'role' => 'required|in:customer,admin',
        ]);

        $user = new User();
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => bcrypt($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ])->save();

        AuditLog::create([
            'user_id' => $user->id,
            'actor_id' => Auth::id(),
            'action' => 'user.created',
            'description' => 'Tạo người dùng mới',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Tạo người dùng thành công');
    }

    public function show(User $user): View
    {
        $user->load(['auditLogs' => fn ($query) => $query->with('actor:id,name')->latest()->limit(10)])
            ->loadCount([
                'orders',
                'orders as completed_orders_count' => fn ($q) => $q->where('status', 'completed'),
            ]);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'role' => 'required|in:customer,admin',
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== 'admin') {
            return back()
                ->withErrors(['role' => 'Bạn không thể tự hạ quyền tài khoản đang đăng nhập.'])
                ->withInput();
        }

        $previousValues = $user->only(['name', 'email', 'phone', 'address', 'role']);

        $fillData = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => $validated['role'],
        ];

        if ($request->filled('password')) {
            $fillData['password'] = bcrypt($validated['password']);
            $fillData['remember_token'] = Str::random(60);
            $fillData['api_token'] = null;
            $fillData['api_token_expires_at'] = null;
        }

        $user->forceFill($fillData)->save();

        if ($request->filled('password')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLog::create([
            'user_id' => $user->id,
            'actor_id' => Auth::id(),
            'action' => 'user.updated',
            'description' => 'Cập nhật thông tin người dùng',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['previous_values' => $previousValues],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Cập nhật người dùng thành công');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Bạn không thể xóa tài khoản đang đăng nhập.');
        }

        $snapshot = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];

        DB::transaction(function () use ($user, $snapshot) {
            AuditLog::create([
                'user_id' => $user->id,
                'actor_id' => Auth::id(),
                'action' => 'user.deleted',
                'description' => Str::limit("Xóa người dùng: {$snapshot['name']} ({$snapshot['email']})", 250),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'metadata' => ['deleted_user' => $snapshot],
            ]);

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', 'Xóa người dùng thành công');
    }

    public function toggleLock(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Bạn không thể khóa tài khoản đang đăng nhập.');
        }

        $previousLockState = [
            'is_locked' => $user->is_locked,
            'locked_at' => $user->locked_at?->toISOString(),
            'locked_reason' => $user->locked_reason,
        ];

        if ($user->is_locked) {
            $user->forceFill([
                'is_locked' => false,
                'locked_at' => null,
                'locked_reason' => null,
            ])->save();
            $action = 'user.unlocked';
            $description = 'Mở khóa tài khoản';
        } else {
            $validated = $request->validate([
                'locked_reason' => ['nullable', 'string', 'max:255'],
            ]);
            $user->forceFill([
                'is_locked' => true,
                'locked_at' => now(),
                'locked_reason' => $validated['locked_reason'] ?? null,
                'api_token' => null,
                'api_token_expires_at' => null,
                'remember_token' => Str::random(60),
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $action = 'user.locked';
            $description = 'Khóa tài khoản';
        }

        AuditLog::create([
            'user_id' => $user->id,
            'actor_id' => Auth::id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'reason' => $user->locked_reason,
                'previous_state' => $previousLockState,
            ],
        ]);

        return back()->with('success', $user->is_locked ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.');
    }
}
