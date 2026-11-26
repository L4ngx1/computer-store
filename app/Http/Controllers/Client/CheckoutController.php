<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    private function currentSubtotal(int $userId): float
    {
        $items = CartItem::with('product')
            ->where('user_id', $userId)
            ->get();

        return (float) $items->sum(function ($item) {
            if (! $item->product || ! $item->product->is_active) {
                return 0;
            }

            return (float) ($item->product->sale_price ?? $item->product->price) * (int) $item->quantity;
        });
    }

    public function index()
    {
        $rawItems = CartItem::with('product')
            ->where('user_id', Auth::id())
            ->get();

        if ($rawItems->isEmpty()) {
            return redirect()->route('client.cart')->with('cart_error', 'Giỏ hàng của bạn đang trống.');
        }

        $unavailable = [];
        $cartItems = collect();

        foreach ($rawItems as $rawItem) {
            $product = $rawItem->product;
            if (! $product || ! $product->is_active || $product->stock < $rawItem->quantity) {
                $unavailable[] = $product ? $product->name : 'Sản phẩm không còn tồn tại';
                continue;
            }

            $cartItems->push((object) [
                'product' => $product,
                'quantity' => (int) $rawItem->quantity,
            ]);
        }

        if (! empty($unavailable)) {
            return redirect()->route('client.cart')
                ->with('cart_error', 'Vui lòng kiểm tra lại số lượng/trạng thái của: ' . implode(', ', $unavailable) . '.');
        }

        $total = (float) $cartItems->sum(fn ($item) => ($item->product->sale_price ?? $item->product->price) * $item->quantity);

        $appliedCoupon = null;
        $discount = 0.0;
        $sessionCode = session('checkout_coupon');
        if (is_string($sessionCode) && $sessionCode !== '') {
            $coupon = Coupon::query()->where('code', strtoupper($sessionCode))->first();
            if ($coupon) {
                $eval = $coupon->evaluateFor($total);
                if ($eval['valid']) {
                    $appliedCoupon = $coupon;
                    $discount = (float) $eval['discount'];
                } else {
                    session()->forget('checkout_coupon');
                }
            } else {
                session()->forget('checkout_coupon');
            }
        }

        $finalTotal = max(0.0, $total - $discount);
        $availableCoupons = Coupon::query()
            ->where('is_active', true)
            ->orderByDesc('value')
            ->limit(3)
            ->get();

        return view('client.checkout', compact('cartItems', 'total', 'appliedCoupon', 'discount', 'finalTotal', 'availableCoupons'));
    }

    public function applyCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        if ($code === '') {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Vui lòng nhập mã giảm giá.'], 422)
                : back()->with('cart_error', 'Vui lòng nhập mã giảm giá.');
        }

        $subtotal = $this->currentSubtotal((int) Auth::id());
        if ($subtotal <= 0) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Giỏ hàng của bạn đang trống.'], 422)
                : back()->with('cart_error', 'Giỏ hàng của bạn đang trống.');
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        if (! $coupon) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Mã giảm giá không tồn tại.'], 422)
                : back()->with('cart_error', 'Mã giảm giá không tồn tại.');
        }

        $eval = $coupon->evaluateFor($subtotal);
        if (! $eval['valid']) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $eval['error']], 422)
                : back()->with('cart_error', $eval['error']);
        }

        session(['checkout_coupon' => $coupon->code]);
        $discount = (float) $eval['discount'];
        $finalTotal = max(0.0, $subtotal - $discount);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'discount' => $discount,
                'subtotal' => $subtotal,
                'total' => $finalTotal,
                'message' => "Đã áp dụng mã {$coupon->code} (-" . number_format($discount, 0, ',', '.') . 'đ).',
            ]);
        }

        return back()->with('success', "Đã áp dụng mã {$coupon->code}.");
    }

    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        session()->forget('checkout_coupon');
        $subtotal = $this->currentSubtotal((int) Auth::id());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'discount' => 0,
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'message' => 'Đã gỡ mã giảm giá.',
            ]);
        }

        return back()->with('success', 'Đã gỡ mã giảm giá.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:255',
            'zip' => 'required|string|max:20',
            'phone' => ['required', 'regex:/^[0-9]{8,15}$/'],
            'shipping' => 'required|in:standard,pickup',
            'payment_method' => 'nullable|in:COD,BANK_TRANSFER',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        $userId = Auth::id();
        $paymentMethod = $validated['payment_method'] ?? 'COD';
        $couponCodeInput = strtoupper(trim((string) ($validated['coupon_code'] ?? session('checkout_coupon', ''))));

        $result = DB::transaction(function () use ($validated, $userId, $paymentMethod, $couponCodeInput) {
            $cartItems = CartItem::query()
                ->where('user_id', $userId)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                return ['error' => 'Giỏ hàng trống!'];
            }

            $productIds = $cartItems->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            /** @var \Illuminate\Support\Collection<int, Product> $products */
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cartItems as $item) {
                $product = $products->get((int) $item->product_id);

                if (! $product instanceof Product || ! $product->is_active) {
                    return ['error' => 'Một sản phẩm trong giỏ không còn kinh doanh.'];
                }

                if ($product->stock < $item->quantity) {
                    return [
                        'error' => 'Sản phẩm "' . $product->name . '" chỉ còn ' . $product->stock . ' sản phẩm.',
                    ];
                }
            }

            $subtotal = 0.0;
            $companyNote = ! empty($validated['company']) ? ' | Công ty: ' . trim($validated['company']) : '';

            $order = Order::create([
                'user_id' => $userId,
                'customer_name' => trim($validated['first_name'] . ' ' . $validated['last_name']),
                'customer_email' => strtolower(trim($validated['email'])),
                'customer_phone' => $validated['phone'],
                'shipping_address' => trim($validated['address']) . ', ' . trim($validated['city']) . ' - ' . trim($validated['zip']),
                'note' => 'Giao hàng: ' . ($validated['shipping'] === 'pickup' ? 'Nhận tại cửa hàng' : 'Giao hàng tiêu chuẩn') . $companyNote,
                'payment_method' => $paymentMethod,
                'coupon_code' => null,
                'discount_amount' => 0,
                'status' => 'pending',
                'total_amount' => 0,
            ]);

            $order->statusHistories()->create([
                'to_status' => 'pending',
                'note' => 'Đơn hàng được tạo từ website',
            ]);

            foreach ($cartItems as $item) {
                $product = $products->get((int) $item->product_id);
                if (! $product instanceof Product) {
                    continue;
                }
                $price = $product->sale_price ?? $product->price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_name' => $product->name,
                    'quantity' => $item->quantity,
                    'price' => $price,
                ]);

                $product->decrement('stock', $item->quantity);
                $product->inventoryMovements()->create([
                    'quantity' => -$item->quantity,
                    'type' => 'sale',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'note' => 'Bán hàng qua website',
                ]);

                $subtotal += (float) $price * (int) $item->quantity;
            }

            $appliedCode = null;
            $discountAmount = 0.0;

            if ($couponCodeInput !== '') {
                $coupon = Coupon::query()->where('code', $couponCodeInput)->lockForUpdate()->first();
                if ($coupon) {
                    $eval = $coupon->evaluateFor($subtotal);
                    if ($eval['valid']) {
                        $appliedCode = $coupon->code;
                        $discountAmount = (float) $eval['discount'];
                        $coupon->increment('used_count');
                    }
                }
            }

            $finalTotal = max(0.0, $subtotal - $discountAmount);

            $order->update([
                'coupon_code' => $appliedCode,
                'discount_amount' => $discountAmount,
                'total_amount' => $finalTotal,
            ]);
            CartItem::where('user_id', $userId)->delete();

            return ['order' => $order];
        });

        session()->forget('checkout_coupon');

        if (isset($result['error'])) {
            return redirect()->route('client.cart')
                ->with('cart_error', $result['error']);
        }

        $order = $result['order'];

        return redirect()->to(route('client.account') . '#orders')
            ->with('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là #' . $order->id);
    }
}
