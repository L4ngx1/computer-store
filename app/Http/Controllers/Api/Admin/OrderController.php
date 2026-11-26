<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\OrderStatusManager;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()
            ->with('user:id,name,email,phone')
            ->withCount('items')
            ->latest();

        $status = SearchHelper::stringParam($request, 'status');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $keyword = SearchHelper::stringParam($request, 'q');
        if ($keyword !== '') {
            $like = '%' . SearchHelper::escapeLike($keyword) . '%';
            $query->where(function ($builder) use ($keyword, $like) {
                $builder->where('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like);

                if (ctype_digit($keyword)) {
                    $builder->orWhereKey((int) $keyword);
                }
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 10), 50));
        $orders = $query->paginate($perPage)->withQueryString();

        return $this->paginated($orders, 'Lấy danh sách đơn hàng thành công.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateOrderPayload($request);
        $customer = $this->resolveCustomer($validated);

        $attributes = $this->buildOrderAttributes($validated, $customer);
        if (empty($attributes['customer_phone'])) {
            throw ValidationException::withMessages([
                'customer_phone' => 'Số điện thoại khách hàng là bắt buộc.',
            ]);
        }

        $order = DB::transaction(function () use ($validated, $attributes, $request) {
            $order = Order::create($attributes);

            $calculatedTotal = $this->syncItems($order, $validated['items']);

            if (! array_key_exists('total_amount', $validated)) {
                $order->update(['total_amount' => $calculatedTotal]);
            }
            $order->statusHistories()->create([
                'to_status' => $order->status,
                'changed_by' => $request->user()?->id,
                'note' => 'Đơn hàng được tạo từ khu vực quản trị',
            ]);

            if (Auth::id()) {
                AuditLog::create([
                    'user_id' => $order->user_id,
                    'actor_id' => Auth::id(),
                    'action' => 'order.created',
                    'description' => Str::limit("Tạo đơn hàng (API) #{$order->id}", 250),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['order_id' => $order->id],
                ]);
            }

            return $order->load(['user:id,name,email,phone', 'items.product']);
        });

        return $this->success($order, 'Tạo đơn hàng thành công.', 201);
    }

    public function show(Order $order): JsonResponse
    {
        return $this->success($this->loadOrder($order), 'Lấy chi tiết đơn hàng thành công.');
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $validated = $this->validateOrderPayload($request, true);

        DB::transaction(function () use ($validated, $order, $request) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $customer = $this->resolveCustomer($validated);

            $requestedStatus = $validated['status'] ?? null;
            $attributes = $this->buildOrderAttributes($validated, $customer, $lockedOrder);
            unset($attributes['status']);

            $lockedOrder->update($attributes);

            if (array_key_exists('items', $validated)) {
                $calculatedTotal = $this->syncItems($lockedOrder, $validated['items']);

                if (! array_key_exists('total_amount', $validated)) {
                    $lockedOrder->update(['total_amount' => $calculatedTotal]);
                }
            } elseif (array_key_exists('total_amount', $validated)) {
                $lockedOrder->update(['total_amount' => $validated['total_amount']]);
            }

            if ($requestedStatus && $requestedStatus !== $lockedOrder->status) {
                OrderStatusManager::transition(
                    $lockedOrder,
                    $requestedStatus,
                    $request->user()?->id,
                    'Cập nhật qua API đơn hàng',
                    $request->ip(),
                    $request->userAgent()
                );
            }
        });

        return $this->success($this->loadOrder($order), 'Cập nhật đơn hàng thành công.');
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        if ($order->status !== 'cancelled') {
            return $this->error('Chỉ có thể xóa đơn hàng đã hủy để đảm bảo cân đối tồn kho.', 422);
        }

        $meta = ['order_id' => $order->id, 'customer_email' => $order->customer_email];
        $order->delete();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $order->user_id,
                'actor_id' => Auth::id(),
                'action' => 'order.deleted',
                'description' => Str::limit("Xóa đơn hàng đã hủy (API) #{$meta['order_id']}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $meta,
            ]);
        }

        return $this->success(null, 'Xóa đơn hàng thành công.');
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', OrderStatusManager::STATUSES),
            'note' => 'nullable|string|max:255',
        ]);

        $updated = OrderStatusManager::transition(
            $order,
            $validated['status'],
            $request->user()?->id,
            $validated['note'] ?? null,
            $request->ip(),
            $request->userAgent()
        );

        return $this->success($updated, 'Cập nhật trạng thái đơn hàng thành công!');
    }

    private function validateOrderPayload(Request $request, bool $isUpdate = false): array
    {
        $usesExistingCustomer = $request->filled('user_id');

        $nameRule = $usesExistingCustomer ? 'nullable' : ($isUpdate ? 'sometimes|required' : 'required');
        $emailRule = $usesExistingCustomer ? 'nullable' : ($isUpdate ? 'sometimes|required' : 'required');
        $phoneRule = $usesExistingCustomer ? 'nullable' : ($isUpdate ? 'sometimes|required' : 'required');
        $shippingRule = $isUpdate ? 'sometimes|required' : 'required';
        $paymentRule = $isUpdate ? 'sometimes|required' : 'required';
        $statusRule = $isUpdate ? 'sometimes|required' : 'nullable';
        $itemsRule = $isUpdate ? 'sometimes|array|min:1' : 'required|array|min:1';
        $itemRule = $isUpdate ? 'sometimes|required_with:items' : 'required_with:items';

        return $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'customer_name' => $nameRule . '|string|max:255',
            'customer_email' => $emailRule . '|email|max:255',
            'customer_phone' => $phoneRule . '|string|max:30',
            'shipping_address' => $shippingRule . '|string',
            'note' => 'nullable|string',
            'total_amount' => 'nullable|numeric|min:0',
            'payment_method' => $paymentRule . '|in:COD,VNPAY,CREDIT_CARD,BANK_TRANSFER,EWALLET',
            'status' => $statusRule . '|in:' . implode(',', OrderStatusManager::STATUSES),
            'items' => $itemsRule,
            'items.*.product_id' => $itemRule . '|integer|distinct|exists:products,id',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.quantity' => $itemRule . '|integer|min:1',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);
    }

    private function resolveCustomer(array $validated): ?User
    {
        if (! array_key_exists('user_id', $validated) || ! $validated['user_id']) {
            return null;
        }

        return User::query()->find($validated['user_id']);
    }

    private function buildOrderAttributes(array $validated, ?User $customer, ?Order $order = null): array
    {
        return [
            'user_id' => array_key_exists('user_id', $validated) ? $customer?->id : $order?->user_id,
            'customer_name' => $validated['customer_name'] ?? $customer?->name ?? $order?->customer_name,
            'customer_email' => $validated['customer_email'] ?? $customer?->email ?? $order?->customer_email,
            'customer_phone' => $validated['customer_phone'] ?? $customer?->phone ?? $order?->customer_phone,
            'shipping_address' => $validated['shipping_address'] ?? $order?->shipping_address,
            'note' => array_key_exists('note', $validated) ? $validated['note'] : $order?->note,
            'total_amount' => $validated['total_amount'] ?? $order?->total_amount ?? 0,
            'payment_method' => $validated['payment_method'] ?? $order?->payment_method ?? 'COD',
            'status' => $validated['status'] ?? $order?->status ?? 'pending',
        ];
    }

    private function syncItems(Order $order, array $items): float
    {
        $oldItems = $order->items()->lockForUpdate()->get();
        $oldProductIds = $oldItems->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique();
        $newProductIds = collect($items)->pluck('product_id')->map(fn ($id) => (int) $id)->unique();
        $allProductIds = $oldProductIds->merge($newProductIds)->unique()->sort()->values();

        $products = $allProductIds->isNotEmpty()
            ? Product::query()->whereIn('id', $allProductIds)->lockForUpdate()->get()->keyBy('id')
            : collect();

        if ($order->status !== 'cancelled') {
            foreach ($oldItems as $oldItem) {
                if (! $oldItem->product_id) {
                    continue;
                }
                $oldProduct = $products->get((int) $oldItem->product_id);
                if ($oldProduct) {
                    $oldProduct->increment('stock', (int) $oldItem->quantity);
                    InventoryMovement::create([
                        'product_id' => $oldProduct->id,
                        'quantity' => (int) $oldItem->quantity,
                        'type' => 'order_update_restock',
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'note' => "Hoàn kho trước khi cập nhật chi tiết đơn #{$order->id}",
                    ]);
                }
            }
        }

        $order->items()->delete();
        $total = 0.0;

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $product = $products->get($productId);
            $quantity = (int) $item['quantity'];

            if (! $product) {
                abort(422, 'Sản phẩm không tồn tại.');
            }

            if ($order->status !== 'cancelled') {
                if (! $product->is_active || $product->stock < $quantity) {
                    abort(422, "Sản phẩm {$product->name} không đủ tồn kho hoặc không còn kinh doanh.");
                }
            }

            $price = array_key_exists('price', $item) && $item['price'] !== null
                ? (float) $item['price']
                : (float) ($product->sale_price ?? $product->price ?? 0);

            $order->items()->create([
                'product_id' => $productId,
                'product_name' => $item['product_name'] ?? $product->name,
                'quantity' => $quantity,
                'price' => $price,
            ]);

            $total += $price * $quantity;

            if ($order->status !== 'cancelled') {
                $product->decrement('stock', $quantity);
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'quantity' => -$quantity,
                    'type' => 'sale',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'note' => 'Bán hàng qua API',
                ]);
            }
        }

        return $total;
    }

    private function loadOrder(Order $order): Order
    {
        return $order->fresh()->load(['user:id,name,email,phone', 'items.product']);
    }
}
