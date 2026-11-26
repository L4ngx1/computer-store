<!-- Lucian UX/UI Prompt #435 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#435 -->

<div class="ux u435-host">
  <div class="u435-rg" id="storeToastRegion" role="region" aria-label="Thông báo"></div>
  <p class="sr-only-text" id="storeToastLive" aria-live="polite"></p>
</div>

@once
@push('scripts')
<script>
(function () {
  var rg = document.getElementById('storeToastRegion');
  var liveAnnounce = document.getElementById('storeToastLive');
  if (!rg) return;
  var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var H = 56, GAP = 8, LIFE = 4500, MAX = 3;
  var toasts = [], open = false, paused = false;

  function announce(msg) {
    if (typeof document.ariaNotify === 'function') {
      try { document.ariaNotify(msg); return; } catch (e) {}
    }
    if (liveAnnounce) liveAnnounce.textContent = msg;
  }

  function layout() {
    var live = toasts.filter(function (t) { return !t.gone; }), n = live.length;
    live.forEach(function (t, k) {
      var i = n - 1 - k;
      var y = open ? -i * (H + GAP) : -i * 11, s = open ? 1 : 1 - i * 0.055;
      t.el.style.setProperty('--y', y + 'px');
      t.el.style.setProperty('--s', s.toFixed(3));
      t.el.style.setProperty('--o', i < MAX ? 1 : 0);
      t.el.style.zIndex = String(20 - i);
      t.el.classList.toggle('is-back', !open && i > 0);
    });
    rg.style.height = (open && n > 1 ? n * H + (n - 1) * GAP : H + 20) + 'px';
  }

  function timer(t) {
    clearTimeout(t.tm);
    t.t0 = Date.now();
    if (!paused) t.tm = setTimeout(function () { if (rg.isConnected) dismiss(t); }, t.left);
  }

  function bar(t, ms) {
    var pb = t.el.querySelector('.u435-pb');
    pb.innerHTML = '<i style="animation-duration:' + ms + 'ms"></i>';
    t.left = ms;
    timer(t);
  }

  function dismiss(t, dir, quiet) {
    if (t.gone) return;
    t.gone = true;
    clearTimeout(t.tm);
    var el = t.el;
    if (el.contains(document.activeElement)) {
      var other = toasts.filter(function (x) { return !x.gone; }).pop();
      if (other) other.el.querySelector('.u435-x').focus({ preventScroll: true });
      else if (t.opener && typeof t.opener.focus === 'function') t.opener.focus({ preventScroll: true });
    }
    el.style.pointerEvents = 'none';
    var done = function () { el.remove(); var idx = toasts.indexOf(t); if (idx >= 0) toasts.splice(idx, 1); };
    layout();
    if (rm || !el.animate) { done(); return; }
    var y = el.style.getPropertyValue('--y') || '0px', s = el.style.getPropertyValue('--s') || '1';
    if (dir) {
      var v = Math.max(1.2, Math.abs(t.v || 0)), dist = 380, dur = Math.max(160, Math.min(320, dist / v));
      el.classList.add('is-drag');
      el.animate([
        { transform: 'translate3d(' + (t.dx || 0) + 'px,' + y + ',0) scale(' + s + ')', opacity: 1 },
        { transform: 'translate3d(' + dir * dist + 'px,' + y + ',0) scale(' + s + ') rotate(' + dir * 6 + 'deg)', opacity: 0 }
      ], { duration: dur, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'forwards' }).onfinish = done;
    } else {
      el.animate([
        { opacity: quiet ? 0 : 1 },
        { transform: 'translate3d(0,calc(' + y + ' + 14px),0) scale(' + (s * 0.94) + ')', opacity: 0 }
      ], { duration: 260, easing: 'cubic-bezier(.4,0,.6,1)', fill: 'forwards' }).onfinish = done;
    }
  }

  function swipe(t) {
    var el = t.el, on = false, x0 = 0, last = [];
    el.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || e.target.closest('button') || t.gone) return;
      on = true; x0 = e.clientX; t.dx = 0; t.v = 0; last = [[e.clientX, e.timeStamp]];
      el.classList.add('is-drag');
      try { el.setPointerCapture(e.pointerId); } catch (er) {}
    });
    el.addEventListener('pointermove', function (e) {
      if (!on) return;
      t.dx = e.clientX - x0;
      last.push([e.clientX, e.timeStamp]);
      if (last.length > 5) last.shift();
      el.style.setProperty('--x', t.dx.toFixed(1) + 'px');
      el.style.opacity = String(Math.max(0.35, 1 - Math.abs(t.dx) / 320));
    });
    var end = function () {
      if (!on) return;
      on = false;
      var a = last[0], b = last[last.length - 1];
      t.v = b && a && b[1] > a[1] ? (b[0] - a[0]) / (b[1] - a[1]) : 0;
      el.style.opacity = '';
      if (Math.abs(t.dx) > 80 || Math.abs(t.v) > 0.6) { dismiss(t, (Math.abs(t.v) > 0.6 ? t.v : t.dx) > 0 ? 1 : -1); return; }
      el.classList.remove('is-drag');
      el.style.setProperty('--x', '0px');
      t.dx = 0;
    };
    el.addEventListener('pointerup', end);
    el.addEventListener('pointercancel', end);
  }

  function setOpen(v) {
    if (open === v) return;
    open = v;
    paused = v;
    rg.classList.toggle('is-paused', v);
    toasts.forEach(function (t) {
      if (t.gone) return;
      if (v) { clearTimeout(t.tm); t.left = Math.max(500, t.left - (Date.now() - t.t0)); } else timer(t);
    });
    layout();
  }

  var leaveT = 0;
  rg.addEventListener('pointerenter', function () { clearTimeout(leaveT); setOpen(true); });
  rg.addEventListener('pointerleave', function () { clearTimeout(leaveT); leaveT = setTimeout(function () { if (!rg.contains(document.activeElement)) setOpen(false); }, 120); });
  rg.addEventListener('focusin', function () { setOpen(true); });
  rg.addEventListener('focusout', function (e) { if (!e.relatedTarget || !rg.contains(e.relatedTarget)) setOpen(false); });

  window.storeToast = function (message, type) {
    if (document.querySelector('.modal.show')) return null;
    type = type === 'error' ? 'error' : 'success';
    var el = document.createElement('div');
    el.className = 'u435-t is-in' + (type === 'error' ? ' is-err' : '');
    el.setAttribute('role', 'status');
    var iconSvg = type === 'error'
      ? '<span class="er"><svg viewBox="0 0 24 24"><path d="M12 7v6M12 17h.01"/></svg></span>'
      : '<span class="ok"><svg viewBox="0 0 24 24"><path d="m6 12.5 4 4 8-9"/></svg></span>';
    el.innerHTML = '<span class="u435-ic" aria-hidden="true">' + iconSvg + '</span>' +
      '<span class="u435-tx"></span>' +
      '<button type="button" class="u435-x" aria-label="Đóng thông báo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>' +
      '<span class="u435-pb" aria-hidden="true"></span>';
    el.querySelector('.u435-tx').textContent = String(message || '');
    var t = { el: el, opener: document.activeElement };
    el.querySelector('.u435-x').addEventListener('click', function () { dismiss(t); });
    swipe(t);
    toasts.push(t);
    if (!rm) {
      el.style.setProperty('--y', '84px'); el.style.setProperty('--s', '.9'); el.style.setProperty('--o', '0');
      el.style.transition = 'none';
      rg.appendChild(el);
      void el.offsetWidth;
      el.style.transition = '';
    } else rg.appendChild(el);
    bar(t, LIFE);
    var live = toasts.filter(function (x) { return !x.gone; });
    if (live.length > MAX) dismiss(live[0], 0, true);
    layout();
    announce(String(message || ''));
    return t;
  };
})();
</script>
@endpush
@endonce
