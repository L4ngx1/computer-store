@extends('admin.master')

@section('title', isset($coupon) ? 'Sửa mã giảm giá' : 'Tạo mã giảm giá')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="text-uppercase text-muted small mb-1">Quản trị / Khuyến mãi</p>
        <h1 class="h3 mb-0">{{ isset($coupon) ? 'Chỉnh sửa mã ' . $coupon->code : 'Tạo mã giảm giá mới' }}</h1>
    </div>
    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Quay lại</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ isset($coupon) ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
            @csrf
            @if(isset($coupon))
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="code" class="form-label">Mã code <span class="text-danger">*</span></label>
                    <input type="text" id="code" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code', $coupon->code ?? '') }}" required>
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label for="name" class="form-label">Tên chương trình <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $coupon->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="type" class="form-label">Loại giảm giá <span class="text-danger">*</span></label>
                    <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                        <option value="percent" {{ old('type', $coupon->type ?? 'percent') === 'percent' ? 'selected' : '' }}>Theo phần trăm (%)</option>
                        <option value="fixed" {{ old('type', $coupon->type ?? '') === 'fixed' ? 'selected' : '' }}>Số tiền cố định (đ)</option>
                    </select>
                    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="value" class="form-label">Giá trị giảm <span class="text-danger">*</span></label>
                    <input type="number" id="value" name="value" class="form-control @error('value') is-invalid @enderror" value="{{ old('value', $coupon->value ?? '') }}" min="1" step="0.01" required>
                    @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="max_discount" class="form-label">Giảm tối đa (nếu %)</label>
                    <input type="number" id="max_discount" name="max_discount" class="form-control @error('max_discount') is-invalid @enderror" value="{{ old('max_discount', $coupon->max_discount ?? '') }}" min="0" step="1000">
                    @error('max_discount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="min_order_amount" class="form-label">Đơn tối thiểu (đ)</label>
                    <input type="number" id="min_order_amount" name="min_order_amount" class="form-control @error('min_order_amount') is-invalid @enderror" value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}" min="0" step="1000">
                    @error('min_order_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="usage_limit" class="form-label">Giới hạn lượt dùng</label>
                    <input type="number" id="usage_limit" name="usage_limit" class="form-control @error('usage_limit') is-invalid @enderror" value="{{ old('usage_limit', $coupon->usage_limit ?? '') }}" min="1">
                    @error('usage_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {{ old('is_active', $coupon->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Kích hoạt</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ isset($coupon) ? 'Lưu thay đổi' : 'Tạo mã giảm giá' }}</button>
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection
