<!-- Lucian UX/UI Prompt #445 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#445 -->

<div class="ux u445 {{ $appliedCoupon ? 'is-on' : '' }}"
     id="couponWidget"
     data-apply-url="{{ route('client.checkout.coupon.apply') }}"
     data-remove-url="{{ route('client.checkout.coupon.remove') }}"
     data-subtotal="{{ (float) $total }}"
     data-applied-code="{{ $appliedCoupon?->code ?? '' }}">
  <input type="hidden" name="coupon_code" id="checkoutCouponHidden" value="{{ $appliedCoupon?->code ?? '' }}">

  <div class="u445-tk" id="couponTicket" @if(! $appliedCoupon) hidden @endif>
    <div class="u445-l" aria-hidden="true">
      <b id="couponTicketValue">
        @if($appliedCoupon)
          {{ $appliedCoupon->type === 'percent' ? ((int) $appliedCoupon->value . '%') : (number_format($appliedCoupon->value / 1000, 0) . 'K') }}
        @else
          10%
        @endif
      </b>
      <small>GIẢM</small>
    </div>
    <div class="u445-r">
      <b id="couponTicketName">{{ $appliedCoupon?->name ?? 'Mã giảm giá đã áp dụng' }}</b>
      <small id="couponTicketCode">{{ $appliedCoupon?->code ?? '' }}</small>
    </div>
    <span class="u445-stamp" aria-hidden="true">Đã áp dụng</span>
  </div>

  <div class="u445-fd" id="couponFieldGroup">
    <input class="u445-in" id="couponCodeInput" type="text" aria-label="Mã giảm giá" placeholder="Nhập mã giảm giá (VD: WELCOME10)" value="{{ $appliedCoupon?->code ?? '' }}" autocomplete="off" spellcheck="false" autocapitalize="characters" maxlength="50">
    <button type="button" class="u445-ap" id="couponApplyBtn">{{ $appliedCoupon ? 'Gỡ mã' : 'Áp dụng' }}</button>
  </div>

  @if(isset($availableCoupons) && $availableCoupons->isNotEmpty())
    <div class="u445-chips">
      @foreach($availableCoupons as $c)
        <button type="button" class="u445-chip js-coupon-pick" data-code="{{ $c->code }}" title="{{ $c->name }}">
          <i class="bi bi-ticket-perforated me-1"></i>{{ $c->code }}
        </button>
      @endforeach
    </div>
  @endif

  <p class="u445-msg {{ $appliedCoupon ? 'is-on is-ok' : '' }}" id="couponMsg" aria-live="polite">
    @if($appliedCoupon)
      Đã giảm {{ number_format($discount, 0, ',', '.') }}đ với mã {{ $appliedCoupon->code }}.
    @endif
  </p>
</div>

