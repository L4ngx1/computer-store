@extends('admin.master')

@section('title', 'Mã giảm giá')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="text-uppercase text-muted small mb-1">Quản trị / Khuyến mãi</p>
        <h1 class="h3 mb-0">Mã giảm giá</h1>
    </div>
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tạo mã mới
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" class="admin-filter-card row g-2 align-items-end mb-4 p-3">
            <div class="col-md-6">
                <label class="form-label" for="couponFilterQ">Tìm kiếm</label>
                <input type="search" id="couponFilterQ" name="q" class="form-control" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Mã code hoặc tên chương trình...">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="couponFilterStatus">Trạng thái</label>
                <select id="couponFilterStatus" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Đang kích hoạt</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Tạm ngưng</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-light border flex-grow-1">Đặt lại</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Mã</th>
                        <th>Tên chương trình</th>
                        <th>Giảm</th>
                        <th>Đơn tối thiểu</th>
                        <th>Lượt dùng</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                        <tr>
                            <td><code class="fw-bold text-primary">{{ $coupon->code }}</code></td>
                            <td>{{ $coupon->name }}</td>
                            <td class="fw-semibold">
                                {{ $coupon->type === 'percent' ? ((int) $coupon->value . '%') : (number_format($coupon->value, 0, ',', '.') . 'đ') }}
                                @if($coupon->max_discount)
                                    <div class="small text-muted">Tối đa {{ number_format($coupon->max_discount, 0, ',', '.') }}đ</div>
                                @endif
                            </td>
                            <td>{{ number_format($coupon->min_order_amount, 0, ',', '.') }}đ</td>
                            <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? (' / ' . $coupon->usage_limit) : '' }}</td>
                            <td>
                                <span class="badge bg-{{ $coupon->is_active ? 'success' : 'secondary' }}">
                                    {{ $coupon->is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-warning" aria-label="Sửa mã {{ $coupon->code }}">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="d-inline" data-confirm-title="Xóa mã giảm giá" data-confirm="Xóa mã giảm giá {{ $coupon->code }}?" data-confirm-btn="Xóa">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Xóa mã {{ $coupon->code }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Chưa có mã giảm giá nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $coupons->links() }}
    </div>
</div>
@endsection
