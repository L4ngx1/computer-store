@extends('admin.master')

@section('title', 'Bảng điều khiển')

@section('content')
@php
    $statusMap = [
        'pending' => ['Chờ xử lý', 'warning'],
        'processing' => ['Đang xử lý', 'info'],
        'shipping' => ['Đang giao', 'primary'],
        'completed' => ['Hoàn thành', 'success'],
        'cancelled' => ['Đã hủy', 'danger'],
    ];
@endphp

<div class="page-heading">
    <div></div>
    <div class="d-flex gap-2">
        <a data-admin-modal data-modal-title="Thêm sản phẩm" href="{{ route('admin.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm</a>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-light border"><i class="bi bi-arrow-up-right me-1"></i>Xem đơn hàng</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon"><i class="bi bi-bag-check"></i></div>
            <h2 class="tabular-nums">{{ number_format($counts['orders']) }}</h2><p>Tổng đơn hàng</p>
        </div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon" style="color:#059669;background:rgba(5,150,105,.14)"><i class="bi bi-currency-dollar"></i></div>
            <h2 class="tabular-nums">{{ number_format((float) $counts['revenue_month'], 0, ',', '.') }}đ</h2><p>Doanh thu tháng này</p>
        </div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon" style="color:#7c3aed;background:rgba(124,58,237,.14)"><i class="bi bi-people"></i></div>
            <h2 class="tabular-nums">{{ number_format($counts['customers']) }}</h2><p>Khách hàng</p>
        </div></div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="stat-icon" style="color:#d97706;background:rgba(217,119,6,.14)"><i class="bi bi-exclamation-triangle"></i></div>
            <h2 class="tabular-nums">{{ number_format($counts['low_stock_products']) }}</h2><p>Sản phẩm sắp hết hàng</p>
        </div></div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div>
                    <h2 class="h6 mb-1">Doanh thu &amp; Đơn hàng 7 ngày gần đây</h2>
                    <small class="text-muted">Tính trên các đơn hàng đã hoàn thành theo ngày</small>
                </div>
                <span class="badge text-bg-primary bg-opacity-75 tabular-nums">Hôm nay: {{ number_format((float) $counts['revenue_today'], 0, ',', '.') }}đ</span>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 260px;">
                    <canvas id="revenueChart" aria-label="Biểu đồ doanh thu 7 ngày"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 mb-1">Phân bố trạng thái đơn hàng</h2>
                <small class="text-muted">Tổng hợp {{ number_format($counts['orders']) }} đơn hàng</small>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="position: relative; height: 240px; width: 100%;">
                    <canvas id="orderStatusChart" aria-label="Biểu đồ phân bố trạng thái đơn hàng"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div><h2 class="h6 mb-1">Đơn hàng gần đây</h2><small class="text-muted">Theo dõi các đơn mới nhất</small></div>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">Xem tất cả</a>
            </div>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th class="ps-3">Đơn hàng</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th class="text-end pe-3">Thời gian</th></tr></thead>
                <tbody>
                    @forelse($latestOrders as $order)
                        @php $status = $statusMap[$order->status] ?? [ucfirst($order->status), 'secondary']; @endphp
                        <tr>
                            <td class="ps-3"><a data-admin-modal data-modal-title="Chi tiết đơn hàng #{{ $order->id }}" class="fw-semibold text-decoration-none tabular-nums" href="{{ route('admin.orders.show', $order) }}">#{{ $order->id }}</a></td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="fw-semibold tabular-nums">{{ number_format((float) $order->total_amount, 0, ',', '.') }}đ</td>
                            <td><span class="badge text-bg-{{ $status[1] }}">{{ $status[0] }}</span></td>
                            <td class="text-end pe-3 small text-muted">{{ $order->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Chưa có đơn hàng nào.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div><h2 class="h6 mb-1">Cảnh báo tồn kho</h2><small class="text-muted">Cần được bổ sung sớm</small></div>
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">Kho hàng</a>
            </div>
            <div class="card-body p-0">
                @forelse($lowStockProducts as $product)
                    <div class="d-flex align-items-center justify-content-between gap-2 px-3 py-3 border-bottom">
                        <div class="text-truncate flex-grow-1">
                            <div class="fw-semibold text-truncate">{{ $product->name }}</div>
                            <small class="text-muted">{{ $product->sku }}</small>
                        </div>
                        <span class="badge text-bg-{{ $product->stock === 0 ? 'danger' : 'warning' }} flex-shrink-0 tabular-nums">{{ $product->stock }} còn lại</span>
                        <a data-admin-modal data-modal-title="Cập nhật tồn kho: {{ $product->name }}" href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">Sửa nhanh</a>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">Tồn kho đang ổn định.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <div><h2 class="h6 mb-1">Sản phẩm mới nhất</h2><small class="text-muted">Các sản phẩm vừa được thêm vào catalog</small></div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">Quản lý sản phẩm</a>
    </div>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th class="ps-3">Sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái</th><th class="text-end pe-3">Ngày tạo</th></tr></thead>
        <tbody>
            @forelse($latestProducts as $product)
                <tr>
                    <td class="ps-3"><div class="fw-semibold">{{ $product->name }}</div><small class="text-muted">{{ $product->sku }}</small></td>
                    <td>{{ $product->category?->name ?? '-' }}</td>
                    <td class="tabular-nums">@if($product->sale_price)<span class="text-danger fw-semibold">{{ number_format((float) $product->sale_price, 0, ',', '.') }}đ</span>@else{{ number_format((float) $product->price, 0, ',', '.') }}đ@endif</td>
                    <td><span class="badge text-bg-{{ $product->stock === 0 ? 'danger' : ($product->stock <= 5 ? 'warning' : 'success') }} tabular-nums">{{ number_format($product->stock) }}</span></td>
                    <td><span class="badge text-bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Đang bán' : 'Đã ẩn' }}</span></td>
                    <td class="text-end pe-3 small text-muted tabular-nums">{{ $product->created_at?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">Chưa có sản phẩm nào.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    @php
        $dashboardCharts = $charts ?? [
            'labels' => [],
            'revenues' => [],
            'order_volumes' => [],
            'status_breakdown' => [0, 0, 0, 0, 0],
        ];
    @endphp
    const chartData = @json($dashboardCharts);
    let revenueChart = null;
    let statusChart = null;

    function getThemeColors() {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: dark ? '#cbd5e1' : '#475569',
            grid: dark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.07)',
            accent: dark ? '#60a5fa' : '#2563eb',
            accentFill: dark ? 'rgba(96, 165, 250, 0.18)' : 'rgba(37, 99, 235, 0.14)',
        };
    }

    function renderCharts() {
        const colors = getThemeColors();
        const revCtx = document.getElementById('revenueChart')?.getContext('2d');
        const statusCtx = document.getElementById('orderStatusChart')?.getContext('2d');

        if (revenueChart) revenueChart.destroy();
        if (statusChart) statusChart.destroy();

        if (revCtx) {
            revenueChart = new Chart(revCtx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Doanh thu hoàn thành (VNĐ)',
                        data: chartData.revenues,
                        borderColor: colors.accent,
                        backgroundColor: colors.accentFill,
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: colors.text } }
                    },
                    scales: {
                        x: { ticks: { color: colors.text }, grid: { color: colors.grid } },
                        y: { beginAtZero: true, ticks: { color: colors.text }, grid: { color: colors.grid } }
                    }
                }
            });
        }

        if (statusCtx) {
            statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Chờ xử lý', 'Đang xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'],
                    datasets: [{
                        data: chartData.status_breakdown,
                        backgroundColor: ['#f59e0b', '#06b6d4', '#2563eb', '#10b981', '#ef4444'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: colors.text, boxWidth: 12 } }
                    }
                }
            });
        }
    }

    renderCharts();
    document.addEventListener('theme:change', renderCharts);
});
</script>
@endpush
