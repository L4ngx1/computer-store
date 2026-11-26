<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\ApiController;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClientController extends ApiController
{
    public function home(): JsonResponse
    {
        return $this->success([
            'featured_products' => Product::query()
                ->with(['category', 'brand'])
                ->where('is_active', true)
                ->where('is_featured', true)
                ->latest()
                ->take(8)
                ->get(),
            'new_products' => Product::query()
                ->with(['category', 'brand'])
                ->where('is_active', true)
                ->latest()
                ->take(8)
                ->get(),
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->take(8)
                ->get(),
            'brands' => Brand::query()
                ->orderBy('name')
                ->take(8)
                ->get(),
        ], 'Lấy dữ liệu trang chủ thành công.');
    }

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return $this->success($categories, 'Lấy danh sách danh mục thành công.');
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::query()
            ->orderBy('name')
            ->get();

        return $this->success($brands, 'Lấy danh sách thương hiệu thành công.');
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['category', 'brand'])
            ->where('is_active', true);

        $keyword = SearchHelper::stringParam($request, 'q');
        if ($keyword !== '') {
            $like = '%' . SearchHelper::escapeLike($keyword) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            });
        }

        $categorySlug = SearchHelper::stringParam($request, 'category');
        if ($categorySlug !== '') {
            $query->whereHas('category', fn ($builder) => $builder->where('slug', $categorySlug));
        }

        $brandSlug = SearchHelper::stringParam($request, 'brand');
        if ($brandSlug !== '') {
            $query->whereHas('brand', fn ($builder) => $builder->where('slug', $brandSlug));
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->boolean('on_sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
        }

        $sort = SearchHelper::stringParam($request, 'sort');
        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            default => $query->latest(),
        };

        $perPage = max(1, min((int) $request->integer('per_page', 12), 48));
        $products = $query->paginate($perPage);

        return $this->paginated($products, 'Lấy danh sách sản phẩm thành công.');
    }

    public function featured(): JsonResponse
    {
        $products = Product::query()
            ->with(['category', 'brand'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        return $this->success($products, 'Lấy danh sách sản phẩm nổi bật thành công.');
    }

    public function show(Product $product): JsonResponse
    {
        if (! $product->is_active) {
            return $this->error('Sản phẩm không tồn tại.', 404);
        }

        return $this->success($product->load(['category', 'brand', 'images', 'attributes']), 'Lấy chi tiết sản phẩm thành công.');
    }

    public function cartSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $productIds = collect($validated['items'])->pluck('product_id')->map(fn ($id) => (int) $id)->all();
        $products = Product::query()
            ->with(['category', 'brand'])
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0.0;

        foreach ($validated['items'] as $item) {
            $product = $products->get((int) $item['product_id']);
            if (! $product) {
                return $this->error('Sản phẩm không tồn tại hoặc không còn kinh doanh.', 404);
            }

            $quantity = (int) $item['quantity'];
            if ($product->stock < $quantity) {
                return $this->error("Sản phẩm {$product->name} không đủ tồn kho.", 422);
            }

            $unitPrice = (float) ($product->sale_price ?? $product->price);
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        return $this->success([
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => 0.0,
            'tax' => 0.0,
            'total' => $subtotal,
        ], 'Tính giỏ hàng thành công.');
    }

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:30',
            'shipping_address' => 'required|string',
            'note' => 'nullable|string',
            'payment_method' => 'nullable|in:COD',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $userId = Auth::id();

        $order = DB::transaction(function () use ($validated, $userId) {
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $items = [];
            $totalAmount = 0.0;

            foreach ($validated['items'] as $item) {
                $productId = (int) $item['product_id'];
                $product = $products->get($productId);

                if (! $product || ! $product->is_active) {
                    abort(422, 'Sản phẩm không còn kinh doanh.');
                }

                $quantity = (int) $item['quantity'];
                if ($product->stock < $quantity) {
                    abort(422, "Sản phẩm {$product->name} không đủ tồn kho.");
                }

                $unitPrice = (float) ($product->sale_price ?? $product->price);
                $totalAmount += $unitPrice * $quantity;

                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'price' => $unitPrice,
                ];

                $product->decrement('stock', $quantity);
            }

            $order = Order::create([
                'user_id' => $userId,
                'customer_name' => trim($validated['customer_name']),
                'customer_email' => strtolower(trim($validated['customer_email'])),
                'customer_phone' => $validated['customer_phone'],
                'shipping_address' => trim($validated['shipping_address']),
                'note' => $validated['note'] ?? null,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'] ?? 'COD',
                'status' => 'pending',
            ]);

            $order->statusHistories()->create([
                'to_status' => 'pending',
                'note' => 'Đơn hàng được tạo qua API',
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    ...$item,
                ]);
                InventoryMovement::create([
                    'product_id' => $item['product_id'],
                    'quantity' => -$item['quantity'],
                    'type' => 'sale',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'note' => 'Bán hàng qua API',
                ]);
            }

            if ($userId) {
                CartItem::query()->where('user_id', $userId)->delete();
            }

            return $order->load(['user', 'items.product']);
        });

        return $this->success($order, 'Đặt hàng thành công.', 201);
    }

    public function orders(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items.product'])
            ->latest()
            ->paginate(15);

        return $this->paginated($orders, 'Lấy danh sách đơn hàng của tôi thành công.');
    }

    public function order(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id) {
            return $this->error('Bạn không có quyền xem đơn hàng này.', 403);
        }

        return $this->success($order->load(['user', 'items.product']), 'Lấy chi tiết đơn hàng của tôi thành công.');
    }
}
