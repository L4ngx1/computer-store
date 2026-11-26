<!-- Lucian UX/UI Prompt #441 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#441 -->
<!-- Lucian UX/UI Prompt #442 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#442 -->

@php
    $isWished = in_array((int) $product->id, $wishlistedIds ?? [], true);
    $isCompared = in_array((int) $product->id, $compareIds ?? [], true);
    $badgeText = $badge ?? null;
    $avgRating = round((float) ($product->approved_reviews_avg_rating ?? 0), 1);
    $reviewCount = (int) ($product->approved_reviews_count ?? 0);
@endphp

<div class="col">
    <div class="card h-100 u441-card overflow-hidden position-relative ux" data-product-card="{{ $product->id }}">
        <div class="u441-actions">
            @auth
                <button type="button"
                        class="u441-wl js-wishlist-toggle"
                        data-url="{{ route('client.wishlist.toggle', $product->id) }}"
                        aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                        aria-label="Yêu thích {{ $product->name }}"
                        title="Yêu thích">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7.5-4.4-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.6-7.5 10-7.5 10z"/></svg>
                    <i></i><b style="--a:0deg"></b><b style="--a:60deg;--c:var(--ux-warn)"></b><b style="--a:120deg"></b><b style="--a:180deg;--c:var(--ux-warn)"></b><b style="--a:240deg"></b><b style="--a:300deg;--c:var(--ux-warn)"></b>
                </button>
            @endauth
            <button type="button"
                    class="u441-cmp js-compare-toggle"
                    data-url="{{ route('client.compare.toggle', $product->id) }}"
                    aria-pressed="{{ $isCompared ? 'true' : 'false' }}"
                    aria-label="So sánh {{ $product->name }}"
                    title="So sánh sản phẩm">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
            </button>
        </div>

        <a href="{{ route('client.product', $product->slug) }}" class="text-decoration-none text-dark">
            <div class="product-image-container">
                <img src="{{ $product->thumbnail ?: '/images/placeholder-product.svg' }}"
                     class="product-image js-card-thumb"
                     loading="lazy"
                     decoding="async"
                     width="320"
                     height="320"
                     alt="{{ $product->name }}">
            </div>
            @if($product->sale_price && $product->price > 0 && $product->sale_price < $product->price)
                <span class="position-absolute top-0 start-0 badge bg-danger m-3 px-2 py-1 rounded-pill shadow-sm tabular-nums">
                    -{{ round((($product->price - $product->sale_price) / $product->price) * 100) }}%
                </span>
            @elseif($badgeText)
                <span class="position-absolute top-0 start-0 badge bg-primary m-3 px-2 py-1 rounded-pill shadow-sm">{{ $badgeText }}</span>
            @endif
        </a>

        <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center small text-muted mb-1 gap-2">
                <span class="text-truncate">{{ $product->category->name ?? 'Không phân loại' }}</span>
                @if($product->warranty_period)
                    <span class="text-nowrap tabular-nums">BH {{ $product->warranty_period }}T</span>
                @endif
            </div>
            <a href="{{ route('client.product', $product->slug) }}" class="text-decoration-none text-dark">
                <h3 class="h6 fw-bold mb-2 text-truncate-2">{{ $product->name }}</h3>
            </a>

            @if($reviewCount > 0 || $product->stock <= 5)
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2 small">
                    @if($reviewCount > 0)
                        <span class="rating-inline-stars" aria-label="Đánh giá {{ $avgRating }} sao">
                            <i class="bi bi-star-fill" aria-hidden="true"></i>
                            <span>{{ number_format($avgRating, 1) }}</span>
                            <span class="text-muted">({{ $reviewCount }})</span>
                        </span>
                    @else
                        <span></span>
                    @endif

                    @if($product->stock <= 0)
                        <span class="badge text-bg-danger bg-opacity-75 rounded-pill" style="font-size: .7rem;">Hết hàng</span>
                    @elseif($product->stock <= 5)
                        <span class="badge text-bg-warning rounded-pill tabular-nums" style="font-size: .7rem;">Còn {{ $product->stock }}</span>
                    @endif
                </div>
            @endif

            <div class="mt-auto">
                <div class="u441-price-wrap mb-2">
                    @if($product->sale_price)
                        <div class="d-flex align-items-baseline gap-2 flex-wrap">
                            <span class="fw-bold text-danger fs-5">{{ number_format($product->sale_price, 0, ',', '.') }}đ</span>
                            <span class="text-muted text-decoration-line-through small">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                        </div>
                    @else
                        <div class="fw-bold text-primary fs-5">{{ number_format($product->price, 0, ',', '.') }}đ</div>
                    @endif
                </div>
                <form action="{{ route('client.cart.add', $product->id) }}" method="POST" class="js-ajax-cart-form">
                    @csrf
                    <button type="submit" class="u441-add" {{ $product->stock <= 0 ? 'disabled' : '' }}>
                        <span>
                            <i class="bi bi-cart-plus" aria-hidden="true"></i>
                            {{ $product->stock <= 0 ? 'Hết hàng' : 'Thêm vào giỏ' }}
                        </span>
                        <span aria-hidden="true">
                            <i class="bi bi-check2"></i> Đã thêm
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
