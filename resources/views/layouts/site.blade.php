<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('color-scheme');
                var meta = document.querySelector('meta[name="color-scheme"]');
                if (stored === 'light' || stored === 'dark') {
                    if (meta) meta.content = stored;
                    document.documentElement.setAttribute('data-theme', stored);
                    document.documentElement.setAttribute('data-bs-theme', stored);
                } else {
                    var sysDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.setAttribute('data-bs-theme', sysDark ? 'dark' : 'light');
                }
            } catch (e) {}
        })();
    </script>
    <title>@yield('title', 'Cửa hàng máy tính')</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v={{ @filemtime(public_path('favicon.svg')) ?: 1 }}">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ @filemtime(public_path('favicon.ico')) ?: 1 }}">
    <link rel="shortcut icon" href="/favicon.ico?v={{ @filemtime(public_path('favicon.ico')) ?: 1 }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/lucian-tokens.css?v={{ @filemtime(public_path('css/lucian-tokens.css')) ?: 1 }}">
    <link rel="stylesheet" href="/css/lucian-components.css?v={{ @filemtime(public_path('css/lucian-components.css')) ?: 1 }}">
    <style>
        .text-truncate-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            height: 2.8em;
        }
        .product-card {
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.14) !important;
        }
        .product-image-container {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background-color: #f8f9fa;
        }
        .product-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 1rem;
            transition: transform 0.3s ease;
        }
        .product-card:hover .product-image {
            transform: scale(1.04);
        }
        .product-image-placeholder {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
    </style>
    @stack('styles')
</head>
<body class="min-vh-100 d-flex flex-column">
    <div class="site-utility-bar small py-1">
        <div class="container-xxl">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-none d-lg-flex align-items-center gap-2 opacity-75">
                    <i class="bi bi-clock" aria-hidden="true"></i>
                    <span>Mở cửa: 8:00 – 22:00 mỗi ngày</span>
                </div>
                <div class="text-center d-none d-lg-block opacity-75">
                    Showroom: 175 Tây Sơn, Đống Đa, Hà Nội
                    <a class="text-white fw-semibold ms-2 text-decoration-none" href="{{ route('client.contact') }}">Liên hệ</a>
                </div>
                <div class="d-flex align-items-center gap-3 ms-auto ms-lg-0">
                    <span class="d-none d-sm-inline opacity-75">Hotline: <strong class="text-white tabular-nums">0364 939 939</strong></span>
                    <a class="text-white text-decoration-none opacity-75" href="{{ route('client.faq') }}">Hỏi đáp</a>
                </div>
            </div>
        </div>
    </div>

    <nav class="navbar navbar-expand-xl site-navbar border-bottom py-2 sticky-top">
        <div class="container-xxl">
            <a class="navbar-brand me-xl-4 d-flex align-items-center gap-2 text-nowrap" href="{{ route('home') }}" aria-label="Trang chủ Computer Store">
                <span class="badge text-bg-primary rounded-3 fs-5 p-2"><i class="bi bi-layers-fill"></i></span>
                <span class="fw-bold text-dark fs-6 d-none d-sm-inline">Computer Store</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar" aria-controls="siteNavbar" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse gap-xl-4" id="siteNavbar">
                <ul class="navbar-nav align-items-xl-center gap-xl-1 me-xl-auto mb-3 mb-xl-0">
                    <li class="nav-item"><a class="nav-link small fw-semibold text-dark text-nowrap px-2" href="{{ route('client.catalog', ['category' => 'laptop']) }}">Laptop</a></li>
                    <li class="nav-item"><a class="nav-link small fw-semibold text-dark text-nowrap px-2" href="{{ route('client.catalog', ['category' => 'pc-dong-bo']) }}">PC đồng bộ</a></li>
                    <li class="nav-item"><a class="nav-link small fw-semibold text-dark text-nowrap px-2" href="{{ route('client.catalog', ['category' => 'pc-gaming']) }}">PC gaming</a></li>
                    <li class="nav-item"><a class="nav-link small fw-semibold text-dark text-nowrap px-2" href="{{ route('client.catalog', ['category' => 'thiet-bi-mang']) }}">Thiết bị mạng</a></li>
                    <li class="nav-item"><a class="nav-link small fw-semibold text-dark text-nowrap px-2" href="{{ route('client.catalog', ['category' => 'linh-kien']) }}">Linh kiện</a></li>
                    <li class="nav-item ms-xl-1"><a class="btn btn-sm btn-outline-primary rounded-pill fw-semibold px-3 text-nowrap" href="{{ route('client.catalog', ['on_sale' => 1]) }}">Ưu đãi</a></li>
                </ul>

                <div class="d-flex align-items-center gap-3 flex-wrap flex-xl-nowrap">
                    <div class="flex-grow-1 flex-xl-grow-0" style="min-width: 245px; max-width: 310px;">
                        @include('partials.lucian.search-autocomplete')
                    </div>

                    <div class="d-flex align-items-center gap-1 flex-nowrap">
                        @include('partials.lucian.theme-toggle')

                        <a class="btn border-0 fs-5 p-1 px-2 position-relative text-dark" href="{{ route('client.compare') }}" id="siteCompareLink" aria-label="So sánh sản phẩm" title="So sánh sản phẩm">
                            <span class="d-inline-block position-relative">
                                <i class="bi bi-sliders2"></i>
                                <span id="siteCompareBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-secondary {{ ($compareCount ?? 0) > 0 ? '' : 'd-none' }}" style="font-size:11px; padding:3px 6px;">{{ $compareCount ?? 0 }}</span>
                            </span>
                        </a>

                        @auth
                            <a class="btn border-0 fs-5 p-1 px-2 text-danger" href="{{ route('client.wishlist.index') }}" aria-label="Danh sách yêu thích" title="Danh sách yêu thích">
                                <i class="bi bi-heart"></i>
                            </a>
                        @endauth

                        <a class="btn border-0 fs-5 p-1 px-2 position-relative u442-navcart text-dark" href="{{ route('client.cart') }}" id="siteCartLink" aria-label="Giỏ hàng">
                            <span class="d-inline-block position-relative">
                                <i class="bi bi-cart3"></i>
                                <span id="siteCartBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary {{ ($cartCount ?? 0) > 0 ? '' : 'd-none' }}" style="font-size:12px; padding:3px 6px;">{{ $cartCount ?? 0 }}</span>
                            </span>
                        </a>
                        @auth
                            <a class="btn border-0 fs-4 text-primary p-1 px-2" href="{{ route('client.account') }}" aria-label="Tài khoản"><i class="bi bi-person-circle"></i></a>
                        @else
                            <a class="btn border-0 fs-4 text-primary p-1 px-2" href="{{ route('login.form') }}" aria-label="Đăng nhập"><i class="bi bi-person-circle"></i></a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 py-4">
        <div class="container-xxl">
            @if (session('cart_success'))
                <div class="alert alert-success alert-dismissible fade show" role="status">
                    <i class="bi bi-check-circle me-1"></i> {{ session('cart_success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif
            @if (session('cart_error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('cart_error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer mt-auto small">
        <div class="footer-trust-bar border-bottom">
            <div class="container-xxl py-3">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-md-4 d-flex align-items-center gap-3">
                        <span class="footer-trust-ic"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold">Bảo hành chính hãng</div>
                            <div class="opacity-75">Cam kết 100% linh kiện chuẩn hãng đến 36 tháng</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-center gap-3">
                        <span class="footer-trust-ic"><i class="bi bi-truck" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold">Giao hàng toàn quốc</div>
                            <div class="opacity-75">Theo dõi đơn hàng trực tuyến dễ dàng</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-center gap-3">
                        <span class="footer-trust-ic"><i class="bi bi-headset" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold">Tư vấn kỹ thuật</div>
                            <div class="opacity-75">Hỗ trợ build PC &amp; giải đáp 8:00 – 22:00</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-xxl py-4">
            <div class="row gy-4 mb-4">
                <div class="col-6 col-lg">
                    <div class="text-white-50 fw-bold mb-2 small">Thông tin</div>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.about') }}">Về chúng tôi</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.contact') }}">Liên hệ</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.faq') }}">Chính sách &amp; FAQ</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.search') }}">Tìm kiếm</a></li>
                        @auth
                            <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.account') }}#orders">Đơn hàng &amp; đổi trả</a></li>
                            <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.wishlist.index') }}">Danh sách yêu thích</a></li>
                        @else
                            <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('login.form') }}">Đăng nhập tài khoản</a></li>
                            <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('register.form') }}">Đăng ký tài khoản</a></li>
                        @endauth
                    </ul>
                </div>
                <div class="col-6 col-lg">
                    <div class="text-white-50 fw-bold mb-2 small">Linh kiện PC</div>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'cpu']) }}">CPU</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'mainboard']) }}">Mainboard</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'ssd-hdd']) }}">Ổ cứng SSD / HDD</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'vga']) }}">Card đồ họa</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'ram']) }}">RAM</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'psu']) }}">Nguồn máy tính</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg">
                    <div class="text-white-50 fw-bold mb-2 small">Máy tính để bàn</div>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'pc-gaming']) }}">PC Gaming</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'pc-van-phong']) }}">PC Văn phòng</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'pc-workstation']) }}">PC Workstation</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'pc-dong-bo']) }}">PC Đồng bộ</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg">
                    <div class="text-white-50 fw-bold mb-2 small">Laptop</div>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'laptop']) }}">Laptop phổ thông</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'laptop-van-phong']) }}">Laptop văn phòng</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'laptop-do-hoa']) }}">Laptop đồ họa</a></li>
                        <li class="mb-1"><a class="link-light text-decoration-none opacity-75" href="{{ route('client.catalog', ['category' => 'laptop-gaming']) }}">Laptop Gaming</a></li>
                    </ul>
                </div>
                <div class="col-12 col-lg">
                    <div class="text-white-50 fw-bold mb-2 small">Liên hệ cửa hàng</div>
                    <ul class="list-unstyled small mb-0 opacity-75">
                        <li class="mb-1">175 Tây Sơn, Đống Đa, Hà Nội</li>
                        <li class="mb-1">Điện thoại: <a class="link-info text-decoration-none" href="tel:+84364939939">(+84) 0364 939 939</a></li>
                        <li class="mb-1">Giờ mở cửa: 8:00 – 22:00</li>
                        <li class="mb-1">Email: <a class="link-info text-decoration-none" href="mailto:support@computerstore.vn">support@computerstore.vn</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-top border-secondary border-opacity-25 pt-3 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 text-white-50 small">
                <div class="d-flex gap-3">
                    <a class="text-white-50 text-decoration-none" href="{{ route('client.contact') }}">Hỗ trợ khách hàng</a>
                    <a class="text-white-50 text-decoration-none" href="{{ route('client.faq') }}">Câu hỏi thường gặp</a>
                </div>
                <div>Copyright © 2026 Computer Store.</div>
            </div>
        </div>
    </footer>

    @include('partials.lucian.toast-stack')
    @include('partials.lucian.floating-actions')
    @include('partials.shared.confirm-dialog')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script>
        (function () {
            var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var cartLink = document.getElementById('siteCartLink');
            var cartBadge = document.getElementById('siteCartBadge');
            var compareBadge = document.getElementById('siteCompareBadge');

            function updateCartBadge(count) {
                if (!cartBadge) return;
                var n = parseInt(count || '0', 10);
                cartBadge.textContent = String(n);
                cartBadge.classList.toggle('d-none', n <= 0);
                if (cartLink) {
                    cartLink.classList.remove('is-hit');
                    void cartLink.offsetWidth;
                    cartLink.classList.add('is-hit');
                }
            }

            function flyImageToCart(imgEl) {
                if (rm || !imgEl || !cartLink || typeof Element.prototype.animate !== 'function') return;
                var src = imgEl.currentSrc || imgEl.getAttribute('src');
                if (!src) return;
                var r1 = imgEl.getBoundingClientRect();
                var r2 = cartLink.getBoundingClientRect();
                if (!r1.width || !r2.width) return;

                var fly = document.createElement('span');
                fly.className = 'u442-fly-global';
                fly.setAttribute('aria-hidden', 'true');
                fly.innerHTML = '<img src="' + src.replace(/"/g, '&quot;') + '" alt="">';
                document.body.appendChild(fly);

                var sx = r1.left + r1.width / 2 - 26;
                var sy = r1.top + r1.height / 2 - 26;
                var ex = r2.left + r2.width / 2 - 26;
                var ey = r2.top + r2.height / 2 - 26;
                var cx = (sx + ex) / 2;
                var cy = Math.min(sy, ey) - 90;
                var frames = [];
                for (var i = 0; i <= 12; i++) {
                    var t = i / 12, u = 1 - t;
                    var x = u * u * sx + 2 * u * t * cx + t * t * ex;
                    var y = u * u * sy + 2 * u * t * cy + t * t * ey;
                    frames.push({
                        transform: 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) scale(' + (1 - t * 0.65).toFixed(3) + ') rotate(' + (t * 22).toFixed(1) + 'deg)',
                        opacity: t > 0.9 ? 0 : 1,
                        offset: t
                    });
                }
                fly.animate(frames, { duration: 680, easing: 'cubic-bezier(.45,0,.55,1)', fill: 'forwards' }).onfinish = function () {
                    fly.remove();
                };
            }

            document.addEventListener('submit', async function (e) {
                var form = e.target.closest('form.js-ajax-cart-form');
                if (!form) return;
                e.preventDefault();
                var btn = form.querySelector('button[type="submit"]');
                if (!btn || btn.disabled) return;
                btn.disabled = true;

                try {
                    var res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        body: new FormData(form)
                    });
                    var data = await res.json();
                    if (res.ok && data.success) {
                        var card = form.closest('[data-product-card]');
                        var thumb = card ? card.querySelector('.js-card-thumb') : document.getElementById('mainProductImage');
                        flyImageToCart(thumb);
                        updateCartBadge(data.cart_count);
                        btn.classList.add('is-ok');
                        setTimeout(function () { btn.classList.remove('is-ok'); }, 1400);
                        if (window.storeToast) window.storeToast(data.message || 'Đã thêm vào giỏ hàng!', 'success');
                    } else if (window.storeToast) {
                        window.storeToast(data.message || 'Không thể thêm vào giỏ hàng.', 'error');
                    }
                } catch (err) {
                    form.submit();
                    return;
                } finally {
                    btn.disabled = false;
                }
            });

            document.addEventListener('click', async function (e) {
                var wishBtn = e.target.closest('.js-wishlist-toggle');
                if (wishBtn) {
                    e.preventDefault();
                    try {
                        var res = await fetch(wishBtn.dataset.url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                        });
                        if (res.status === 401) { window.location.href = '{{ route('login.form') }}'; return; }
                        var data = await res.json();
                        var on = Boolean(data.added ?? data.wishlisted);
                        wishBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
                        wishBtn.classList.remove('is-burst');
                        if (on) { void wishBtn.offsetWidth; wishBtn.classList.add('is-burst'); }
                        if (window.storeToast) window.storeToast(data.message || (on ? 'Đã thêm vào yêu thích.' : 'Đã xóa khỏi yêu thích.'), 'success');
                    } catch (err) {}
                    return;
                }

                var cmpBtn = e.target.closest('.js-compare-toggle');
                if (cmpBtn) {
                    e.preventDefault();
                    try {
                        var res = await fetch(cmpBtn.dataset.url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                        });
                        var data = await res.json();
                        if (res.ok && data.success) {
                            cmpBtn.setAttribute('aria-pressed', data.compared ? 'true' : 'false');
                            if (compareBadge) {
                                compareBadge.textContent = String(data.count || 0);
                                compareBadge.classList.toggle('d-none', (data.count || 0) <= 0);
                            }
                            if (window.storeToast) window.storeToast(data.message, 'success');
                        } else if (window.storeToast) {
                            window.storeToast(data.message || 'Không thể cập nhật so sánh.', 'error');
                        }
                    } catch (err) {}
                }
            });

            @if(session('cart_success'))
                if (window.storeToast) window.storeToast(@json(session('cart_success')), 'success');
            @elseif(session('success'))
                if (window.storeToast) window.storeToast(@json(session('success')), 'success');
            @endif
            @if(session('cart_error'))
                if (window.storeToast) window.storeToast(@json(session('cart_error')), 'error');
            @elseif(session('error'))
                if (window.storeToast) window.storeToast(@json(session('error')), 'error');
            @endif
        })();
    </script>
    @stack('scripts')
</body>
</html>
