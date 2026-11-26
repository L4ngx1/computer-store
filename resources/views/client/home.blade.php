@extends('layouts.site')

@section('title', 'Trang chủ - Cửa hàng máy tính')

@section('content')
    <!-- Split Tech-Store Hero -->
    <section class="mb-5" aria-label="Sản phẩm nổi bật">
        @if($featuredProducts->count() >= 1)
            @php $heroSlides = $featuredProducts->take(3); @endphp
            <div id="heroCarousel" class="carousel slide hero-split-shell" data-bs-ride="carousel">
                <div class="carousel-inner">
                    @foreach($heroSlides as $key => $product)
                        @php
                            $hasDiscount = $product->sale_price && $product->price > 0 && $product->sale_price < $product->price;
                            $discountPct = $hasDiscount ? round((($product->price - $product->sale_price) / $product->price) * 100) : 0;
                        @endphp
                        <div class="carousel-item {{ $key === 0 ? 'active' : '' }}">
                            <div class="hero-split-slide">
                                <div class="row g-4 align-items-center">
                                    <div class="col-12 col-lg-7 order-2 order-lg-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                            @if($product->brand)
                                                <span class="badge rounded-pill text-bg-secondary bg-opacity-25 text-dark px-3 py-2">{{ $product->brand->name }}</span>
                                            @endif
                                            @if($hasDiscount)
                                                <span class="badge rounded-pill text-bg-danger px-3 py-2 tabular-nums">
                                                    Giảm {{ $discountPct }}%
                                                </span>
                                            @endif
                                            @if($product->warranty_period)
                                                <span class="small text-secondary tabular-nums">Bảo hành {{ $product->warranty_period }} tháng</span>
                                            @endif
                                        </div>

                                        @if($key === 0)
                                            <h1 class="display-6 fw-bold mb-2">{{ $product->name }}</h1>
                                        @else
                                            <h2 class="display-6 fw-bold mb-2">{{ $product->name }}</h2>
                                        @endif

                                        <p class="text-secondary mb-4">
                                            {{ \Illuminate\Support\Str::limit($product->summary ?: 'Hiệu năng ổn định, linh kiện chính hãng, sẵn sàng cho công việc và gaming.', 140) }}
                                        </p>

                                        <div class="d-flex align-items-baseline gap-3 mb-4 tabular-nums flex-wrap">
                                            @if($hasDiscount)
                                                <span class="h2 fw-bold text-danger mb-0">{{ number_format($product->sale_price, 0, ',', '.') }}đ</span>
                                                <span class="h5 text-muted text-decoration-line-through mb-0">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                                            @else
                                                <span class="h2 fw-bold text-primary mb-0">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('client.product', $product->slug) }}" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold">
                                                Xem chi tiết <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('client.catalog') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 fw-semibold">
                                                Khám phá danh mục
                                            </a>
                                        </div>
                                    </div>

                                    <div class="col-12 col-lg-5 order-1 order-lg-2">
                                        <a href="{{ route('client.product', $product->slug) }}" class="hero-split-media d-block text-decoration-none">
                                            <img src="{{ $product->thumbnail ?: '/images/placeholder-product.svg' }}"
                                                 width="420"
                                                 height="290"
                                                 @if($key === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif
                                                 decoding="async"
                                                 alt="{{ $product->name }}">
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($heroSlides->count() > 1)
                    <div class="hero-nav-controls">
                        <div class="hero-nav-dots carousel-indicators position-static m-0">
                            @foreach($heroSlides as $key => $product)
                                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="{{ $key }}" class="{{ $key === 0 ? 'active' : '' }}" aria-current="{{ $key === 0 ? 'true' : 'false' }}" aria-label="Slide {{ $key + 1 }}"></button>
                            @endforeach
                        </div>
                        <div class="hero-nav-btns">
                            <button class="hero-nav-btn" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" aria-label="Slide trước">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </button>
                            <button class="hero-nav-btn" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" aria-label="Slide tiếp">
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="hero-split-shell hero-split-slide text-center">
                <h1 class="display-5 fw-bold mb-3">Computer Store</h1>
                <p class="lead text-secondary mb-4 mx-auto" style="max-width: 620px;">
                    PC, Laptop và linh kiện công nghệ chính hãng với mức giá tối ưu.
                </p>
                <a href="{{ route('client.catalog') }}" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold">Mua sắm ngay</a>
            </div>
        @endif
    </section>

    <!-- Danh mục nổi bật -->
    @php
        $categoryIcons = [
            'pc-gaming' => 'bi-controller',
            'pc-van-phong' => 'bi-pc-display',
            'pc-workstation' => 'bi-cpu',
            'pc-dong-bo' => 'bi-hdd-stack',
            'laptop' => 'bi-laptop',
            'laptop-gaming' => 'bi-gpu-card',
            'laptop-van-phong' => 'bi-laptop',
            'laptop-do-hoa' => 'bi-palette',
            'thiet-bi-mang' => 'bi-router',
            'linh-kien' => 'bi-motherboard',
        ];
    @endphp
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h4 fw-bold mb-0">Danh mục nổi bật</h2>
            <a href="{{ route('client.catalog') }}" class="small fw-semibold text-decoration-none">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3 text-center">
            @foreach($categories as $category)
                @php $catIcon = $categoryIcons[$category->slug] ?? 'bi-grid'; @endphp
                <div class="col">
                    <a href="{{ route('client.catalog', ['category' => $category->slug]) }}" class="text-decoration-none d-block h-100">
                        <div class="card h-100 category-tile">
                            <div class="card-body p-3 d-flex flex-column align-items-center justify-content-center">
                                <span class="category-icon-wrap mb-2" aria-hidden="true">
                                    <i class="bi {{ $catIcon }}"></i>
                                </span>
                                <h3 class="h6 text-dark fw-bold mb-1">{{ $category->name }}</h3>
                                <span class="small text-muted tabular-nums">{{ $category->products_count ?? 0 }} sản phẩm</span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Thương hiệu đối tác -->
    @if($brands->isNotEmpty())
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h4 fw-bold mb-0">Thương hiệu đối tác</h2>
            <span class="small text-secondary">Phân phối chính hãng</span>
        </div>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-2 align-items-center">
            @foreach($brands as $brand)
                <div class="col">
                    <a href="{{ route('client.catalog', ['brand' => $brand->slug]) }}" title="{{ $brand->name }}" class="brand-logo-tile text-decoration-none">
                        <span class="brand-logo-dot" aria-hidden="true"></span>
                        <span class="brand-logo-name">{{ $brand->name }}</span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Sản phẩm nổi bật -->
    @php $featuredChunks = $featuredProducts->chunk(4); @endphp
    <section class="mb-5 position-relative">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
            <h2 class="h4 fw-bold mb-0">Sản phẩm nổi bật</h2>
            <div class="d-flex align-items-center gap-2">
                @if($featuredChunks->count() > 1)
                    <button class="hero-nav-btn" type="button" data-bs-target="#featuredProductsCarousel" data-bs-slide="prev" aria-label="Sản phẩm nổi bật trước">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button class="hero-nav-btn" type="button" data-bs-target="#featuredProductsCarousel" data-bs-slide="next" aria-label="Sản phẩm nổi bật tiếp">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </div>
        <div id="featuredProductsCarousel" class="carousel slide" data-bs-ride="false">
            <div class="carousel-inner">
                @forelse($featuredChunks as $key => $chunk)
                    <div class="carousel-item {{ $key === 0 ? 'active' : '' }}">
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                            @foreach($chunk as $product)
                                @include('partials.lucian.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-muted">Không có sản phẩm nổi bật nào.</p>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Sản phẩm mới nhất -->
    @php $newChunks = $newProducts->chunk(4); @endphp
    <section class="mb-5 position-relative">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
            <h2 class="h4 fw-bold mb-0">Sản phẩm mới nhất</h2>
            <div class="d-flex align-items-center gap-2">
                @if($newChunks->count() > 1)
                    <button class="hero-nav-btn" type="button" data-bs-target="#newProductsCarousel" data-bs-slide="prev" aria-label="Sản phẩm mới trước">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button class="hero-nav-btn" type="button" data-bs-target="#newProductsCarousel" data-bs-slide="next" aria-label="Sản phẩm mới tiếp">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </div>
        <div id="newProductsCarousel" class="carousel slide" data-bs-ride="false">
            <div class="carousel-inner">
                @forelse($newChunks as $key => $chunk)
                    <div class="carousel-item {{ $key === 0 ? 'active' : '' }}">
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                            @foreach($chunk as $product)
                                @include('partials.lucian.product-card', ['product' => $product, 'badge' => 'Mới'])
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-muted">Không có sản phẩm mới nào.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
