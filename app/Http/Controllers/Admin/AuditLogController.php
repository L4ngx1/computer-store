<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with(['user:id,name,email', 'actor:id,name']);

        $action = SearchHelper::stringParam($request, 'action');
        if ($action !== '') {
            $query->where('action', $action);
        }

        $search = SearchHelper::stringParam($request, 'search');
        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('description', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like));
            });
        }

        $logs = $query->latest()->paginate(20)->withQueryString();
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit-logs.index', compact('logs', 'actions'));
    }

    public function undo(Request $request, AuditLog $auditLog): RedirectResponse
    {
        if (! in_array($auditLog->action, ['user.locked', 'user.unlocked', 'user.updated'], true)) {
            return back()->with('error', 'Hoạt động này không thể hoàn tác an toàn.');
        }

        if (! empty($auditLog->metadata['undone_at'])) {
            return back()->with('error', 'Hoạt động này đã được hoàn tác trước đó.');
        }

        $user = $auditLog->user;
        if (! $user) {
            return back()->with('error', 'Người dùng liên quan không còn tồn tại.');
        }

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Không thể hoàn tác thay đổi trên tài khoản đang đăng nhập.');
        }

        $errorMessage = null;

        DB::transaction(function () use ($auditLog, $user, $request, &$errorMessage) {
            $lockedLog = AuditLog::query()->whereKey($auditLog->id)->lockForUpdate()->firstOrFail();

            if (! empty($lockedLog->metadata['undone_at'])) {
                $errorMessage = 'Hoạt động này đã được hoàn tác trước đó.';

                return;
            }

            if ($lockedLog->action === 'user.updated') {
                $previousValues = $lockedLog->metadata['previous_values'] ?? null;
                if (! is_array($previousValues)) {
                    $errorMessage = 'Nhật ký này không có dữ liệu khôi phục.';

                    return;
                }

                $allowed = Arr::only($previousValues, ['name', 'email', 'phone', 'address', 'role']);
                if (isset($allowed['email'])) {
                    $allowed['email'] = strtolower(trim((string) $allowed['email']));
                    $emailTaken = User::query()
                        ->whereRaw('LOWER(email) = ?', [$allowed['email']])
                        ->where('id', '!=', $user->id)
                        ->exists();

                    if ($emailTaken) {
                        $errorMessage = 'Không thể hoàn tác vì email cũ đã thuộc về tài khoản khác.';

                        return;
                    }
                }

                if (isset($allowed['role']) && ! in_array($allowed['role'], ['customer', 'admin'], true)) {
                    unset($allowed['role']);
                }

                $user->forceFill($allowed)->save();
            } else {
                $previousState = $lockedLog->metadata['previous_state'] ?? null;
                if (! is_array($previousState)) {
                    $errorMessage = 'Nhật ký này không có trạng thái khôi phục.';

                    return;
                }

                $user->forceFill([
                    'is_locked' => (bool) ($previousState['is_locked'] ?? false),
                    'locked_at' => $previousState['locked_at'] ?? null,
                    'locked_reason' => $previousState['locked_reason'] ?? null,
                ])->save();
            }

            $metadata = is_array($lockedLog->metadata) ? $lockedLog->metadata : [];
            $metadata['undone_at'] = now()->toIso8601String();
            $metadata['undone_by'] = Auth::id();
            $lockedLog->update(['metadata' => $metadata]);

            AuditLog::create([
                'user_id' => $user->id,
                'actor_id' => Auth::id(),
                'action' => 'audit.undone',
                'description' => Str::limit("Hoàn tác: {$lockedLog->description}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['source_audit_log_id' => $lockedLog->id],
            ]);
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        return back()->with('success', 'Đã hoàn tác hoạt động thành công.');
    }
}
