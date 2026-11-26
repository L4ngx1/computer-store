<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusManager
{
    public const STATUSES = ['pending', 'processing', 'shipping', 'completed', 'cancelled'];

    /**
     * @var array<string, array<int, string>>
     */
    private const TRANSITIONS = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipping', 'cancelled'],
        'shipping' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public static function allowedNextStatuses(string $currentStatus): array
    {
        return self::TRANSITIONS[$currentStatus] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to, self::allowedNextStatuses($from), true);
    }

    public static function transition(
        Order $order,
        string $newStatus,
        ?int $changedBy = null,
        ?string $note = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Order {
        return DB::transaction(function () use ($order, $newStatus, $changedBy, $note, $ipAddress, $userAgent) {
            $lockedOrder = Order::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = (string) $lockedOrder->status;

            if ($previousStatus === $newStatus) {
                return $lockedOrder;
            }

            if (! self::canTransition($previousStatus, $newStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Không thể chuyển trạng thái đơn hàng từ '{$previousStatus}' sang '{$newStatus}'.",
                ]);
            }

            if ($newStatus === 'cancelled') {
                $productIds = $lockedOrder->items
                    ->pluck('product_id')
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values();

                $products = $productIds->isNotEmpty()
                    ? Product::query()->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id')
                    : collect();

                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }

                    $product = $products->get((int) $item->product_id);
                    if (! $product instanceof Product) {
                        continue;
                    }

                    $product->increment('stock', (int) $item->quantity);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'quantity' => (int) $item->quantity,
                        'type' => 'cancel_restock',
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'note' => "Hoàn kho do hủy đơn hàng #{$lockedOrder->id}",
                    ]);
                }

                if ($lockedOrder->coupon_code) {
                    $coupon = Coupon::query()
                        ->where('code', $lockedOrder->coupon_code)
                        ->lockForUpdate()
                        ->first();
                    if ($coupon && $coupon->used_count > 0) {
                        $coupon->decrement('used_count');
                    }
                }
            }

            $lockedOrder->update(['status' => $newStatus]);

            $lockedOrder->statusHistories()->create([
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'changed_by' => $changedBy,
                'note' => $note,
            ]);

            if ($changedBy) {
                AuditLog::create([
                    'user_id' => $lockedOrder->user_id,
                    'actor_id' => $changedBy,
                    'action' => 'order.status_updated',
                    'description' => "Đổi trạng thái đơn #{$lockedOrder->id}: {$previousStatus} -> {$newStatus}",
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'metadata' => [
                        'order_id' => $lockedOrder->id,
                        'from_status' => $previousStatus,
                        'to_status' => $newStatus,
                    ],
                ]);
            }

            return $lockedOrder->fresh(['items.product', 'user', 'statusHistories.user']);
        });
    }
}
