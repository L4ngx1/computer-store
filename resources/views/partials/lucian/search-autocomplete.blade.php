<!-- Lucian UX/UI Prompt #429 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#429 -->

<form action="{{ route('client.search') }}" method="GET" class="ux u429" data-suggest-url="{{ route('client.search.suggest') }}">
  <div class="u429-w">
    <label class="u429-f">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
      <input class="u429-in" type="text" name="q" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-label="Tìm kiếm sản phẩm" placeholder="Tìm PC, Laptop, linh kiện..." value="{{ is_string(request('q')) ? request('q') : '' }}" autocomplete="off" spellcheck="false">
      <kbd class="u429-kb d-none d-xl-grid" aria-hidden="true"></kbd>
    </label>
    <div class="u429-dd"><i class="u429-pill" aria-hidden="true"></i><div class="u429-lb" role="listbox"></div></div>
  </div>
  <p class="u429-live" role="status"></p>
</form>

@once
@push('scripts')
<script>
(function () {
  var root = document.querySelector('.u429');
  if (!root || root.dataset.u429Init) return;
  root.dataset.u429Init = '1';
  var q = function (s) { return root.querySelector(s); };
  var input = q('.u429-in'), kbd = q('.u429-kb'), pill = q('.u429-pill'), lb = q('.u429-lb'), live = q('.u429-live');
  var suggestUrl = root.dataset.suggestUrl;
  var mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent || '');
  var uid = 'u429-' + Math.random().toString(36).slice(2, 7);
  lb.id = uid + 'lb';
  input.setAttribute('aria-controls', lb.id);
  if (kbd) kbd.textContent = mac ? '⌘K' : 'Ctrl K';

  var list = [], act = -1, timer = 0, lastCompositionEndAt = null;
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function hl(s, t) {
    var i = s.toLowerCase().indexOf(t.toLowerCase());
    return i < 0 ? esc(s) : esc(s.slice(0, i)) + '<mark>' + esc(s.slice(i, i + t.length)) + '</mark>' + esc(s.slice(i + t.length));
  }
  function setOpen(v) {
    root.classList.toggle('is-open', v);
    input.setAttribute('aria-expanded', v ? 'true' : 'false');
    if (!v) input.removeAttribute('aria-activedescendant');
  }
  function paint(jump) {
    Array.prototype.forEach.call(lb.querySelectorAll('.u429-o'), function (o, i) { o.setAttribute('aria-selected', i === act ? 'true' : 'false'); });
    if (jump) { pill.style.transition = 'none'; void pill.offsetWidth; }
    pill.style.setProperty('--py', (Math.max(0, act) * 46) + 'px');
    pill.style.setProperty('--po', act >= 0 ? 1 : 0);
    if (jump) { void pill.offsetWidth; pill.style.transition = ''; }
    if (act >= 0) input.setAttribute('aria-activedescendant', uid + act); else input.removeAttribute('aria-activedescendant');
  }
  function renderItems(items, kw) {
    list = items || [];
    lb.innerHTML = list.length ? list.map(function (d, i) {
      return '<a href="' + esc(d.url) + '" class="u429-o" role="option" id="' + uid + i + '" aria-selected="false" style="--i:' + i + '">' +
        '<span class="u429-ic" aria-hidden="true"><img src="' + esc(d.thumbnail) + '" alt=""></span>' +
        '<span class="u429-t">' + hl(d.name, kw) + '</span>' +
        '<span class="u429-m">' + esc(d.price_formatted) + '</span>' +
        '<span class="u429-en" aria-hidden="true">↵</span></a>';
    }).join('') : '<div class="u429-no">Không tìm thấy sản phẩm phù hợp</div>';
    setOpen(true);
    act = list.length ? 0 : -1;
    paint(true);
    live.textContent = list.length ? ('Tìm thấy ' + list.length + ' gợi ý') : 'Không có gợi ý';
  }
  async function fetchSuggest() {
    var kw = input.value.trim();
    if (!kw) { list = []; setOpen(false); return; }
    try {
      var res = await fetch(suggestUrl + '?q=' + encodeURIComponent(kw), { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      var data = await res.json();
      if (input.value.trim() === kw) renderItems(data.items || [], kw);
    } catch (e) {}
  }

  input.addEventListener('compositionend', function (e) { lastCompositionEndAt = e.timeStamp; });
  input.addEventListener('input', function () {
    clearTimeout(timer);
    if (!input.value.trim()) { list = []; setOpen(false); return; }
    timer = setTimeout(fetchSuggest, 180);
  });
  input.addEventListener('focus', function () {
    if (input.value.trim() && list.length) setOpen(true);
  });
  input.addEventListener('keydown', function (e) {
    var open = root.classList.contains('is-open');
    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && list.length) {
      e.preventDefault();
      if (!open) { setOpen(true); return; }
      act = (act + (e.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length;
      paint(false);
    } else if (e.key === 'Enter') {
      if (e.isComposing || e.keyCode === 229 || (lastCompositionEndAt !== null && Math.abs(e.timeStamp - lastCompositionEndAt) < 50)) {
        e.preventDefault();
        return;
      }
      if (open && act >= 0 && list[act]) {
        e.preventDefault();
        window.location.href = list[act].url;
      }
    } else if (e.key === 'Escape' && open) {
      e.preventDefault();
      e.stopPropagation();
      setOpen(false);
    }
  });
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      input.focus({ preventScroll: true });
      input.select();
    }
  });
  q('.u429-dd').addEventListener('mousedown', function (e) { e.preventDefault(); });
  lb.addEventListener('pointermove', function (e) {
    var o = e.target.closest('.u429-o');
    if (!o) return;
    var i = Array.prototype.indexOf.call(lb.children, o);
    if (i !== act) { act = i; paint(false); }
  });
  root.addEventListener('focusout', function (e) {
    if (!e.relatedTarget || !root.contains(e.relatedTarget)) setOpen(false);
  });
})();
</script>
@endpush
@endonce
