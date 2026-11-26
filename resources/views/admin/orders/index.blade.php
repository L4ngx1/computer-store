@extends('admin.master')

@section('title', 'Đơn hàng')

@section('content')
@php
    $labels = [
        'pending' => ['Chờ xử lý', 'warning'],
        'processing' => ['Đang xử lý', 'info'],
        'shipping' => ['Đang giao', 'primary'],
        'completed' => ['Hoàn thành', 'success'],
        'cancelled' => ['Đã hủy', 'danger'],
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h4 mb-0">Quản lý đơn hàng</h1>
    <a href="{{ route('admin.orders.export', request()->only(['status', 'q'])) }}" class="btn btn-outline-success">
        <i class="bi bi-download me-1"></i> Xuất CSV
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" class="admin-filter-card row g-2 align-items-end mb-4 p-3">
            <div class="col-lg-6">
                <label class="form-label" for="orderFilterQ">Tìm kiếm</label>
                <input type="search" id="orderFilterQ" name="q" class="form-control" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Mã đơn, tên khách, email, sđt">
            </div>
            <div class="col-lg-3">
                <label class="form-label" for="orderFilterStatus">Trạng thái</label>
                <select id="orderFilterStatus" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $labels[$s][0] ?? $s }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-light border flex-grow-1"><i class="bi bi-arrow-counterclockwise me-1"></i>Đặt lại</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Mã</th>
                        <th>Khách hàng</th>
                        <th>Liên hệ</th>
                        <th>SP</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="fw-semibold">#{{ $order->id }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td class="small text-muted">{{ $order->customer_email }}<br>{{ $order->customer_phone }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td class="fw-bold text-danger">{{ number_format((float) $order->total_amount, 0, ',', '.') }}đ</td>
                            <td><span class="badge bg-{{ $labels[$order->status][1] ?? 'secondary' }}">{{ $labels[$order->status][0] ?? $order->status }}</span></td>
                            <td class="small text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a data-admin-modal data-modal-title="Chi tiết đơn hàng #{{ $order->id }}" href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm btn-outline-primary" aria-label="Xem đơn hàng #{{ $order->id }}"><i class="bi bi-eye"></i></a>
                                @if($order->status === 'cancelled')
                                    <form action="{{ route('admin.orders.destroy', $order->id) }}" method="POST" class="d-inline" data-confirm-title="Xóa đơn hàng" data-confirm="Xóa đơn hàng đã hủy #{{ $order->id }}?" data-confirm-btn="Xóa">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" aria-label="Xóa đơn hàng #{{ $order->id }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Không có đơn hàng nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
