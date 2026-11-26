@extends('layouts.site')

@section('title', 'So sánh sản phẩm')

@section('content')
<div class="py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">So sánh sản phẩm</h1>
            <p class="text-muted mb-0">Đối chiếu thông số kỹ thuật tối đa 4 sản phẩm cạnh nhau.</p>
        </div>
        @if($products->isNotEmpty())
            <div class="d-flex align-items-center gap-3">
                @if($products->count() >= 2)
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="diffOnlyToggle">
                        <label class="form-check-label small fw-semibold" for="diffOnlyToggle">Chỉ hiển thị điểm khác biệt</label>
                    </div>
                @endif
                <form action="{{ route('client.compare.clear') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-trash me-1"></i> Xóa tất cả
                    </button>
                </form>
            </div>
        @endif
    </div>

    @if($products->isEmpty())
        <div class="text-center py-5 bg-white rounded-4 shadow-sm">
            <i class="bi bi-sliders2 display-4 text-secondary mb-3 d-block"></i>
            <h2 class="h5 fw-bold">Chưa có sản phẩm nào để so sánh</h2>
            <p class="text-muted mb-4">Hãy nhấn nút biểu tượng so sánh trên thẻ sản phẩm hoặc trang chi tiết để thêm vào danh sách.</p>
            <a href="{{ route('client.catalog') }}" class="btn btn-primary rounded-pill px-4 fw-bold">Khám phá sản phẩm</a>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" id="compareTable">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 170px;">Tiêu chí</th>
                            @foreach($products as $product)
                                <th class="text-center p-3" style="min-width: 220px;">
                                    <div class="d-flex justify-content-end mb-2">
                                        <form action="{{ route('client.compare.toggle', $product->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-circle" aria-label="Gỡ {{ $product->name }}" title="Gỡ khỏi so sánh">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <a href="{{ route('client.product', $product->slug) }}" class="text-decoration-none text-dark d-block">
                                        <img src="{{ $product->thumbnail ?: '/images/placeholder-product.svg' }}" alt="{{ $product->name }}" class="img-fluid rounded mb-2" style="height: 120px; object-fit: contain;">
                                        <div class="fw-bold small mb-1">{{ $product->name }}</div>
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-compare-row>
                            <th class="bg-light">Giá bán</th>
                            @foreach($products as $product)
                                @php $eff = (float) ($product->sale_price ?? $product->price); @endphp
                                <td class="text-center" data-val="{{ $eff }}">
                                    <div class="fw-bold text-primary fs-6">{{ number_format($eff, 0, ',', '.') }}đ</div>
                                    @if($product->sale_price)
                                        <small class="text-muted text-decoration-line-through">{{ number_format($product->price, 0, ',', '.') }}đ</small>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        <tr data-compare-row>
                            <th class="bg-light">Danh mục</th>
                            @foreach($products as $product)
                                @php $catName = $product->category?->name ?? '-'; @endphp
                                <td class="text-center" data-val="{{ $catName }}">{{ $catName }}</td>
                            @endforeach
                        </tr>
                        <tr data-compare-row>
                            <th class="bg-light">Thương hiệu</th>
                            @foreach($products as $product)
                                @php $brandName = $product->brand?->name ?? 'Không có'; @endphp
                                <td class="text-center" data-val="{{ $brandName }}">{{ $brandName }}</td>
                            @endforeach
                        </tr>
                        <tr data-compare-row>
                            <th class="bg-light">Bảo hành</th>
                            @foreach($products as $product)
                                @php $warranty = $product->warranty_period ? ($product->warranty_period . ' tháng') : 'Không có'; @endphp
                                <td class="text-center" data-val="{{ $warranty }}">{{ $warranty }}</td>
                            @endforeach
                        </tr>
                        <tr data-compare-row>
                            <th class="bg-light">Tình trạng kho</th>
                            @foreach($products as $product)
                                @php $stockTxt = $product->stock > 0 ? ('Còn hàng (' . $product->stock . ')') : 'Hết hàng'; @endphp
                                <td class="text-center" data-val="{{ $stockTxt }}">
                                    <span class="badge bg-{{ $product->stock > 0 ? 'success' : 'danger' }}">{{ $stockTxt }}</span>
                                </td>
                            @endforeach
                        </tr>
                        @foreach($attributeNames as $attrName)
                            <tr data-compare-row>
                                <th class="bg-light">{{ $attrName }}</th>
                                @foreach($products as $product)
                                    @php
                                        $val = optional($product->attributes->firstWhere('name', $attrName))->value ?? '—';
                                    @endphp
                                    <td class="text-center" data-val="{{ $val }}">{{ $val }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th class="bg-light">Mua ngay</th>
                            @foreach($products as $product)
                                <td class="text-center p-3">
                                    <form action="{{ route('client.cart.add', $product->id) }}" method="POST" class="js-ajax-cart-form">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" {{ $product->stock <= 0 ? 'disabled' : '' }}>
                                            <i class="bi bi-cart-plus me-1"></i> Thêm vào giỏ
                                        </button>
                                    </form>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var toggle = document.getElementById('diffOnlyToggle');
    if (!toggle) return;
    toggle.addEventListener('change', function () {
        var onlyDiff = toggle.checked;
        document.querySelectorAll('#compareTable tr[data-compare-row]').forEach(function (row) {
            var vals = Array.from(row.querySelectorAll('td[data-val]')).map(function (td) { return td.dataset.val; });
            var allSame = vals.length > 1 && vals.every(function (v) { return v === vals[0]; });
            row.hidden = onlyDiff && allSame;
        });
    });
})();
</script>
@endpush
