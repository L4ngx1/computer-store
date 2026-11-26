@extends('layouts.site')

@section('title', 'Danh mục sản phẩm')

@section('content')
    @php
        $activeCategory = request('category');
        $activeBrand = request('brand');
        $activeOnSale = request()->boolean('on_sale');
        $activeInStock = request()->boolean('in_stock');
        $activeMinPrice = request('min_price');
        $activeMaxPrice = request('max_price');

        $activeFilters = array_filter([
            'category' => $activeCategory,
            'brand' => $activeBrand,
            'on_sale' => $activeOnSale ?: null,
            'in_stock' => $activeInStock ?: null,
            'min_price' => $activeMinPrice !== null && $activeMinPrice !== '' ? $activeMinPrice : null,
            'max_price' => $activeMaxPrice !== null && $activeMaxPrice !== '' ? $activeMaxPrice : null,
        ]);
        $activeFilterCount = count($activeFilters);
        $activeCatObj = $activeCategory ? $categories->firstWhere('slug', $activeCategory) : null;
        $activeBrandObj = $activeBrand ? $brands->firstWhere('slug', $activeBrand) : null;
    @endphp

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item active" aria-current="page">Danh mục sản phẩm</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Responsive Offcanvas-LG Bộ lọc -->
        <div class="col-12 col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="catalogFilterOffcanvas" aria-labelledby="catalogFilterLabel">
                <div class="offcanvas-header border-bottom">
                    <h2 class="offcanvas-title h5 fw-bold" id="catalogFilterLabel">Bộ lọc sản phẩm</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#catalogFilterOffcanvas" aria-label="Đóng bộ lọc"></button>
                </div>
                <div class="offcanvas-body p-0">
                    <div class="card border-0 shadow-sm rounded-4 w-100">
                        <div class="card-body p-4 vstack gap-4">
                            <!-- Tình trạng & Ưu đãi -->
                            <div>
                                <h2 class="h6 fw-bold mb-2">Trạng thái</h2>
                                <div class="d-grid gap-2 small">
                                    <a href="{{ route('client.catalog', array_merge(request()->except('page', 'on_sale'), $activeOnSale ? [] : ['on_sale' => 1], ['page' => 1])) }}"
                                       class="d-flex justify-content-between align-items-center px-2 py-1 rounded text-decoration-none {{ $activeOnSale ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary' }}">
                                        <span><i class="bi bi-tag me-1" aria-hidden="true"></i> Đang giảm giá</span>
                                        @if($activeOnSale)<i class="bi bi-check2" aria-hidden="true"></i>@endif
                                    </a>
                                    <a href="{{ route('client.catalog', array_merge(request()->except('page', 'in_stock'), $activeInStock ? [] : ['in_stock' => 1], ['page' => 1])) }}"
                                       class="d-flex justify-content-between align-items-center px-2 py-1 rounded text-decoration-none {{ $activeInStock ? 'bg-primary bg-opacity-10 text-primary fw-bold' : 'text-secondary' }}">
                                        <span><i class="bi bi-box-seam me-1" aria-hidden="true"></i> Chỉ hiện còn hàng</span>
                                        @if($activeInStock)<i class="bi bi-check2" aria-hidden="true"></i>@endif
                                    </a>
                                </div>
                            </div>

                            <!-- Khoảng giá -->
                            <div>
                                <h2 class="h6 fw-bold mb-2">Khoảng giá (VNĐ)</h2>
                                <form action="{{ route('client.catalog') }}" method="GET" class="vstack gap-2">
                                    @foreach(request()->except(['min_price', 'max_price', 'page']) as $k => $v)
                                        @if(is_scalar($v))
                                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                                        @endif
                                    @endforeach
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <input type="number" name="min_price" class="form-control form-control-sm tabular-nums" placeholder="Từ" min="0" step="500000" value="{{ $activeMinPrice }}" aria-label="Giá tối thiểu">
                                        </div>
                                        <div class="col-6">
                                            <input type="number" name="max_price" class="form-control form-control-sm tabular-nums" placeholder="Đến" min="0" step="500000" value="{{ $activeMaxPrice }}" aria-label="Giá tối đa">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">Áp dụng giá</button>
                                </form>
                            </div>

                            <!-- Danh mục -->
                            <div>
                                <h2 class="h6 fw-bold mb-2">Danh mục</h2>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                                    <input type="text" class="form-control border-0 bg-light" placeholder="Tìm danh mục..." id="categorySearch" aria-label="Tìm danh mục">
                                </div>
                                <div class="list-group list-group-flush custom-scrollbar" style="max-height: 210px; overflow-y: auto;">
                                    <a href="{{ route('client.catalog', array_merge(request()->except('category', 'page'), ['page' => 1])) }}" class="list-group-item list-group-item-action border-0 px-1 {{ !$activeCategory ? 'text-primary fw-bold' : 'text-secondary' }}">Tất cả sản phẩm</a>
                                    @foreach($categories as $category)
                                        <a href="{{ route('client.catalog', array_merge(request()->except('page'), ['category' => $category->slug, 'page' => 1])) }}" class="list-group-item list-group-item-action border-0 px-1 d-flex justify-content-between align-items-center category-item {{ $activeCategory == $category->slug ? 'text-primary fw-bold' : 'text-secondary' }}">
                                            <span class="text-truncate">{{ $category->name }}</span>
                                            <span class="badge rounded-pill text-bg-light text-secondary tabular-nums">{{ $category->products_count ?? 0 }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Thương hiệu -->
                            <div>
                                <h2 class="h6 fw-bold mb-2">Thương hiệu</h2>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                                    <input type="text" class="form-control border-0 bg-light" placeholder="Tìm thương hiệu..." id="brandSearch" aria-label="Tìm thương hiệu">
                                </div>
                                <div class="list-group list-group-flush custom-scrollbar" style="max-height: 210px; overflow-y: auto;">
                                    <a href="{{ route('client.catalog', array_merge(request()->except('brand', 'page'), ['page' => 1])) }}" class="list-group-item list-group-item-action border-0 px-1 {{ !$activeBrand ? 'text-primary fw-bold' : 'text-secondary' }}">Tất cả thương hiệu</a>
                                    @foreach($brands as $brand)
                                        <a href="{{ route('client.catalog', array_merge(request()->except('page'), ['brand' => $brand->slug, 'page' => 1])) }}" class="list-group-item list-group-item-action border-0 px-1 d-flex justify-content-between align-items-center brand-item {{ $activeBrand == $brand->slug ? 'text-primary fw-bold' : 'text-secondary' }}">
                                            <span class="text-truncate">{{ $brand->name }}</span>
                                            <span class="badge rounded-pill text-bg-light text-secondary tabular-nums">{{ $brand->products_count ?? 0 }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product List -->
        <div class="col-12 col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
                <div>
                    <h1 class="h3 fw-bold mb-1">
                        {{ $activeOnSale ? 'Sản phẩm đang ưu đãi' : ($activeCatObj?->name ?? 'Danh mục sản phẩm') }}
                    </h1>
                    <div class="small text-secondary tabular-nums">Tìm thấy {{ $products->total() }} sản phẩm phù hợp</div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#catalogFilterOffcanvas" aria-controls="catalogFilterOffcanvas">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i> Bộ lọc
                        @if($activeFilterCount > 0)
                            <span class="badge rounded-pill text-bg-primary ms-1">{{ $activeFilterCount }}</span>
                        @endif
                    </button>

                    <div class="btn-group btn-group-sm" role="group" aria-label="Chế độ hiển thị">
                        <button type="button" class="btn btn-outline-secondary active" id="viewGridBtn" aria-pressed="true" title="Xem dạng lưới">
                            <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="viewListBtn" aria-pressed="false" title="Xem dạng danh sách">
                            <i class="bi bi-list-ul" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <label for="sortSelect" class="form-label mb-0 text-nowrap small text-secondary">Sắp xếp:</label>
                        <select class="form-select form-select-sm rounded-pill px-3" id="sortSelect" onchange="window.location.href=this.value">
                            <option value="{{ route('client.catalog', array_merge(request()->query(), ['sort' => 'newest', 'page' => 1])) }}" {{ request('sort', 'newest') == 'newest' ? 'selected' : '' }}>Mới nhất</option>
                            <option value="{{ route('client.catalog', array_merge(request()->query(), ['sort' => 'price_asc', 'page' => 1])) }}" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Giá: Thấp đến Cao</option>
                            <option value="{{ route('client.catalog', array_merge(request()->query(), ['sort' => 'price_desc', 'page' => 1])) }}" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Giá: Cao xuống Thấp</option>
                        </select>
                    </div>
                </div>
            </div>

            @if($activeFilterCount > 0)
                <div class="d-flex flex-wrap align-items-center gap-2 mb-4" aria-label="Bộ lọc đang bật">
                    @if($activeCatObj)
                        <a href="{{ route('client.catalog', request()->except('category', 'page')) }}" class="active-filter-chip">
                            Danh mục: {{ $activeCatObj->name }} <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                    @if($activeBrandObj)
                        <a href="{{ route('client.catalog', request()->except('brand', 'page')) }}" class="active-filter-chip">
                            Hãng: {{ $activeBrandObj->name }} <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                    @if($activeOnSale)
                        <a href="{{ route('client.catalog', request()->except('on_sale', 'page')) }}" class="active-filter-chip">
                            Đang ưu đãi <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                    @if($activeInStock)
                        <a href="{{ route('client.catalog', request()->except('in_stock', 'page')) }}" class="active-filter-chip">
                            Còn hàng <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                    @if($activeMinPrice !== null && $activeMinPrice !== '' || $activeMaxPrice !== null && $activeMaxPrice !== '')
                        <a href="{{ route('client.catalog', request()->except(['min_price', 'max_price', 'page'])) }}" class="active-filter-chip tabular-nums">
                            Giá: {{ $activeMinPrice ? number_format((float)$activeMinPrice, 0, ',', '.') . 'đ' : '0đ' }} – {{ $activeMaxPrice ? number_format((float)$activeMaxPrice, 0, ',', '.') . 'đ' : '∞' }}
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                    <a href="{{ route('client.catalog') }}" class="btn btn-sm btn-link text-danger text-decoration-none fw-semibold ms-1">
                        Xóa tất cả
                    </a>
                </div>
            @endif

            @if($products->isEmpty())
                <div class="alert alert-light text-center p-5 rounded-4 border shadow-sm">
                    <i class="bi bi-box-seam display-4 text-secondary mb-3 d-block" aria-hidden="true"></i>
                    <h2 class="h5 fw-bold">Không tìm thấy sản phẩm nào!</h2>
                    <p class="text-secondary mb-3">Vui lòng thử bỏ bớt điều kiện lọc hoặc khám phá toàn bộ danh mục.</p>
                    <a href="{{ route('client.catalog') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">Xem tất cả sản phẩm</a>
                </div>
            @else
                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-4 mb-5 catalog-grid" id="catalogGrid">
                    @foreach($products as $product)
                        @include('partials.lucian.product-card', ['product' => $product])
                    @endforeach
                </div>

                <div class="d-flex justify-content-center">
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function addSearchFunctionality(inputId, itemClass) {
        const searchInput = document.getElementById(inputId);
        if (!searchInput) return;
        searchInput.addEventListener('input', function () {
            const filter = searchInput.value.toLowerCase();
            document.querySelectorAll('.' + itemClass).forEach(function (item) {
                const text = item.textContent || item.innerText;
                item.style.display = text.toLowerCase().indexOf(filter) > -1 ? '' : 'none';
            });
        });
    }

    addSearchFunctionality('categorySearch', 'category-item');
    addSearchFunctionality('brandSearch', 'brand-item');

    const grid = document.getElementById('catalogGrid');
    const gridBtn = document.getElementById('viewGridBtn');
    const listBtn = document.getElementById('viewListBtn');
    if (grid && gridBtn && listBtn) {
        function setCatalogView(mode) {
            const isList = mode === 'list';
            grid.classList.toggle('is-list-view', isList);
            gridBtn.classList.toggle('active', !isList);
            listBtn.classList.toggle('active', isList);
            gridBtn.setAttribute('aria-pressed', String(!isList));
            listBtn.setAttribute('aria-pressed', String(isList));
            try { localStorage.setItem('catalog_view', mode); } catch (e) {}
        }
        try {
            if (localStorage.getItem('catalog_view') === 'list') setCatalogView('list');
        } catch (e) {}
        gridBtn.addEventListener('click', () => setCatalogView('grid'));
        listBtn.addEventListener('click', () => setCatalogView('list'));
    }
});
</script>
@endpush
