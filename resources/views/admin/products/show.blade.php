@extends('admin.master')

@section('title', 'Chi tiết sản phẩm')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <p class="text-uppercase text-muted small mb-1">Quản trị / Sản phẩm</p>
            <h1 class="h3 mb-0">Chi tiết Sản phẩm</h1>
        </div>
        <div class="d-flex gap-2">
            <a data-admin-modal data-modal-title="Chỉnh sửa sản phẩm" href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Sửa
            </a>
            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Quay lại
            </a>
        </div>
    </div>

    @php $displayThumbnail = $product->thumbnail ?: '/images/placeholder-product.svg'; @endphp

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">
                    <div class="mb-3">
                        <img id="mainImage"
                             src="{{ $displayThumbnail }}"
                             alt="{{ $product->name }}"
                             class="img-fluid rounded"
                             style="width: 100%; height: 280px; object-fit: cover;">
                    </div>

                    <div class="d-flex gap-2 flex-wrap justify-content-center">
                        <button type="button" class="gallery-thumb active-thumb" data-switch-image="{{ $displayThumbnail }}" aria-label="Xem ảnh chính">
                            <img src="{{ $displayThumbnail }}" alt="{{ $product->name }}" class="img-fluid rounded" style="width:100%; height:100%; object-fit:cover;">
                        </button>

                        @foreach($product->images as $image)
                            <button type="button" class="gallery-thumb" data-switch-image="{{ $image->image_path }}" aria-label="Xem ảnh chi tiết">
                                <img src="{{ $image->image_path }}" alt="{{ $product->name }}" class="img-fluid rounded" style="width:100%; height:100%; object-fit:cover;">
                            </button>
                        @endforeach
                    </div>

                    <div class="text-center mt-3">
                        <p class="text-muted small mb-1">ID sản phẩm: {{ $product->id }} &nbsp;|&nbsp; {{ $product->images->count() }} ảnh chi tiết</p>
                        <h5 class="card-title mb-1">{{ $product->name }}</h5>
                        <p class="text-muted mb-0"><code>{{ $product->sku }}</code></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Thông tin cơ bản</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Tên Sản phẩm</span>
                            <p class="mb-0 fw-semibold">{{ $product->name }}</p>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">SKU</span>
                            <p class="mb-0"><code>{{ $product->sku }}</code></p>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Slug</span>
                            <p class="mb-0"><code>{{ $product->slug }}</code></p>
                        </div>
                        @if($product->summary)
                            <div class="col-12">
                                <span class="text-muted small d-block">Mô tả ngắn</span>
                                <p class="mb-0">{{ $product->summary }}</p>
                            </div>
                        @endif
                        @if($product->description)
                            <div class="col-12">
                                <span class="text-muted small d-block">Mô tả chi tiết</span>
                                <p class="mb-0">{{ $product->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Bảo hành</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Bảo hành chính hãng</span>
                            <p class="mb-0">{{ $product->warranty_period ? $product->warranty_period . ' tháng' : '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Giá &amp; Kho hàng</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Giá gốc</span>
                            <p class="mb-0 fs-5 fw-semibold">{{ number_format((float) $product->price, 0, ',', '.') }} ₫</p>
                        </div>
                        @if($product->sale_price)
                            <div class="col-md-4">
                                <span class="text-muted small d-block">Giá khuyến mãi</span>
                                <p class="mb-0 fs-5 fw-semibold text-success">{{ number_format((float) $product->sale_price, 0, ',', '.') }} ₫</p>
                            </div>
                            @if($product->price > 0 && $product->sale_price < $product->price)
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Tiết kiệm</span>
                                    <p class="mb-0 fs-5 fw-semibold text-danger">-{{ round((($product->price - $product->sale_price) / $product->price) * 100) }}%</p>
                                </div>
                            @endif
                        @endif
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Số lượng tồn kho</span>
                            <p class="mb-0">
                                <span class="badge bg-{{ $product->stock > 0 ? 'success' : 'danger' }}">{{ $product->stock }} cái</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Phân loại</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Danh mục</span>
                            <p class="mb-0"><span class="badge bg-primary">{{ $product->category?->name ?? '-' }}</span></p>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Thương hiệu</span>
                            <p class="mb-0"><span class="badge bg-info">{{ $product->brand?->name ?? 'Không có' }}</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Trạng thái</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Bán hàng</span>
                            <p class="mb-0">
                                @if($product->is_active)
                                    <span class="badge bg-success">Đang bán</span>
                                @else
                                    <span class="badge bg-secondary">Đã ẩn</span>
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Nổi bật</span>
                            <p class="mb-0">
                                <span class="badge bg-{{ $product->is_featured ? 'warning' : 'light text-dark' }}">
                                    {{ $product->is_featured ? 'Nổi bật' : 'Thường' }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            @if($product->attributes && $product->attributes->count() > 0)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Thuộc tính</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tbody>
                                @foreach($product->attributes as $attr)
                                    <tr>
                                        <td class="fw-semibold">{{ $attr->name }}</td>
                                        <td>{{ $attr->value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($product->inventoryMovements && $product->inventoryMovements->count() > 0)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Lịch sử biến động tồn kho</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Loại</th>
                                    <th>Thay đổi</th>
                                    <th>Ghi chú</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($product->inventoryMovements as $movement)
                                    <tr>
                                        <td class="small text-muted text-nowrap">{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $movement->type }}</span></td>
                                        <td class="fw-bold {{ $movement->quantity >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $movement->quantity >= 0 ? '+' . $movement->quantity : $movement->quantity }}
                                        </td>
                                        <td class="small">{{ $movement->note ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Thông tin hệ thống</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Tạo lúc</span>
                            <p class="mb-0">{{ $product->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Cập nhật lúc</span>
                            <p class="mb-0">{{ $product->updated_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
