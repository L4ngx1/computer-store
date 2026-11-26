@extends('layouts.site')

@section('title', 'Đăng nhập & Đăng ký - Computer Store')

@section('content')
    <div class="small text-secondary mb-4">Trang chủ › Đăng nhập</div>

    <div class="row g-4 align-items-stretch">
        <div class="col-lg-6">
            <section class="bg-light h-100 p-4 rounded-3">
                <h1 class="h3 fw-bold mb-2">Khách hàng đã đăng ký</h1>
                <p class="text-secondary mb-4">Nếu bạn đã có tài khoản, hãy đăng nhập bằng địa chỉ email của bạn.</p>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    @if (request()->filled('redirect'))
                        <input type="hidden" name="redirect" value="{{ request('redirect') }}">
                    @endif

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control form-control-lg" autocomplete="email" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Mật khẩu</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control form-control-lg" autocomplete="current-password" required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2">Đăng nhập</button>
                        <a href="{{ route('password.request') }}" class="text-primary fw-semibold text-decoration-none">Quên mật khẩu?</a>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="bg-light h-100 p-4 rounded-3">
                <h2 class="h3 fw-bold mb-2">Khách hàng mới?</h2>
                <p class="text-secondary mb-4">Tạo một tài khoản có rất nhiều lợi ích.</p>

                <ul class="list-unstyled d-grid gap-3 mb-4">
                    <li><i class="bi bi-check-circle-fill text-primary me-2"></i>Theo dõi đơn hàng của bạn</li>
                    <li><i class="bi bi-check-circle-fill text-primary me-2"></i>Lưu sản phẩm vào danh sách yêu thích</li>
                    <li><i class="bi bi-check-circle-fill text-primary me-2"></i>Quản lý lịch sử đơn hàng và bảo hành</li>
                </ul>

                <a href="{{ route('register.form') }}" class="btn btn-primary rounded-pill px-4 py-2">Tạo Tài Khoản</a>
            </section>
        </div>
    </div>
@endsection
