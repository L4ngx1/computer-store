<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Support\OrderStatusManager;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::withCount('items')->latest();

        $status = SearchHelper::stringParam($request, 'status');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $q = SearchHelper::stringParam($request, 'q');
        if ($q !== '') {
            $like = '%' . SearchHelper::escapeLike($q) . '%';
            $query->where(function ($sub) use ($q, $like) {
                $sub->where('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like);
                if (ctype_digit($q)) {
                    $sub->orWhere('id', (int) $q);
                }
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statuses = OrderStatusManager::STATUSES;

        return view('admin.orders.index', compact('orders', 'statuses'));
    }

    public function show(Order $order): View
    {
        $order->load('items', 'user', 'statusHistories.user');
        $statuses = OrderStatusManager::STATUSES;
        $allowedNextStatuses = OrderStatusManager::allowedNextStatuses($order->status);

        return view('admin.orders.show', compact('order', 'statuses', 'allowedNextStatuses'));
    }

    public function invoice(Order $order): View
    {
        $order->load(['items', 'user:id,name,email']);
        $isAdmin = true;

        return view('shared.invoice', compact('order', 'isAdmin'));
    }

    public function export(Request $request)
    {
        $query = Order::query()->latest();

        $status = SearchHelper::stringParam($request, 'status');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $q = SearchHelper::stringParam($request, 'q');
        if ($q !== '') {
            $like = '%' . SearchHelper::escapeLike($q) . '%';
            $query->where(function ($sub) use ($q, $like) {
                $sub->where('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like);
                if (ctype_digit($q)) {
                    $sub->orWhere('id', (int) $q);
                }
            });
        }

        $orders = $query->get();
        $filename = 'don-hang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Mã đơn',
                'Khách hàng',
                'Email',
                'Số điện thoại',
                'Trạng thái',
                'Thanh toán',
                'Mã giảm giá',
                'Giảm giá',
                'Tổng tiền',
                'Ngày đặt',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    '#' . $order->id,
                    $order->customer_name,
                    $order->customer_email,
                    $order->customer_phone,
                    $order->status,
                    $order->payment_method,
                    $order->coupon_code ?: '-',
                    (float) ($order->discount_amount ?? 0),
                    (float) $order->total_amount,
                    optional($order->created_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', OrderStatusManager::STATUSES),
            'note' => 'nullable|string|max:255',
        ]);

        try {
            OrderStatusManager::transition(
                $order,
                $data['status'],
                Auth::id(),
                $data['note'] ?? null,
                $request->ip(),
                $request->userAgent()
            );
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first() ?: 'Không thể cập nhật trạng thái đơn hàng.');
        }

        return redirect()->back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'cancelled') {
            return redirect()->back()->with('error', 'Chỉ có thể xóa đơn hàng đã hủy để đảm bảo cân đối tồn kho.');
        }

        $meta = [
            'order_id' => $order->id,
            'customer_email' => $order->customer_email,
            'total_amount' => $order->total_amount,
        ];

        $order->delete();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $order->user_id,
                'actor_id' => Auth::id(),
                'action' => 'order.deleted',
                'description' => Str::limit("Xóa đơn hàng đã hủy #{$meta['order_id']}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $meta,
            ]);
        }

        return redirect()->route('admin.orders.index')
            ->with('success', 'Đã xóa đơn hàng!');
    }
}
