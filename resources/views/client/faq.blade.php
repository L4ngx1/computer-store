<!-- Lucian UX/UI Prompt #424 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#424 -->
@extends('layouts.site')

@section('title', 'Câu Hỏi Thường Gặp')

@section('content')
@php
    $faqItems = [
        [
            'q' => 'Tôi có thể đặt hàng như thế nào?',
            'a' => 'Chọn sản phẩm yêu thích, thêm vào giỏ hàng, đăng nhập tài khoản đã xác minh email, áp dụng mã giảm giá (nếu có), tiến hành thanh toán và điền đầy đủ thông tin giao hàng.',
        ],
        [
            'q' => 'Cửa hàng hỗ trợ những phương thức thanh toán nào?',
            'a' => 'Website hỗ trợ thanh toán khi nhận hàng (COD) bằng tiền mặt hoặc chuyển khoản ngân hàng qua mã VietQR 24/7.',
        ],
        [
            'q' => 'Thời gian giao hàng và phí vận chuyển như thế nào?',
            'a' => 'Tất cả đơn hàng đều được miễn phí vận chuyển tiêu chuẩn trên toàn quốc, thời gian giao từ 2–5 ngày làm việc tùy khu vực.',
        ],
        [
            'q' => 'Chính sách bảo hành như thế nào?',
            'a' => 'Tất cả sản phẩm chính hãng đều được bảo hành theo chính sách của nhà sản xuất (thời hạn hiển thị cụ thể trên từng trang sản phẩm, thường từ 12 đến 36 tháng).',
        ],
        [
            'q' => 'Tôi có thể đổi trả sản phẩm không?',
            'a' => 'Khách hàng có thể đổi trả trong vòng 7 ngày nếu sản phẩm bị lỗi từ nhà sản xuất hoặc giao sai đơn hàng.',
        ],
        [
            'q' => 'Làm sao để theo dõi đơn hàng?',
            'a' => 'Bạn có thể kiểm tra trực tiếp mã đơn hàng và trạng thái xử lý trong mục “Lịch sử đơn hàng” tại trang Tài khoản cá nhân.',
        ],
        [
            'q' => 'Tôi có thể hủy đơn hàng không?',
            'a' => 'Bạn có thể tự hủy đơn hàng ngay trong trang Lịch sử đơn hàng khi đơn đang ở trạng thái “Chờ xử lý”. Khi đơn đã chuyển sang xử lý hoặc giao hàng, vui lòng liên hệ bộ phận hỗ trợ.',
        ],
        [
            'q' => 'Tôi có cần tạo tài khoản và xác minh email để mua hàng không?',
            'a' => 'Bạn có thể thêm sản phẩm vào giỏ hàng trước, nhưng bước thanh toán yêu cầu đăng nhập tài khoản đã xác minh email để bảo mật đơn hàng và theo dõi bảo hành.',
        ],
        [
            'q' => 'Có xuất hóa đơn VAT không?',
            'a' => 'Có. Bạn có thể điền tên công ty ở bước thanh toán hoặc in hóa đơn trực tiếp từ trang chi tiết đơn hàng của bạn.',
        ],
    ];
@endphp

<div class="py-3">
    <div class="text-center mb-5">
        <h1 class="fw-bold">Câu Hỏi Thường Gặp</h1>
        <p class="text-muted">Giải đáp những thắc mắc phổ biến của khách hàng khi mua sắm tại Computer Store.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="faqToggleAllBtn" aria-expanded="false">
                    Mở tất cả
                </button>
            </div>
            <div class="ux u424" id="lucianFaqAccordion">
                <ul class="u424-ls">
                    @foreach($faqItems as $idx => $item)
                        @php $isOpen = $idx === 0; @endphp
                        <li class="u424-it {{ $isOpen ? 'open' : '' }}">
                            <button class="u424-q" type="button" id="faq-q-{{ $idx }}" aria-controls="faq-a-{{ $idx }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
                                <span>{{ $item['q'] }}</span>
                                <i class="u424-pm" aria-hidden="true"></i>
                            </button>
                            <div class="u424-a" id="faq-a-{{ $idx }}" role="region" aria-labelledby="faq-q-{{ $idx }}" {{ $isOpen ? '' : 'inert' }}>
                                <div><p>{{ $item['a'] }}</p></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h4 fw-bold mb-3">
                        <i class="bi bi-headset text-primary me-2"></i>
                        Cần Hỗ Trợ?
                    </h2>
                    <p class="text-muted">Nếu bạn không tìm thấy câu trả lời mong muốn, hãy liên hệ với đội ngũ hỗ trợ của chúng tôi.</p>
                    <hr>
                    <p class="mb-2"><i class="bi bi-telephone-fill text-primary me-2"></i> (+84) 0364 939 939</p>
                    <p class="mb-2"><i class="bi bi-envelope-fill text-primary me-2"></i> support@computerstore.vn</p>
                    <p class="mb-4"><i class="bi bi-geo-alt-fill text-primary me-2"></i> 175 Tây Sơn, Đống Đa, Hà Nội</p>
                    <a href="{{ route('client.contact') }}" class="btn btn-primary w-100 rounded-pill fw-bold">Liên Hệ Ngay</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var root = document.getElementById('lucianFaqAccordion');
    var toggleAllBtn = document.getElementById('faqToggleAllBtn');
    if (!root) return;
    var items = Array.from(root.querySelectorAll('.u424-it'));
    var questions = items.map(function (it) { return it.querySelector('.u424-q'); });

    function setItem(it, open) {
        it.classList.toggle('open', open);
        it.querySelector('.u424-q').setAttribute('aria-expanded', String(open));
        it.querySelector('.u424-a').inert = !open;
    }

    function syncToggleAll() {
        if (!toggleAllBtn) return;
        var allOpen = items.every(function (it) { return it.classList.contains('open'); });
        toggleAllBtn.setAttribute('aria-expanded', String(allOpen));
        toggleAllBtn.textContent = allOpen ? 'Thu gọn tất cả' : 'Mở tất cả';
    }

    questions.forEach(function (q, i) {
        q.addEventListener('click', function () {
            var next = !items[i].classList.contains('open');
            setItem(items[i], next);
            syncToggleAll();
        });
        q.addEventListener('keydown', function (e) {
            var n = questions.length;
            var to = e.key === 'ArrowDown' ? i + 1 : e.key === 'ArrowUp' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? n - 1 : null;
            if (to === null) return;
            e.preventDefault();
            questions[(to + n) % n].focus();
        });
    });

    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
            var expand = toggleAllBtn.getAttribute('aria-expanded') !== 'true';
            items.forEach(function (it) { setItem(it, expand); });
            syncToggleAll();
        });
    }
    syncToggleAll();
})();
</script>
@endpush
