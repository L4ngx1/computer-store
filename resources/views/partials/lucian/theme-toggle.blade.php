<button type="button"
        class="btn border-0 p-0 theme-icon-btn"
        id="siteThemeToggle"
        aria-pressed="false"
        aria-label="Chuyển giao diện Sáng / Tối"
        title="Chuyển giao diện Sáng / Tối">
  <span class="theme-ic-wrap" aria-hidden="true">
    <svg class="theme-ic theme-ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="4"/>
      <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
    </svg>
    <svg class="theme-ic theme-ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
    </svg>
  </span>
  <span class="visually-hidden theme-label-to-dark">Chuyển sang giao diện tối</span>
  <span class="visually-hidden theme-label-to-light">Chuyển sang giao diện sáng</span>
</button>

@once
@push('scripts')
<script>
(function () {
  var btn = document.getElementById('siteThemeToggle');
  if (!btn || btn.dataset.themeInit) return;
  btn.dataset.themeInit = '1';

  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var meta = document.querySelector('meta[name="color-scheme"]');

  function systemScheme() {
    return mq && mq.matches ? 'dark' : 'light';
  }

  function storedScheme() {
    try {
      var v = localStorage.getItem('color-scheme');
      return v === 'light' || v === 'dark' ? v : null;
    } catch (e) {
      return null;
    }
  }

  function applyTheme(stored) {
    var resolved = stored || systemScheme();
    if (meta) meta.setAttribute('content', stored || 'light dark');
    if (stored) {
      document.documentElement.setAttribute('data-theme', stored);
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    document.documentElement.setAttribute('data-bs-theme', resolved);
    btn.setAttribute('aria-pressed', String(resolved === 'dark'));
    var nextLabel = resolved === 'dark' ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối';
    btn.setAttribute('aria-label', nextLabel);
    btn.setAttribute('title', nextLabel);
    document.dispatchEvent(new CustomEvent('theme:change', { detail: { theme: resolved, stored: stored } }));
  }

  btn.addEventListener('click', function () {
    var current = storedScheme() || systemScheme();
    var target = current === 'dark' ? 'light' : 'dark';
    var sys = systemScheme();
    try {
      if (target === sys) {
        localStorage.removeItem('color-scheme');
        applyTheme(null);
      } else {
        localStorage.setItem('color-scheme', target);
        applyTheme(target);
      }
    } catch (e) {
      applyTheme(target);
    }
  });

  if (mq && mq.addEventListener) {
    mq.addEventListener('change', function () {
      applyTheme(storedScheme());
    });
  }

  window.addEventListener('storage', function (e) {
    if (e.key === 'color-scheme') {
      applyTheme(storedScheme());
    }
  });

  applyTheme(storedScheme());
})();
</script>
@endpush
@endonce
