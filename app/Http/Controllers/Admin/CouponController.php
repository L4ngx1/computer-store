<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $query = Coupon::query()->latest();

        $q = SearchHelper::stringParam($request, 'q');
        if ($q !== '') {
            $like = '%' . SearchHelper::escapeLike($q) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        $status = SearchHelper::stringParam($request, 'status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $coupons = $query->paginate(15)->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('admin.coupons.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        $request->merge(['code' => $code]);

        $validated = $request->validate([
            'code' => 'required|string|max:50|alpha_dash|unique:coupons,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:1', function ($attr, $value, $fail) use ($request) {
                if ($request->input('type') === 'percent' && (float) $value > 100) {
                    $fail('Phần trăm giảm giá tối đa là 100%.');
                }
            }],
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $coupon = Coupon::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount' => $validated['max_discount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'coupon.created',
                'description' => "Tạo mã giảm giá {$coupon->code}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['coupon_id' => $coupon->id, 'code' => $coupon->code],
            ]);
        }

        return redirect()->route('admin.coupons.index')->with('success', 'Đã tạo mã giảm giá ' . $coupon->code . ' thành công!');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        $request->merge(['code' => $code]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'name' => 'required|string|max:255',
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:1', function ($attr, $value, $fail) use ($request) {
                if ($request->input('type') === 'percent' && (float) $value > 100) {
                    $fail('Phần trăm giảm giá tối đa là 100%.');
                }
            }],
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $coupon->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'max_discount' => $validated['max_discount'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'coupon.updated',
                'description' => "Cập nhật mã giảm giá {$coupon->code}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['coupon_id' => $coupon->id, 'code' => $coupon->code],
            ]);
        }

        return redirect()->route('admin.coupons.index')->with('success', 'Đã cập nhật mã giảm giá ' . $coupon->code . '!');
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $id = $coupon->id;
        $coupon->delete();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'coupon.deleted',
                'description' => "Xóa mã giảm giá {$code}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['coupon_id' => $id, 'code' => $code],
            ]);
        }

        return redirect()->route('admin.coupons.index')->with('success', "Đã xóa mã giảm giá {$code}.");
    }
}
