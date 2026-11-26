<!-- Lucian UX/UI Prompt #450 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#450 -->

<div class="ux u450-dock" id="floatingSupportDock" data-contact-url="{{ route('client.contact.store') }}">
  <button type="button" class="u450-top is-hide" id="backToTopBtn" aria-label="Cuộn lên đầu trang">
    <svg class="rg" viewBox="0 0 44 44" aria-hidden="true"><circle class="tr" cx="22" cy="22" r="19.5"/><circle class="pr" cx="22" cy="22" r="19.5"/></svg>
    <svg class="ar" viewBox="0 0 18 18" aria-hidden="true"><path d="M9 14.5V4M4.5 8 9 3.5 13.5 8"/></svg>
  </button>

  <div class="u450-fab">
    <button type="button" class="u450-open" id="supportFabOpen" aria-label="Mở hỗ trợ nhanh" aria-expanded="false">
      <svg viewBox="0 0 26 26" aria-hidden="true"><path d="M13 3.5c5.8 0 10.5 3.9 10.5 8.8s-4.7 8.8-10.5 8.8c-1.2 0-2.4-.2-3.5-.5L4.6 22.4l1.3-4.3C4 16.5 2.5 14.5 2.5 12.3 2.5 7.4 7.2 3.5 13 3.5z"/><circle cx="8.6" cy="12.4" r="1.4"/><circle cx="13" cy="12.4" r="1.4"/><circle cx="17.4" cy="12.4" r="1.4"/></svg>
    </button>
    <div class="u450-p" id="supportFabPanel" role="dialog" aria-label="Hỗ trợ nhanh" inert>
      <div class="u450-hd">
        <span class="u450-av" aria-hidden="true"><i class="bi bi-headset"></i></span>
        <div>
          <b>Tư vấn &amp; Hỗ trợ</b>
          <span>Hotline: 0364 939 939</span>
        </div>
        <button type="button" class="u450-x" id="supportFabClose" aria-label="Đóng hỗ trợ">
          <svg viewBox="0 0 14 14" width="14" height="14" aria-hidden="true"><path d="M3 3l8 8M11 3l-8 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
      </div>
      <div class="u450-msgs" id="supportFabMsgs">
        <p class="u450-bb">Xin chào! Để lại lời nhắn nhanh hoặc xem <a href="{{ route('client.faq') }}" class="fw-semibold text-primary">Hỏi đáp</a>.</p>
      </div>
      <form class="u450-f" id="quickSupportForm">
        <input class="u450-in" type="email" name="email" placeholder="Email của bạn" value="{{ Auth::user()->email ?? '' }}" required>
        <input class="u450-in" type="hidden" name="name" value="{{ Auth::user()->name ?? 'Khách tham quan' }}">
        <input class="u450-in" type="hidden" name="subject" value="Tư vấn nhanh từ góc hỗ trợ">
        <textarea class="u450-ta" name="message" rows="2" minlength="10" placeholder="Nội dung cần tư vấn (>=10 ký tự)..." required></textarea>
        <button type="submit" class="u450-sd">Gửi yêu cầu</button>
      </form>
    </div>
  </div>
</div>

@once
@push('scripts')
<script>
(function () {
  var dock = document.getElementById('floatingSupportDock');
  if (!dock) return;
  var topBtn = document.getElementById('backToTopBtn');
  var openBtn = document.getElementById('supportFabOpen');
  var closeBtn = document.getElementById('supportFabClose');
  var panel = document.getElementById('supportFabPanel');
  var form = document.getElementById('quickSupportForm');
  var msgs = document.getElementById('supportFabMsgs');
  var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function updateScroll() {
    var maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    var p = Math.min(1, Math.max(0, window.scrollY / maxScroll));
    topBtn.style.setProperty('--p', p.toFixed(3));
    topBtn.classList.toggle('is-hide', window.scrollY < 160);
  }
  window.addEventListener('scroll', updateScroll, { passive: true });
  updateScroll();

  topBtn.addEventListener('click', function () {
    topBtn.classList.remove('is-fly'); void topBtn.offsetWidth; topBtn.classList.add('is-fly');
    window.scrollTo({ top: 0, behavior: rm ? 'auto' : 'smooth' });
  });

  function openPanel() {
    dock.classList.add('is-open');
    openBtn.setAttribute('aria-expanded', 'true');
    panel.inert = false;
  }
  function closePanel() {
    dock.classList.remove('is-open');
    openBtn.setAttribute('aria-expanded', 'false');
    panel.inert = true;
    openBtn.focus({ preventScroll: true });
  }
  openBtn.addEventListener('click', openPanel);
  closeBtn.addEventListener('click', closePanel);
  panel.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closePanel(); }
  });

  if (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      var submitBtn = form.querySelector('button[type="submit"]');
      submitBtn.disabled = true;
      try {
        var fd = new FormData(form);
        var res = await fetch(dock.dataset.contactUrl, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
          body: fd
        });
        var data = await res.json();
        if (res.ok && data.success) {
          var p = document.createElement('p');
          p.className = 'u450-bb text-success fw-semibold';
          p.textContent = data.message;
          msgs.appendChild(p);
          form.querySelector('textarea').value = '';
          if (window.storeToast) window.storeToast(data.message, 'success');
        } else {
          var errMsg = (data.errors && Object.values(data.errors)[0]?.[0]) || data.message || 'Gửi thất bại.';
          if (window.storeToast) window.storeToast(errMsg, 'error');
        }
      } catch (err) {
        if (window.storeToast) window.storeToast('Không thể kết nối máy chủ.', 'error');
      } finally {
        submitBtn.disabled = false;
      }
    });
  }
})();
</script>
@endpush
@endonce
