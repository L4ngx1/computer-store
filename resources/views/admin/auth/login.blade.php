<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <title>Đăng nhập Admin | Computer Store</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v={{ @filemtime(public_path('favicon.svg')) ?: 1 }}">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ @filemtime(public_path('favicon.ico')) ?: 1 }}">
    <link rel="shortcut icon" href="/favicon.ico?v={{ @filemtime(public_path('favicon.ico')) ?: 1 }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/lucian-tokens.css?v={{ @filemtime(public_path('css/lucian-tokens.css')) ?: 1 }}">
    <link rel="stylesheet" href="/css/lucian-components.css?v={{ @filemtime(public_path('css/lucian-components.css')) ?: 1 }}">
</head>
<body>
    <div class="position-fixed top-0 end-0 p-3 z-3">
        @include('partials.lucian.theme-toggle')
    </div>

    <div class="min-vh-100 d-flex align-items-center justify-content-center py-5 px-3">
        <div class="card border-0 shadow-sm rounded-4" style="max-width: 440px; width: 100%;">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                        <i class="bi bi-shield-lock fs-3" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Đăng nhập Admin</h1>
                    <p class="text-muted mb-0">Truy cập trang quản trị hệ thống Computer Store</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="vstack gap-3">
                    @csrf

                    <div>
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control form-control-lg" autocomplete="email" required autofocus>
                    </div>

                    <div>
                        <label for="password" class="form-label fw-semibold">Mật khẩu</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control form-control-lg" autocomplete="current-password" required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-semibold mt-2">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Đăng nhập
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="{{ route('home') }}" class="small text-secondary text-decoration-none">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Quay về cửa hàng
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('partials.shared.confirm-dialog')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
