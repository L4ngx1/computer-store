<!-- Lucian UX/UI Prompt #443 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#443 -->

<div class="ux u443" id="paymentMethodWidget">
  <div class="u443-ls" role="radiogroup" aria-label="Phương thức thanh toán">
    <i class="u443-ring" aria-hidden="true"></i>
    <label class="u443-c">
      <input type="radio" name="payment_method" value="COD" {{ old('payment_method', 'COD') === 'COD' ? 'checked' : '' }}>
      <span class="u443-mk is-cod" aria-hidden="true"><i class="bi bi-cash-coin fs-5"></i></span>
      <span class="u443-nm">
        <b>Thanh toán khi nhận hàng (COD)</b>
        <small>Thanh toán tiền mặt khi shipper giao hàng tận nơi</small>
      </span>
      <span class="u443-rd" aria-hidden="true"></span>
    </label>
    <label class="u443-c">
      <input type="radio" name="payment_method" value="BANK_TRANSFER" {{ old('payment_method') === 'BANK_TRANSFER' ? 'checked' : '' }}>
      <span class="u443-mk is-bank" aria-hidden="true"><i class="bi bi-bank fs-5"></i></span>
      <span class="u443-nm">
        <b>Chuyển khoản ngân hàng (VietQR)</b>
        <small>Xác nhận nhanh chóng — miễn phí giao dịch 24/7</small>
      </span>
      <span class="u443-rd" aria-hidden="true"></span>
    </label>
  </div>
  <div class="u443-bank-box" id="bankTransferDetails" hidden>
    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
      <div class="rounded-3 bg-white p-2 border flex-shrink-0 text-center" style="width: 96px; height: 96px;" aria-label="Mã QR VietQR mẫu">
        <svg viewBox="0 0 64 64" width="78" height="78" aria-hidden="true">
          <rect width="64" height="64" fill="#ffffff"/>
          <rect x="4" y="4" width="18" height="18" fill="none" stroke="#0f172a" stroke-width="4"/><rect x="9" y="9" width="8" height="8" fill="#0f172a"/>
          <rect x="42" y="4" width="18" height="18" fill="none" stroke="#0f172a" stroke-width="4"/><rect x="47" y="9" width="8" height="8" fill="#0f172a"/>
          <rect x="4" y="42" width="18" height="18" fill="none" stroke="#0f172a" stroke-width="4"/><rect x="9" y="47" width="8" height="8" fill="#0f172a"/>
          <path d="M27 6h4v8h-4zm8 0h4v4h-4zm-8 12h12v4H27zm-21 9h8v4H6zm12 0h10v4H18zm16 0h8v8h-8zm12 0h12v4H46zm-20 8h6v10h-6zm10 8h10v4H36zm14-4h10v6H50zm-24 12h14v4H26zm18 0h16v8H44z" fill="#2563eb"/>
        </svg>
      </div>
      <div class="flex-grow-1 small">
        <div class="fw-bold mb-1"><i class="bi bi-qr-code me-1 text-primary" aria-hidden="true"></i>Thông tin chuyển khoản Computer Store</div>
        <div class="text-secondary mb-1">Ngân hàng: <strong>Vietcombank - CN Hà Nội</strong></div>
        <div class="text-secondary mb-1">Số TK: <strong class="tabular-nums">103866889999</strong> · Chủ TK: <strong>CONG TY TNHH COMPUTER STORE</strong></div>
        <div class="text-secondary mb-2">Nội dung CK: <strong id="bankTransferNote">TT DON HANG {{ Auth::user()->phone ?? 'SDT' }}</strong></div>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill js-copy-bank" data-copy="103866889999" data-label="số tài khoản">
            <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Sao chép STK
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill js-copy-bank" data-copy="TT DON HANG {{ Auth::user()->phone ?? 'SDT' }}" data-label="nội dung chuyển khoản">
            <i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Sao chép nội dung CK
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

@once
@push('scripts')
<script>
(function () {
  var root = document.getElementById('paymentMethodWidget');
  if (!root) return;
  var ring = root.querySelector('.u443-ring');
  var cards = root.querySelectorAll('.u443-c');
  var radios = root.querySelectorAll('.u443-c input[type="radio"]');
  var bankBox = document.getElementById('bankTransferDetails');

  function sync() {
    var selectedVal = 'COD';
    radios.forEach(function (r, i) {
      cards[i].classList.toggle('is-sel', r.checked);
      if (r.checked) {
        selectedVal = r.value;
        ring.style.height = cards[i].offsetHeight + 'px';
        ring.style.setProperty('--y', cards[i].offsetTop + 'px');
      }
    });
    if (bankBox) bankBox.hidden = selectedVal !== 'BANK_TRANSFER';
  }

  radios.forEach(function (r) { r.addEventListener('change', sync); });
  window.addEventListener('resize', sync);
  sync();

  root.querySelectorAll('.js-copy-bank').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var val = btn.dataset.copy || '';
      var label = btn.dataset.label || 'thông tin';
      try {
        await navigator.clipboard.writeText(val);
        if (window.storeToast) window.storeToast('Đã sao chép ' + label + ': ' + val, 'success');
      } catch (e) {
        if (window.storeToast) window.storeToast('Nội dung: ' + val, 'success');
      }
    });
  });
})();
</script>
@endpush
@endonce
