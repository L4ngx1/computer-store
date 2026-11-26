<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    private function getCart(): array
    {
        if (Auth::check()) {
            return CartItem::where('user_id', Auth::id())
                ->pluck('quantity', 'product_id')
                ->map(fn ($qty) => (int) $qty)
                ->toArray();
        }

        return session('cart', []);
    }

    private function clampToStock(Product $product, int $quantity): int
    {
        if (! $product->is_active || $product->stock <= 0) {
            return 0;
        }

        $quantity = max(1, $quantity);

        return min($quantity, (int) $product->stock);
    }

    private function persist(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->forget($productId);

            return;
        }

        if (Auth::check()) {
            CartItem::updateOrCreate(
                ['user_id' => Auth::id(), 'product_id' => $productId],
                ['quantity' => $quantity]
            );
        } else {
            $cart = session('cart', []);
            $cart[$productId] = $quantity;
            session(['cart' => $cart]);
        }
    }

    private function forget(int $productId): void
    {
        if (Auth::check()) {
            CartItem::where('user_id', Auth::id())
                ->where('product_id', $productId)
                ->delete();
        } else {
            $cart = session('cart', []);
            unset($cart[$productId]);
            session(['cart' => $cart]);
        }
    }

    public function index()
    {
        $cart = $this->getCart();
        $productIds = array_keys($cart);

        /** @var \Illuminate\Support\Collection<int, Product> $products */
        $products = ! empty($productIds)
            ? Product::query()->whereIn('id', $productIds)->where('is_active', true)->get()
            : collect();

        $cartItems = $products->map(function ($product) use ($cart) {
            /** @var Product $product */
            $qty = min((int) ($cart[$product->id] ?? 0), max(0, (int) $product->stock));

            return (object) [
                'product' => $product,
                'quantity' => $qty,
            ];
        })->filter(fn ($item) => $item->quantity > 0)->values();

        $total = $cartItems->sum(function ($item) {
            return ($item->product->sale_price ?? $item->product->price) * $item->quantity;
        });

        return view('client.cart', compact('cartItems', 'total'));
    }

    public function add(Request $request, int|string $id)
    {
        $product = Product::where('is_active', true)->findOrFail((int) $id);

        if ($product->stock <= 0) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm đã hết hàng!',
                ], 422);
            }

            return redirect()->back()->with('cart_error', 'Sản phẩm đã hết hàng!');
        }

        $addQuantity = max(1, (int) $request->input('quantity', 1));
        $cart = $this->getCart();
        $currentQuantity = (int) ($cart[$product->id] ?? 0);

        $quantity = $this->clampToStock($product, $currentQuantity + $addQuantity);

        $this->persist($product->id, $quantity);

        if ($request->expectsJson()) {
            $updatedCart = $this->getCart();

            return response()->json([
                'success' => true,
                'message' => 'Đã thêm "' . $product->name . '" vào giỏ hàng!',
                'cart_count' => (int) array_sum($updatedCart),
                'product_id' => $product->id,
                'quantity' => $quantity,
            ]);
        }

        return redirect()->to($request->boolean('buy_now') ? route('client.checkout') : url()->previous())
            ->with('cart_success', 'Đã thêm sản phẩm vào giỏ hàng!');
    }

    private function buildCartSummaryPayload(): array
    {
        $cart = $this->getCart();
        $productIds = array_keys($cart);
        /** @var \Illuminate\Support\Collection<int, Product> $products */
        $products = ! empty($productIds)
            ? Product::query()->whereIn('id', $productIds)->where('is_active', true)->get()
            : collect();

        $items = [];
        $total = 0.0;
        $cartCount = 0;

        foreach ($products as $product) {
            /** @var Product $product */
            $qty = min((int) ($cart[$product->id] ?? 0), max(0, (int) $product->stock));
            if ($qty <= 0) {
                continue;
            }
            $unitPrice = (float) ($product->sale_price ?? $product->price);
            $lineTotal = $unitPrice * $qty;
            $total += $lineTotal;
            $cartCount += $qty;
            $items[$product->id] = [
                'quantity' => $qty,
                'line_total' => $lineTotal,
                'line_total_formatted' => number_format($lineTotal, 0, ',', '.') . 'đ',
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'total_formatted' => number_format($total, 0, ',', '.') . 'đ',
            'cart_count' => $cartCount,
        ];
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'quantities' => 'required|array',
            'quantities.*' => 'integer|min:0',
        ]);

        $currentCart = $this->getCart();
        $ids = array_intersect(array_map('intval', array_keys($validated['quantities'])), array_keys($currentCart));
        $products = ! empty($ids)
            ? Product::whereIn('id', $ids)->where('is_active', true)->get()->keyBy('id')
            : collect();

        $clampedMessages = [];

        foreach ($validated['quantities'] as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;

            if (! array_key_exists($id, $currentCart)) {
                continue;
            }

            $product = $products->get($id);

            if (! $product) {
                $this->forget($id);
                continue;
            }

            $clampedQty = $qty > 0 ? $this->clampToStock($product, $qty) : 0;
            if ($qty > $clampedQty && $clampedQty > 0) {
                $clampedMessages[] = '"' . $product->name . '" chỉ còn ' . $clampedQty . ' sản phẩm.';
            }

            if (($currentCart[$id] ?? 0) === $clampedQty) {
                continue;
            }

            $this->persist($id, $clampedQty);
        }

        $message = $clampedMessages !== []
            ? implode(' ', $clampedMessages)
            : 'Giỏ hàng đã được cập nhật!';

        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'success' => true,
                'message' => $message,
                'clamped' => $clampedMessages !== [],
            ], $this->buildCartSummaryPayload()));
        }

        return redirect()->route('client.cart')
            ->with('cart_success', $message);
    }

    public function remove(Request $request, int|string $id)
    {
        $this->forget((int) $id);

        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng!',
            ], $this->buildCartSummaryPayload()));
        }

        return redirect()->route('client.cart')
            ->with('cart_success', 'Đã xóa sản phẩm!');
    }

    public function clear(Request $request)
    {
        if (Auth::check()) {
            CartItem::where('user_id', Auth::id())->delete();
        } else {
            session()->forget('cart');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa toàn bộ giỏ hàng!',
                'items' => [],
                'total' => 0,
                'total_formatted' => '0đ',
                'cart_count' => 0,
            ]);
        }

        return redirect()->route('client.cart')
            ->with('cart_success', 'Đã xóa toàn bộ giỏ hàng!');
    }

    public static function mergeSessionCart(int $userId): void
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return;
        }

        $productIds = array_values(array_unique(array_map('intval', array_keys($cart))));
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $existingItems = CartItem::query()
            ->where('user_id', $userId)
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        foreach ($cart as $productId => $qty) {
            $productId = (int) $productId;
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }

            $product = $products->get($productId);
            if (! $product || $product->stock <= 0) {
                continue;
            }

            $item = $existingItems->get($productId) ?? new CartItem([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            $item->quantity = min(
                (int) $product->stock,
                ((int) ($item->quantity ?? 0)) + $qty
            );
            $item->save();
        }

        session()->forget('cart');
    }
}
