<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardStats
{
    public function get(): array
    {
        $lowStockCount = Product::where('stock', '<=', 5)->count();
        $lowStockProducts = Product::with(['category', 'brand'])
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->latest()
            ->take(5)
            ->get();

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'orders' => (int) $statusCounts->sum(),
            'products' => Product::count(),
            'categories' => Category::count(),
            'brands' => Brand::count(),
            'users' => User::count(),
            'customers' => User::where('role', 'customer')->count(),
            'pending_orders' => (int) ($statusCounts['pending'] ?? 0),
            'processing_orders' => (int) ($statusCounts['processing'] ?? 0),
            'shipping_orders' => (int) ($statusCounts['shipping'] ?? 0),
            'completed_orders' => (int) ($statusCounts['completed'] ?? 0),
            'cancelled_orders' => (int) ($statusCounts['cancelled'] ?? 0),
            'revenue_today' => (float) $this->completedRevenueToday(),
            'revenue_month' => (float) $this->completedRevenueThisMonth(),
            'low_stock_products' => $lowStockCount,
        ];

        return [
            'counts' => $counts,
            'latest_orders' => Order::with('items.product')->latest()->take(5)->get(),
            'latest_products' => Product::with(['category', 'brand'])->latest()->take(5)->get(),
            'low_stock_products' => $lowStockProducts,
            'charts' => $this->buildChartData($counts),
        ];
    }

    private function buildChartData(array $counts): array
    {
        $days = collect(range(6, 0))->map(fn (int $offset) => Carbon::today()->subDays($offset));
        $start = $days->first()->copy()->startOfDay();

        $recentOrders = Order::query()
            ->where('created_at', '>=', $start)
            ->get(['status', 'total_amount', 'created_at', 'completed_at']);

        $completedOrders = Order::query()
            ->where('status', 'completed')
            ->where('completed_at', '>=', $start)
            ->get(['total_amount', 'completed_at']);

        $labels = [];
        $revenues = [];
        $orderVolumes = [];

        foreach ($days as $day) {
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('d/m');

            $orderVolumes[] = $recentOrders->filter(function (Order $order) use ($key) {
                return $order->created_at?->format('Y-m-d') === $key;
            })->count();

            $revenues[] = (float) $completedOrders->filter(function (Order $order) use ($key) {
                return $order->completed_at?->format('Y-m-d') === $key;
            })->sum('total_amount');
        }

        return [
            'labels' => $labels,
            'revenues' => $revenues,
            'order_volumes' => $orderVolumes,
            'status_breakdown' => [
                $counts['pending_orders'],
                $counts['processing_orders'],
                $counts['shipping_orders'],
                $counts['completed_orders'],
                $counts['cancelled_orders'],
            ],
        ];
    }

    private function completedRevenueToday(): mixed
    {
        $today = Carbon::today();

        return Order::where('status', 'completed')
            ->whereBetween('completed_at', [
                $today->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->sum('total_amount');
    }

    private function completedRevenueThisMonth(): mixed
    {
        $now = Carbon::now();

        return Order::where('status', 'completed')
            ->whereBetween('completed_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->sum('total_amount');
    }
}
