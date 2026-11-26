@extends('layouts.site')

@section('title', 'Liên Hệ')

@section('content')
    <section class="py-5 bg-light rounded-4 mb-4 text-center px-3">
        <h1 class="fw-bold display-5">Liên Hệ</h1>
        <p class="text-muted mt-3 mb-0">
            Chúng tôi luôn sẵn sàng lắng nghe bạn. Hãy gửi tin nhắn hoặc ghé showroom khi bạn cần hỗ trợ.
        </p>
    </section>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="py-3">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-4">Thông Tin Liên Hệ</h2>

                        <div class="d-flex align-items-start mb-4">
                            <i class="bi bi-geo-alt-fill fs-4 text-primary me-3"></i>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Địa chỉ</h3>
                                <p class="text-muted mb-0">175 Tây Sơn, Đống Đa, Hà Nội</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start mb-4">
                            <i class="bi bi-telephone-fill fs-4 text-primary me-3"></i>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Điện thoại</h3>
                                <p class="text-muted mb-0">(+84) 0364 939 939</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start mb-4">
                            <i class="bi bi-envelope-fill fs-4 text-primary me-3"></i>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Email</h3>
                                <p class="text-muted mb-0">support@computerstore.vn</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start">
                            <i class="bi bi-clock-fill fs-4 text-primary me-3"></i>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Giờ làm việc</h3>
                                <p class="text-muted mb-0">Thứ 2 - Chủ Nhật: 8:00 - 22:00</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Chính Sách Nổi Bật</h2>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Miễn phí giao hàng toàn quốc</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Hỗ trợ đổi trả trong vòng 7 ngày</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Cam kết hàng chính hãng 100%</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Hỗ trợ kỹ thuật và tư vấn 24/7</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 fw-bold mb-3">Gửi Tin Nhắn Cho Chúng Tôi</h2>
                        <p class="text-muted mb-4">Điền thông tin bên dưới, đội ngũ tư vấn của Computer Store sẽ liên hệ lại với bạn.</p>

                        <form method="POST" action="{{ route('client.contact.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label for="contact_name" class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                <input type="text" id="contact_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', Auth::user()->name ?? '') }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="contact_email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" id="contact_email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', Auth::user()->email ?? '') }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="contact_phone" class="form-label fw-semibold">Số điện thoại</label>
                                <input type="tel" id="contact_phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', Auth::user()->phone ?? '') }}">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="contact_subject" class="form-label fw-semibold">Tiêu đề <span class="text-danger">*</span></label>
                                <input type="text" id="contact_subject" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" required>
                                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="contact_message" class="form-label fw-semibold">Nội dung <span class="text-danger">*</span></label>
                                <textarea id="contact_message" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" minlength="10" maxlength="2000" required>{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                    <i class="bi bi-send me-1"></i> Gửi liên hệ
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-4">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <iframe
                    title="Bản đồ showroom Computer Store"
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3724.564595138596!2d105.82218951540296!3d21.01009419377701!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135ab7c15633b23%3A0x42725025737333b8!2zMTc1IFAuIFTDonkgU8ahbiwgVHJ1bmcgTGnhu4d0LCDEkOG7kW5nIMSQYSwgSMOgIE7hu5lpLCBWaeG7h3QgTmFt!5e0!3m2!1svi!2s!4v1685000000000!5m2!1svi!2s"
                    width="100%" height="420" style="border:0;" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </section>
@endsection