@once
@push('scripts')
<script>
(function () {
  var root = document.getElementById('couponWidget');
  if (!root) return;
  var fd = document.getElementById('couponFieldGroup');
  var input = document.getElementById('couponCodeInput');
  var btn = document.getElementById('couponApplyBtn');
  var msg = document.getElementById('couponMsg');
  var hidden = document.getElementById('checkoutCouponHidden');
  var ticket = document.getElementById('couponTicket');
  var ticketName = document.getElementById('couponTicketName');
  var ticketCode = document.getElementById('couponTicketCode');
  var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  var discountRow = document.getElementById('checkoutDiscountRow');
  var discountAmtEl = document.getElementById('checkoutDiscountAmount');
  var totalEl = document.getElementById('checkoutFinalTotal');

  var applied = !!root.dataset.appliedCode;
  var busy = false;
  var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var raf = 0;

  function fmt(n) { return Math.round(Number(n) || 0).toLocaleString('vi-VN') + 'đ'; }

  function rollTotal(fromVal, toVal) {
    if (!totalEl) return;
    cancelAnimationFrame(raf);
    if (rm) { totalEl.textContent = fmt(toVal); return; }
    var t0 = performance.now(), dur = 550;
    (function step(now) {
      var k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      totalEl.textContent = fmt(fromVal + (toVal - fromVal) * e);
      if (k < 1) raf = requestAnimationFrame(step);
    })(t0);
  }

  function updateSummary(subtotal, discount, finalTotal, code, name) {
    if (discountRow && discountAmtEl) {
      if (discount > 0) {
        discountRow.hidden = false;
        discountAmtEl.textContent = '-' + fmt(discount);
      } else {
        discountRow.hidden = true;
      }
    }
    rollTotal(Number(root.dataset.currentTotal || subtotal), finalTotal);
    root.dataset.currentTotal = String(finalTotal);
    hidden.value = code || '';
    if (code) {
      if (ticket) ticket.hidden = false;
      if (ticketName) ticketName.textContent = name || 'Ưu đãi đã áp dụng';
      if (ticketCode) ticketCode.textContent = code;
      document.getElementById('couponTicketValue').textContent = '-' + Math.round(discount / 1000) + 'K';
    } else {
      if (ticket) ticket.hidden = true;
    }
  }

  async function submitCoupon() {
    if (busy) return;
    if (applied) {
      busy = true;
      try {
        var res = await fetch(root.dataset.removeUrl, {
          method: 'DELETE',
          headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
        var data = await res.json();
        applied = false;
        root.classList.remove('is-on', 'is-thud');
        input.value = '';
        btn.textContent = 'Áp dụng';
        fd.classList.remove('is-err');
        msg.classList.remove('is-on', 'is-ok');
        msg.textContent = '';
        updateSummary(data.subtotal, 0, data.total, '', '');
      } finally {
        busy = false;
      }
      return;
    }

    var code = input.value.trim().toUpperCase();
    if (!code) { input.focus(); return; }
    busy = true;
    btn.textContent = '...';
    try {
      var res = await fetch(root.dataset.applyUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ code: code })
      });
      var data = await res.json();
      if (!res.ok || !data.success) {
        btn.textContent = 'Áp dụng';
        fd.classList.add('is-err');
        fd.classList.remove('is-shake'); void fd.offsetWidth; fd.classList.add('is-shake');
        msg.classList.remove('is-ok');
        msg.classList.add('is-on');
        msg.textContent = data.message || 'Mã giảm giá không hợp lệ.';
        return;
      }
      applied = true;
      fd.classList.remove('is-err');
      root.classList.add('is-on');
      root.classList.remove('is-thud'); void root.offsetWidth; root.classList.add('is-thud');
      btn.textContent = 'Gỡ mã';
      msg.classList.add('is-on', 'is-ok');
      msg.textContent = data.message || 'Đã áp dụng mã giảm giá.';
      updateSummary(data.subtotal, data.discount, data.total, data.code, data.name);
      if (window.storeToast) window.storeToast(data.message, 'success');
    } catch (err) {
      btn.textContent = 'Áp dụng';
      msg.classList.add('is-on');
      msg.textContent = 'Không thể kiểm tra mã giảm giá. Vui lòng thử lại.';
    } finally {
      busy = false;
    }
  }

  btn.addEventListener('click', submitCoupon);
  input.addEventListener('input', function () {
    input.value = input.value.toUpperCase().replace(/\s/g, '');
    fd.classList.remove('is-err');
    if (!applied) msg.classList.remove('is-on');
  });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      if (e.isComposing || e.keyCode === 229) return;
      submitCoupon();
    }
  });
  root.querySelectorAll('.js-coupon-pick').forEach(function (chip) {
    chip.addEventListener('click', function () {
      if (applied) { applied = false; root.classList.remove('is-on'); btn.textContent = 'Áp dụng'; }
      input.value = chip.dataset.code || '';
      submitCoupon();
    });
  });
})();
</script>
@endpush
@endonce
