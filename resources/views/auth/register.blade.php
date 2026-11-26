@extends('layouts.site')

@section('title', 'Đăng ký - Computer Store')

@section('content')
    <div class="small text-secondary mb-4">Trang chủ › Đăng ký</div>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <section class="bg-light p-4 p-md-5 rounded-4 shadow-sm border">
                <h1 class="h2 fw-bold mb-2">Tạo Tài Khoản Mới</h1>
                <p class="text-secondary mb-4">Vui lòng điền các thông tin dưới đây để tạo tài khoản.</p>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="row g-4">
                    @csrf

                    <div class="col-md-6">
                        <label for="last_name" class="form-label fw-semibold">Họ</label>
                        <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" class="form-control form-control-lg" autocomplete="family-name" placeholder="Ví dụ: Nguyễn">
                    </div>

                    <div class="col-md-6">
                        <label for="first_name" class="form-label fw-semibold">Tên <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" class="form-control form-control-lg" autocomplete="given-name" placeholder="Ví dụ: Văn A" required>
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control form-control-lg" autocomplete="email" required>
                    </div>

                    <div class="col-12">
                        <label for="phone" class="form-label fw-semibold">Số điện thoại</label>
                        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" class="form-control form-control-lg" autocomplete="tel">
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-control form-control-lg" autocomplete="new-password" minlength="8" required aria-describedby="regPwdHint">
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="progress mt-2" style="height: 5px;" aria-hidden="true">
                            <div class="progress-bar bg-danger" id="regPwdStrengthBar" style="width: 0%;"></div>
                        </div>
                        <div id="regPwdHint" class="form-text">Tối thiểu 8 ký tự, gồm cả chữ cái và chữ số. <span id="regPwdStrengthLabel" class="fw-semibold"></span></div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control form-control-lg" autocomplete="new-password" minlength="8" required>
                            <button type="button" class="btn btn-outline-secondary" data-password-toggle="password_confirmation" aria-label="Hiện xác nhận mật khẩu" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap align-items-center gap-3 mt-4">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">Tạo Tài Khoản</button>
                        <span class="text-secondary">Bạn đã có tài khoản? <a href="{{ route('login.form') }}" class="text-primary fw-semibold text-decoration-none">Đăng nhập tại đây</a></span>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pwd = document.getElementById('password');
    const bar = document.getElementById('regPwdStrengthBar');
    const label = document.getElementById('regPwdStrengthLabel');
    if (!pwd || !bar || !label) return;

    pwd.addEventListener('input', function () {
        const v = pwd.value || '';
        let score = 0;
        if (v.length >= 8) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;

        const widths = ['0%', '25%', '50%', '75%', '100%'];
        const colors = ['bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'];
        const labels = ['', 'Yếu', 'Trung bình', 'Khá mạnh', 'Mạnh'];
        bar.style.width = widths[score];
        bar.className = 'progress-bar ' + colors[score];
        label.textContent = v.length ? ('Độ mạnh: ' + labels[score]) : '';
    });
});
</script>
@endpush
