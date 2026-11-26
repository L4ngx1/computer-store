<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->latest();

        $role = SearchHelper::stringParam($request, 'role');
        if ($role !== '') {
            $query->where('role', $role);
        }

        $keyword = SearchHelper::stringParam($request, 'q');
        if ($keyword !== '') {
            $like = '%' . SearchHelper::escapeLike($keyword) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $users = $query->paginate($perPage)->withQueryString();

        return $this->paginated($users, 'Lấy danh sách người dùng thành công.');
    }

    public function store(Request $request): JsonResponse
    {
        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'role' => 'required|in:admin,customer',
        ]);

        $user = new User();
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => $validated['role'],
            'email_verified_at' => now(),
        ])->save();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $user->id,
                'actor_id' => Auth::id(),
                'action' => 'user.created',
                'description' => 'Tạo người dùng mới (API)',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return $this->success($user->fresh(), 'Tạo người dùng thành công.', 201);
    }

    public function show(User $user): JsonResponse
    {
        return $this->success($user->loadCount('orders'), 'Lấy chi tiết người dùng thành công.');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($request->has('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'role' => 'sometimes|required|in:admin,customer',
        ]);

        if (Auth::id() === $user->id && array_key_exists('role', $validated) && $validated['role'] !== 'admin') {
            return $this->error('Bạn không thể tự hạ quyền tài khoản đang đăng nhập.', 422);
        }

        $previousValues = $user->only(['name', 'email', 'phone', 'address', 'role']);

        $fillData = [
            'name' => array_key_exists('name', $validated) ? trim($validated['name']) : $user->name,
            'email' => array_key_exists('email', $validated) ? strtolower(trim($validated['email'])) : $user->email,
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
            'address' => array_key_exists('address', $validated) ? $validated['address'] : $user->address,
            'role' => array_key_exists('role', $validated) ? $validated['role'] : $user->role,
        ];

        if ($request->filled('password')) {
            $fillData['password'] = $validated['password'];
            $fillData['api_token'] = null;
            $fillData['api_token_expires_at'] = null;
            $fillData['remember_token'] = Str::random(60);
        }

        $user->forceFill($fillData)->save();

        if ($request->filled('password')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $user->id,
                'actor_id' => Auth::id(),
                'action' => 'user.updated',
                'description' => 'Cập nhật người dùng (API)',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['previous_values' => $previousValues],
            ]);
        }

        return $this->success($user->fresh(), 'Cập nhật người dùng thành công.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if (Auth::id() === $user->id) {
            return $this->error('Bạn không thể tự xóa tài khoản của chính mình.', 422);
        }

        $snapshot = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email];

        DB::transaction(function () use ($user, $snapshot, $request) {
            if (Auth::id()) {
                AuditLog::create([
                    'user_id' => $user->id,
                    'actor_id' => Auth::id(),
                    'action' => 'user.deleted',
                    'description' => Str::limit("Xóa người dùng (API): {$snapshot['name']}", 250),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['deleted_user' => $snapshot],
                ]);
            }

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return $this->success(null, 'Xóa người dùng thành công.');
    }
}
