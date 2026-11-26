@extends('layouts.site')

@section('title', 'Về Chúng Tôi')

@section('content')
    <div class="small text-secondary mb-4">Trang chủ › Về chúng tôi</div>

    <section class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4 p-md-5 text-center">
            <h1 class="fw-bold display-6 mb-3">Về Computer Store</h1>
            <p class="text-secondary lead mb-0 mx-auto" style="max-width: 680px;">
                Hệ thống phân phối PC, Laptop, màn hình và linh kiện máy tính chính hãng — chú trọng chất lượng phần cứng, minh bạch cấu hình và hậu mãi lâu dài.
            </p>
        </div>
    </section>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <article class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <div>
                        <span class="badge text-bg-primary bg-opacity-10 text-primary mb-2">Hành trình phát triển</span>
                        <h2 class="h4 fw-bold mb-2">Cửa hàng công nghệ đáng tin cậy</h2>
                        <p class="text-secondary mb-0">
                            Từ một cửa hàng chuyên linh kiện PC, Computer Store đã phát triển thành điểm đến cho khách hàng cá nhân, game thủ và doanh nghiệp trên toàn quốc.
                        </p>
                    </div>
                    <img src="/storage/images/about/about1.jpg" width="320" height="200" style="width: 100%; height: 200px; object-fit: cover;" class="rounded-3" alt="Giới thiệu Computer Store" loading="lazy">
                </div>
            </article>
        </div>
        <div class="col-md-6">
            <article class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <div>
                        <span class="badge text-bg-primary bg-opacity-10 text-primary mb-2">100% Chính hãng</span>
                        <h2 class="h4 fw-bold mb-2">Đối tác từ các thương hiệu hàng đầu</h2>
                        <p class="text-secondary mb-0">
                            Phân phối trực tiếp từ ASUS, MSI, Gigabyte, Dell, HP, Lenovo, Apple, AMD, Intel cùng quy trình kiểm tra kỹ thuật nghiêm ngặt trước khi giao hàng.
                        </p>
                    </div>
                    <img src="/storage/images/about/about2.jpg" width="320" height="200" style="width: 100%; height: 200px; object-fit: cover;" class="rounded-3" alt="Cửa hàng công nghệ" loading="lazy">
                </div>
            </article>
        </div>
    </div>

    <div class="row g-3 mb-4 text-center">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="h2 fw-bold text-primary mb-1 tabular-nums">10.000+</div>
                <div class="small text-secondary">Khách hàng tin dùng</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="h2 fw-bold text-primary mb-1 tabular-nums">5.000+</div>
                <div class="small text-secondary">Sản phẩm sẵn kho</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="h2 fw-bold text-primary mb-1 tabular-nums">100+</div>
                <div class="small text-secondary">Thương hiệu đối tác</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="h2 fw-bold text-primary mb-1 tabular-nums">8:00 – 22:00</div>
                <div class="small text-secondary">Hỗ trợ mỗi ngày</div>
            </div>
        </div>
    </div>

    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5 text-center">
            <i class="bi bi-quote fs-1 text-primary opacity-50 mb-2 d-block" aria-hidden="true"></i>
            <p class="lead mb-3 mx-auto" style="max-width: 720px;">
                "Sản phẩm chất lượng, giao hàng nhanh và đội ngũ kỹ thuật hỗ trợ rất tận tâm. Tôi hoàn toàn hài lòng khi mua sắm tại Computer Store."
            </p>
            <div class="small fw-semibold text-secondary">Trần Minh Tuấn — Khách hàng thân thiết</div>
        </div>
    </section>
@endsection
