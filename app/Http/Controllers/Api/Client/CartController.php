<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\ApiController;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CartController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->success(
            $this->buildDatabaseCartPayload($request),
            'Lấy giỏ hàng thành công.'
        );
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::transaction(function () use ($request, $validated) {
                $userId = $request->user()->id;
                $productIds = collect($validated['items'])
                    ->pluck('product_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();

                $products = $productIds->isNotEmpty()
                    ? Product::query()->whereIn('id', $productIds)->where('is_active', true)->get()->keyBy('id')
                    : collect();

                foreach ($validated['items'] as $item) {
                    $productId = (int) $item['product_id'];
                    $product = $products->get($productId);
                    if (! $product) {
                        throw new HttpException(422, "Sản phẩm #{$productId} không tồn tại hoặc đã ngừng kinh doanh.");
                    }

                    $quantity = (int) $item['quantity'];
                    if ($quantity > (int) $product->stock) {
                        throw new HttpException(422, "Sản phẩm {$product->name} chỉ còn {$product->stock} sản phẩm trong kho.");
                    }

                    CartItem::updateOrCreate(
                        ['user_id' => $userId, 'product_id' => $productId],
                        ['quantity' => $quantity]
                    );
                }
            });
        } catch (HttpException $exception) {
            return $this->error($exception->getMessage(), $exception->getStatusCode());
        }

        return $this->success(
            $this->buildDatabaseCartPayload($request),
            'Đã đồng bộ giỏ hàng lên tài khoản.'
        );
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $product = Product::query()
            ->where('is_active', true)
            ->findOrFail((int) $validated['product_id']);

        $quantityToAdd = (int) ($validated['quantity'] ?? 1);

        try {
            DB::transaction(function () use ($request, $product, $quantityToAdd) {
                $cartItem = CartItem::query()
                    ->where('user_id', $request->user()->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                $currentQuantity = $cartItem ? (int) $cartItem->quantity : 0;
                $newQuantity = $currentQuantity + $quantityToAdd;

                if ($newQuantity > (int) $product->stock) {
                    throw new HttpException(422, 'Số lượng trong giỏ vượt quá tồn kho hiện có.');
                }

                CartItem::updateOrCreate(
                    ['user_id' => $request->user()->id, 'product_id' => $product->id],
                    ['quantity' => $newQuantity]
                );
            });
        } catch (HttpException $exception) {
            return $this->error($exception->getMessage(), $exception->getStatusCode());
        }

        return $this->success(
            $this->buildDatabaseCartPayload($request),
            'Đã thêm sản phẩm vào giỏ hàng!',
            201
        );
    }

    public function update(Request $request, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $cartItem = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->first();

        if (! $cartItem) {
            return $this->error('Sản phẩm không tồn tại trong giỏ hàng.', 404);
        }

        $quantity = (int) $validated['quantity'];

        if ($quantity === 0) {
            $cartItem->delete();

            return $this->success(
                $this->buildDatabaseCartPayload($request),
                'Đã xóa sản phẩm khỏi giỏ hàng.'
            );
        }

        $product = Product::query()
            ->where('is_active', true)
            ->findOrFail($productId);

        if ($quantity > (int) $product->stock) {
            return $this->error('Số lượng trong giỏ vượt quá tồn kho hiện có.', 422);
        }

        $cartItem->update([
            'quantity' => $quantity,
        ]);

        return $this->success(
            $this->buildDatabaseCartPayload($request),
            'Giỏ hàng đã được cập nhật!'
        );
    }

    public function remove(Request $request, int $productId): JsonResponse
    {
        $deleted = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->delete();

        if (! $deleted) {
            return $this->error('Sản phẩm không tồn tại trong giỏ hàng.', 404);
        }

        return $this->success(
            $this->buildDatabaseCartPayload($request),
            'Đã xóa sản phẩm khỏi giỏ hàng!'
        );
    }

    public function clear(Request $request): JsonResponse
    {
        CartItem::query()
            ->where('user_id', $request->user()->id)
            ->delete();

        return $this->success([
            'storage' => 'database',
            'user_id' => $request->user()->id,
            'items' => [],
            'subtotal' => 0,
            'total_quantity' => 0,
            'total_items' => 0,
        ], 'Đã xóa toàn bộ giỏ hàng!');
    }

    private function buildDatabaseCartPayload(Request $request): array
    {
        $items = CartItem::query()
            ->where('user_id', $request->user()->id)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->with(['product.category', 'product.brand'])
            ->latest()
            ->get()
            ->map(function (CartItem $item) {
                $product = $item->product;
                $unitPrice = (float) ($product?->sale_price ?? $product?->price ?? 0);
                $quantity = (int) $item->quantity;

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $unitPrice * $quantity,
                    'product' => $product,
                ];
            })
            ->values();

        return [
            'storage' => 'database',
            'user_id' => $request->user()->id,
            'items' => $items,
            'total_items' => $items->count(),
            'total_quantity' => $items->sum('quantity'),
            'subtotal' => $items->sum('line_total'),
        ];
    }
}
