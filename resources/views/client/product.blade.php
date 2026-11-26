@extends('layouts.site')

@section('title', $product->name)

@section('content')
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="{{ route('client.catalog') }}" class="text-decoration-none">Danh mục</a></li>
            @if($product->category)
                <li class="breadcrumb-item"><a href="{{ route('client.catalog', ['category' => $product->category->slug]) }}" class="text-decoration-none">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-5 mb-5">
        <div class="col-12 col-md-6">
            <div class="card border-0 rounded-4 overflow-hidden shadow-sm bg-white mb-3">
                <div class="card-body p-0 text-center position-relative">
                    @if($product->sale_price && $product->price > 0 && $product->sale_price < $product->price)
                        <span class="position-absolute top-0 start-0 badge bg-danger m-3 px-3 py-2 rounded-pill shadow-sm fs-6 z-1 tabular-nums">
                            Giảm {{ round((($product->price - $product->sale_price) / $product->price) * 100) }}%
                        </span>
                    @endif
                    <button type="button" class="d-block w-100 border-0 p-0 bg-transparent position-relative" id="openProductLightboxBtn" style="cursor: zoom-in;" aria-label="Phóng to ảnh sản phẩm">
                        <img src="{{ $product->thumbnail ?: '/images/placeholder-product.svg' }}" alt="{{ $product->name }}" class="main-product-image" id="mainProductImage" width="520" height="450">
                        <span class="product-zoom-pill position-absolute bottom-0 end-0 m-3 rounded-pill px-3 py-1 small fw-semibold" style="top: auto; background: rgba(15, 23, 42, 0.72); color: #fff; backdrop-filter: blur(4px);">
                            <i class="bi bi-arrows-fullscreen me-1" aria-hidden="true"></i>Phóng to
                        </span>
                    </button>
                </div>
            </div>

            @if($product->images->count() > 0 || $product->thumbnail)
                <div class="row g-2" id="thumbnail-gallery">
                    @if($product->thumbnail)
                        <div class="col-auto">
                            <button type="button" class="product-thumbnail-item active p-0 bg-white" data-product-thumb data-image-src="{{ $product->thumbnail }}" aria-label="Xem ảnh chính">
                                <img src="{{ $product->thumbnail }}" alt="{{ $product->name }}">
                            </button>
                        </div>
                    @endif
                    @foreach($product->images as $img)
                        <div class="col-auto">
                            <button type="button" class="product-thumbnail-item p-0 bg-white" data-product-thumb data-image-src="{{ $img->image_path }}" aria-label="Xem ảnh chi tiết">
                                <img src="{{ $img->image_path }}" alt="{{ $product->name }}">
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-12 col-md-6">
            <h1 class="h2 fw-bold mb-3">{{ $product->name }}</h1>

            <div class="d-flex align-items-center gap-3 mb-4 small text-secondary flex-wrap">
                <div>Thương hiệu:
                    @if($product->brand)
                        <a href="{{ route('client.catalog', ['brand' => $product->brand->slug]) }}" class="fw-bold text-decoration-none">{{ $product->brand->name }}</a>
                    @else
                        <span class="fw-semibold text-dark">Không có thương hiệu</span>
                    @endif
                </div>
                <div class="vr"></div>
                <div>SKU: <span class="fw-bold text-dark">{{ $product->sku ?? 'N/A' }}</span></div>
                <div class="vr"></div>
                <div>Bảo hành:
                    @if($product->warranty_period)
                        <span class="fw-bold text-dark">{{ $product->warranty_period }} tháng</span>
                    @else
                        <span class="text-muted">Không có</span>
                    @endif
                </div>
                <div class="vr"></div>
                <div>Tình trạng:
                    @if($product->stock > 0)
                        <span class="badge bg-success rounded-pill px-2">Còn hàng ({{ $product->stock }})</span>
                    @else
                        <span class="badge bg-danger rounded-pill px-2">Hết hàng</span>
                    @endif
                </div>
            </div>

            <div class="mb-4">
                @if($product->sale_price)
                    <div class="d-flex align-items-end gap-3">
                        <div class="display-5 fw-bold text-danger">{{ number_format($product->sale_price, 0, ',', '.') }}đ</div>
                        <div class="h4 text-muted text-decoration-line-through mb-1">{{ number_format($product->price, 0, ',', '.') }}đ</div>
                    </div>
                @else
                    <div class="display-5 fw-bold text-primary">{{ number_format($product->price, 0, ',', '.') }}đ</div>
                @endif
            </div>

            <div class="card border-0 bg-light rounded-4 mb-4">
                <div class="card-body p-4">
                    <p class="mb-0 text-secondary lh-lg">{{ $product->summary ?? 'Chưa có mô tả ngắn gọn cho sản phẩm này.' }}</p>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-5" id="primaryBuyActions">
                <form action="{{ route('client.cart.add', $product->id) }}" method="POST" class="flex-grow-1 js-ajax-cart-form">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold" {{ $product->stock <= 0 ? 'disabled' : '' }}>
                        <i class="bi bi-cart-plus me-1" aria-hidden="true"></i> {{ $product->stock <= 0 ? 'Hết hàng' : 'Thêm vào giỏ' }}
                    </button>
                </form>
                <form action="{{ route('client.cart.add', $product->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="buy_now" value="1">
                    <button type="submit" class="btn btn-dark btn-lg rounded-pill fw-bold px-4" {{ $product->stock <= 0 ? 'disabled' : '' }}>
                        Mua ngay
                    </button>
                </form>
                <button type="button" id="wishlistBtn" class="btn btn-outline-danger btn-lg rounded-pill px-4 {{ $isWishlisted ? 'text-danger' : '' }}" aria-label="Yêu thích" data-product-id="{{ $product->id }}">
                    <i class="bi {{ $isWishlisted ? 'bi-heart-fill text-danger' : 'bi-heart' }}" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-lg rounded-pill px-4 js-compare-toggle" data-url="{{ route('client.compare.toggle', $product->id) }}" aria-pressed="{{ in_array((int) $product->id, $compareIds ?? [], true) ? 'true' : 'false' }}" aria-label="So sánh sản phẩm" title="So sánh sản phẩm">
                    <i class="bi bi-sliders2" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="row mb-5">
        <div class="col-12">
            <ul class="nav nav-pills mb-4 border-bottom pb-3 gap-2" id="pills-tab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill fw-bold px-4" id="pills-desc-tab" data-bs-toggle="pill" data-bs-target="#pills-desc" type="button" role="tab" aria-controls="pills-desc" aria-selected="true">Mô tả chi tiết</button>
                </li>
                @if($product->attributes->count() > 0)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill fw-bold px-4" id="pills-attr-tab" data-bs-toggle="pill" data-bs-target="#pills-attr" type="button" role="tab" aria-controls="pills-attr" aria-selected="false">Thông số kỹ thuật</button>
                    </li>
                @endif
            </ul>
            <div class="tab-content bg-white p-4 rounded-4 shadow-sm" id="pills-tabContent">
                <div class="tab-pane fade show active lh-lg" id="pills-desc" role="tabpanel">
                    {!! nl2br(e($product->description ?? 'Chưa có mô tả chi tiết cho sản phẩm này.')) !!}
                </div>
                @if($product->attributes->count() > 0)
                    <div class="tab-pane fade" id="pills-attr" role="tabpanel">
                        <table class="table table-striped table-hover border mb-0">
                            <tbody>
                                @foreach($product->attributes as $attr)
                                    <tr>
                                        <th class="w-25 bg-light">{{ $attr->name }}</th>
                                        <td>{{ $attr->value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Phần đánh giá sản phẩm --}}
    <section id="reviews" class="bg-white p-4 p-md-5 rounded-4 shadow-sm mb-5" aria-labelledby="reviews-heading">
        <h2 id="reviews-heading" class="h4 fw-bold mb-4">Đánh giá sản phẩm</h2>

        <div class="row g-4 mb-4">
            <div class="col-12 col-md-4">
                @include('partials.lucian.rating-summary')
            </div>

            <div class="col-12 col-md-8">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @auth
                    @if ($myReview)
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-1"></i>
                            Bạn đã đánh giá sản phẩm này.
                            @if (! $myReview->is_approved)
                                <span class="fw-semibold">Trạng thái: đang chờ kiểm duyệt.</span>
                            @else
                                <span class="fw-semibold">Trạng thái: đã duyệt hiển thị.</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('client.reviews.update', $myReview->id) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="my-rating">Điểm đánh giá của bạn</label>
                                <select class="form-select @error('rating') is-invalid @enderror" id="my-rating" name="rating" required>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" {{ (int) old('rating', $myReview->rating) === $i ? 'selected' : '' }}>{{ $i }} sao</option>
                                    @endfor
                                </select>
                                @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="my-comment">Nội dung đánh giá</label>
                                <textarea class="form-control @error('comment') is-invalid @enderror" id="my-comment" name="comment" rows="3" minlength="10" maxlength="2000" required>{{ old('comment', $myReview->comment) }}</textarea>
                                @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-4">Cập nhật đánh giá</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('client.reviews.destroy', $myReview->id) }}" class="mt-2" data-confirm-title="Xóa đánh giá" data-confirm="Bạn có chắc muốn xóa đánh giá này?" data-confirm-btn="Xóa">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-link text-danger p-0 text-decoration-none">Xóa đánh giá</button>
                        </form>
                    @else
                        <h3 class="h5 fw-bold mb-3">Viết đánh giá của bạn</h3>
                        <form method="POST" action="{{ route('client.reviews.store', $product->id) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="rating">Điểm đánh giá <span class="text-danger">*</span></label>
                                <select class="form-select @error('rating') is-invalid @enderror" id="rating" name="rating" required>
                                    <option value="">— Chọn số sao —</option>
                                    <option value="5" {{ old('rating') == 5 ? 'selected' : '' }}>5 sao — Rất hài lòng</option>
                                    <option value="4" {{ old('rating') == 4 ? 'selected' : '' }}>4 sao — Hài lòng</option>
                                    <option value="3" {{ old('rating') == 3 ? 'selected' : '' }}>3 sao — Bình thường</option>
                                    <option value="2" {{ old('rating') == 2 ? 'selected' : '' }}>2 sao — Không hài lòng</option>
                                    <option value="1" {{ old('rating') == 1 ? 'selected' : '' }}>1 sao — Rất tệ</option>
                                </select>
                                @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="comment">Nội dung đánh giá <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('comment') is-invalid @enderror" id="comment" name="comment" rows="3" minlength="10" maxlength="2000" placeholder="Chia sẻ trải nghiệm của bạn về sản phẩm (tối thiểu 10 ký tự)..." required>{{ old('comment') }}</textarea>
                                @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary rounded-pill px-4">
                                <i class="bi bi-send me-1"></i> Gửi đánh giá
                            </button>
                        </form>
                    @endif
                @else
                    <div class="alert alert-light border text-center py-4 mb-0">
                        <i class="bi bi-chat-square-text display-6 text-secondary"></i>
                        <p class="mt-2 mb-3">Vui lòng <a href="{{ route('login.form') }}" class="fw-semibold">đăng nhập</a> để viết đánh giá cho sản phẩm này.</p>
                    </div>
                @endauth
            </div>
        </div>

        <h3 class="h5 fw-bold mb-3 border-top pt-4">Nhận xét từ khách hàng</h3>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @forelse ($reviews as $review)
            <article class="border-bottom pb-3 mb-3">
                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                    <span class="fw-bold">{{ $review->user->name ?? 'Khách hàng' }}</span>
                    @if ($review->user_id && in_array($review->user_id, $verifiedReviewerIds ?? [], true))
                        <span class="badge bg-success rounded-pill"><i class="bi bi-patch-check me-1"></i>Đã mua hàng</span>
                    @endif
                    <span class="text-muted small ms-auto">{{ $review->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <div class="mb-1" aria-label="Đánh giá {{ $review->rating }} trên 5 sao">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="bi {{ $i <= $review->rating ? 'bi-star-fill text-warning' : 'bi-star text-secondary' }}"></i>
                    @endfor
                </div>
                <p class="mb-0">{{ $review->comment }}</p>
            </article>
        @empty
            <div class="alert alert-light border text-center py-4">
                <i class="bi bi-chat-square display-6 text-secondary"></i>
                <p class="mt-2 mb-0">Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên đánh giá!</p>
            </div>
        @endforelse

        <div class="d-flex justify-content-center mt-3">
            {{ $reviews->fragment('reviews')->links() }}
        </div>
    </section>

    @if($relatedProducts->count() > 0)
    <div class="mb-5">
        <h2 class="h4 fw-bold mb-4 border-bottom pb-2">Sản phẩm liên quan</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            @foreach($relatedProducts as $related)
                @include('partials.lucian.product-card', ['product' => $related])
            @endforeach
        </div>
    </div>
    @endif

    <section class="mb-5 d-none" id="recentProductsSection" aria-labelledby="recentProductsHeading">
        <h2 id="recentProductsHeading" class="h4 fw-bold mb-4 border-bottom pb-2">Sản phẩm đã xem gần đây</h2>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3" id="recentProductsGrid"></div>
    </section>

    <!-- Sticky Mobile Buy Bar -->
    <div class="sticky-buy-bar d-md-none" id="stickyMobileBuyBar" aria-hidden="true">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="min-w-0">
                <div class="small fw-bold text-truncate">{{ $product->name }}</div>
                <div class="fw-bold text-danger tabular-nums">{{ number_format($product->sale_price ?? $product->price, 0, ',', '.') }}đ</div>
            </div>
            <form action="{{ route('client.cart.add', $product->id) }}" method="POST" class="js-ajax-cart-form flex-shrink-0">
                @csrf
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold" {{ $product->stock <= 0 ? 'disabled' : '' }}>
                    {{ $product->stock <= 0 ? 'Hết hàng' : 'Thêm giỏ' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Lightbox native dialog -->
    <dialog id="productLightboxDialog" class="cs-dialog" style="width: min(760px, calc(100vw - 24px));" aria-label="Phóng to ảnh sản phẩm">
        <div class="cs-dialog-card">
            <div class="cs-dialog-head">
                <h2 class="h6 fw-bold mb-0 text-truncate">{{ $product->name }}</h2>
                <button type="button" class="btn-close ms-auto" id="closeLightboxBtn" aria-label="Đóng ảnh phóng to"></button>
            </div>
            <div class="position-relative text-center bg-light rounded-3 p-3">
                <img src="{{ $product->thumbnail ?: '/images/placeholder-product.svg' }}" alt="{{ $product->name }}" id="lightboxImage" style="max-height: 62vh; max-width: 100%; object-fit: contain;">
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="lightboxPrevBtn">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i> Trước
                </button>
                <span class="small text-secondary tabular-nums" id="lightboxCounter">1 / 1</span>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="lightboxNextBtn">
                    Tiếp <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const thumbButtons = Array.from(document.querySelectorAll('[data-product-thumb]'));
    const mainImg = document.getElementById('mainProductImage');
    const gallerySrcs = thumbButtons.map(b => b.dataset.imageSrc).filter(Boolean);
    if (!gallerySrcs.length && mainImg?.src) gallerySrcs.push(mainImg.src);
    let currentImgIdx = 0;

    thumbButtons.forEach((btn, idx) => {
        btn.addEventListener('click', () => {
            currentImgIdx = idx;
            if (mainImg && btn.dataset.imageSrc) mainImg.src = btn.dataset.imageSrc;
            thumbButtons.forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    // Lightbox modal with keyboard navigation
    const lightbox = document.getElementById('productLightboxDialog');
    const lightboxImg = document.getElementById('lightboxImage');
    const lightboxCounter = document.getElementById('lightboxCounter');
    const openLightboxBtn = document.getElementById('openProductLightboxBtn');

    function renderLightbox(idx) {
        if (!gallerySrcs.length) return;
        currentImgIdx = (idx + gallerySrcs.length) % gallerySrcs.length;
        if (lightboxImg) lightboxImg.src = gallerySrcs[currentImgIdx];
        if (lightboxCounter) lightboxCounter.textContent = (currentImgIdx + 1) + ' / ' + gallerySrcs.length;
    }

    openLightboxBtn?.addEventListener('click', () => {
        if (!lightbox || typeof lightbox.showModal !== 'function') return;
        renderLightbox(currentImgIdx);
        lightbox.showModal();
    });
    document.getElementById('closeLightboxBtn')?.addEventListener('click', () => lightbox?.close());
    document.getElementById('lightboxPrevBtn')?.addEventListener('click', () => renderLightbox(currentImgIdx - 1));
    document.getElementById('lightboxNextBtn')?.addEventListener('click', () => renderLightbox(currentImgIdx + 1));
    lightbox?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') renderLightbox(currentImgIdx - 1);
        if (e.key === 'ArrowRight') renderLightbox(currentImgIdx + 1);
    });
    lightbox?.addEventListener('click', (e) => {
        const r = lightbox.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) lightbox.close();
    });

    // Sticky mobile buy bar via IntersectionObserver
    const primaryBuy = document.getElementById('primaryBuyActions');
    const stickyBar = document.getElementById('stickyMobileBuyBar');
    if (primaryBuy && stickyBar && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            const visible = entries[0]?.isIntersecting ?? true;
            stickyBar.classList.toggle('is-visible', !visible);
            stickyBar.setAttribute('aria-hidden', String(visible));
        }, { threshold: 0.1 });
        io.observe(primaryBuy);
    }

    // Recently viewed products (localStorage, XSS-safe DOM creation)
    @php
        $recentItemPayload = [
            'id' => (int) $product->id,
            'name' => $product->name,
            'url' => route('client.product', $product->slug),
            'thumbnail' => $product->thumbnail ?: '/images/placeholder-product.svg',
            'priceFormatted' => number_format($product->sale_price ?? $product->price, 0, ',', '.') . 'đ',
        ];
    @endphp
    const currentItem = @json($recentItemPayload);
    try {
        let recent = JSON.parse(localStorage.getItem('recent_products') || '[]');
        if (!Array.isArray(recent)) recent = [];
        const renderList = recent.filter(it => it && Number(it.id) !== currentItem.id).slice(0, 6);
        const section = document.getElementById('recentProductsSection');
        const grid = document.getElementById('recentProductsGrid');
        if (renderList.length && section && grid) {
            section.classList.remove('d-none');
            renderList.forEach(item => {
                const col = document.createElement('div');
                col.className = 'col';
                const card = document.createElement('a');
                card.href = item.url;
                card.className = 'card h-100 border-0 shadow-sm rounded-4 text-decoration-none p-2 d-flex flex-column';
                const img = document.createElement('img');
                img.src = item.thumbnail;
                img.alt = item.name;
                img.loading = 'lazy';
                img.style.cssText = 'height: 96px; width: 100%; object-fit: contain;';
                const title = document.createElement('div');
                title.className = 'small fw-semibold text-dark text-truncate-2 mt-2';
                title.textContent = item.name;
                const price = document.createElement('div');
                price.className = 'small fw-bold text-primary mt-auto pt-1 tabular-nums';
                price.textContent = item.priceFormatted;
                card.append(img, title, price);
                col.appendChild(card);
                grid.appendChild(col);
            });
        }
        recent = [currentItem, ...recent.filter(it => it && Number(it.id) !== currentItem.id)].slice(0, 8);
        localStorage.setItem('recent_products', JSON.stringify(recent));
    } catch (e) {}

    // Wishlist toggle with toast feedback
    const wishlistBtn = document.getElementById('wishlistBtn');
    if (wishlistBtn) {
        wishlistBtn.addEventListener('click', async function () {
            const btn = this;
            const productId = btn.dataset.productId;
            const icon = btn.querySelector('i');
            const url = "{{ route('client.wishlist.toggle', '__ID__') }}".replace('__ID__', productId);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.status === 401) {
                    window.location.href = "{{ route('login.form') }}";
                    return;
                }

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    if (window.storeToast) window.storeToast(data.message || 'Không thể cập nhật danh sách yêu thích.', 'error');
                    return;
                }

                const added = Boolean(data.added);
                icon.classList.toggle('bi-heart', !added);
                icon.classList.toggle('bi-heart-fill', added);
                icon.classList.toggle('text-danger', added);
                btn.classList.toggle('text-danger', added);
                if (window.storeToast) {
                    window.storeToast(data.message || (added ? 'Đã thêm vào yêu thích.' : 'Đã xóa khỏi yêu thích.'), 'success');
                }
            } catch (error) {
                console.error('Error:', error);
                if (window.storeToast) window.storeToast('Có lỗi kết nối, vui lòng thử lại.', 'error');
            }
        });
    }
});
</script>
@endpush

@push('styles')
<style>
    .main-product-image {
        width: 100%;
        height: 450px;
        object-fit: contain;
        padding: 1rem;
    }
    .product-thumbnail-item {
        width: 80px;
        height: 80px;
        border: 2px solid transparent;
        border-radius: 0.5rem;
        overflow: hidden;
        cursor: pointer;
        transition: border-color 0.2s ease;
    }
    .product-thumbnail-item.active,
    .product-thumbnail-item:hover { border-color: var(--bs-primary); }
    .product-thumbnail-item img { width: 100%; height: 100%; object-fit: cover; }
</style>
@endpush
