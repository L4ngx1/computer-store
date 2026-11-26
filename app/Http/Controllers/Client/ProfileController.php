<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Support\OrderStatusManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $allowedStatuses = ['pending', 'processing', 'shipping', 'completed', 'cancelled'];
        $orderStatus = in_array($request->query('order_status'), $allowedStatuses, true)
            ? (string) $request->query('order_status')
            : '';

        $ordersQuery = $user->orders()
            ->with(['items.product:id,name,slug,thumbnail', 'statusHistories'])
            ->latest();

        if ($orderStatus !== '') {
            $ordersQuery->where('status', $orderStatus);
        }

        $orders = $ordersQuery
            ->paginate(10, ['*'], 'orders_page')
            ->withQueryString();

        return view('client.account', compact('user', 'orders', 'orderStatus'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $emailInput = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $emailInput]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
        ]);

        $emailChanged = $validated['email'] !== strtolower($user->email);
        $passwordChanged = $request->filled('password');

        if ($emailChanged || $passwordChanged) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ], [
                'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để xác nhận thay đổi.',
                'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            ]);
        }

        if ($passwordChanged) {
            $request->validate([
                'password' => ['required', Password::min(8)->letters()->numbers(), 'confirmed'],
            ], [
                'password.required' => 'Vui lòng nhập mật khẩu mới.',
                'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
                'password.letters' => 'Mật khẩu phải chứa ít nhất một chữ cái.',
                'password.numbers' => 'Mật khẩu phải chứa ít nhất một chữ số.',
                'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            ]);

            $validated['password'] = Hash::make((string) $request->input('password'));
        }

        $user->update($validated);

        if ($passwordChanged) {
            $user->forceFill([
                'remember_token' => Str::random(60),
                'api_token' => null,
                'api_token_expires_at' => null,
            ])->save();
        }

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();

            return back()->with('success', 'Cập nhật thông tin thành công. Email mới cần được xác minh — vui lòng kiểm tra hộp thư của bạn.');
        }

        return back()->with('success', 'Cập nhật thông tin thành công.');
    }

    public function showOrder(Request $request, Order $order): View
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Bạn không có quyền xem đơn hàng này.');
        }

        $order->load(['items.product:id,name,slug,thumbnail', 'statusHistories.user:id,name']);

        return view('client.order-show', compact('order'));
    }

    public function invoice(Request $request, Order $order): View
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Bạn không có quyền xem hóa đơn này.');
        }

        $order->load(['items', 'user:id,name,email']);
        $isAdmin = false;

        return view('shared.invoice', compact('order', 'isAdmin'));
    }

    public function cancelOrder(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Bạn không có quyền hủy đơn hàng này.');
        }

        if ($order->status !== 'pending') {
            return redirect()->to(route('client.account') . '#orders')
                ->with('error', 'Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xử lý.');
        }

        try {
            OrderStatusManager::transition(
                $order,
                'cancelled',
                $request->user()->id,
                'Khách hàng tự hủy đơn hàng',
                $request->ip(),
                $request->userAgent()
            );
        } catch (ValidationException $e) {
            return redirect()->to(route('client.account') . '#orders')
                ->with('error', collect($e->errors())->flatten()->first() ?: 'Không thể hủy đơn hàng.');
        }

        return redirect()->to(route('client.account') . '#orders')
            ->with('success', "Đã hủy đơn hàng #{$order->id} và hoàn lại tồn kho.");
    }

    public function reorder(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Bạn không có quyền mua lại đơn hàng này.');
        }

        $order->load('items.product');
        $addedCount = 0;
        $skippedNames = [];

        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product instanceof Product || ! $product->is_active || $product->stock <= 0) {
                $skippedNames[] = $item->product_name;
                continue;
            }

            $existing = CartItem::where('user_id', $request->user()->id)
                ->where('product_id', $product->id)
                ->first();
            $currentQty = (int) ($existing?->quantity ?? 0);
            $nextQty = min((int) $product->stock, max(1, $currentQty + (int) $item->quantity));

            CartItem::updateOrCreate(
                ['user_id' => $request->user()->id, 'product_id' => $product->id],
                ['quantity' => $nextQty]
            );
            $addedCount++;
        }

        if ($addedCount === 0) {
            return redirect()->route('client.cart')
                ->with('cart_error', 'Các sản phẩm trong đơn #' . $order->id . ' hiện đã hết hàng hoặc ngừng kinh doanh.');
        }

        $message = "Đã thêm {$addedCount} sản phẩm từ đơn #{$order->id} vào giỏ hàng.";
        if ($skippedNames !== []) {
            $message .= ' Một số sản phẩm không khả dụng: ' . implode(', ', $skippedNames) . '.';
        }

        return redirect()->route('client.cart')->with('cart_success', $message);
    }
}
