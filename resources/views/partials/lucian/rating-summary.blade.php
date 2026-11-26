<!-- Lucian UX/UI Prompt #446 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#446 -->

@php
    $avg = (float) ($reviewStats['average'] ?? 0);
    $totalReviews = (int) ($reviewStats['total'] ?? 0);
    $dist = [
        (int) ($reviewStats['distribution'][5] ?? 0),
        (int) ($reviewStats['distribution'][4] ?? 0),
        (int) ($reviewStats['distribution'][3] ?? 0),
        (int) ($reviewStats['distribution'][2] ?? 0),
        (int) ($reviewStats['distribution'][1] ?? 0),
    ];
@endphp

<div class="ux u446" id="ratingSummaryWidget" data-avg="{{ number_format($avg, 1, '.', '') }}" data-total="{{ $totalReviews }}" data-dist='@json($dist)'>
  <div class="u446-w">
    <div class="u446-avg">
      <span class="u446-n" aria-hidden="true">{{ number_format($avg, 1) }}</span>
      <span class="u446-st" role="img" aria-label="Điểm trung bình {{ number_format($avg, 1) }} trên 5">
        <svg class="bs" viewBox="0 0 101 18" aria-hidden="true"></svg>
        <svg class="fl" viewBox="0 0 101 18" aria-hidden="true"></svg>
      </span>
      <span class="u446-dt">Dựa trên {{ $totalReviews }} đánh giá</span>
    </div>
    <ul class="u446-ls" aria-label="Phân bố đánh giá"></ul>
  </div>
</div>

@once
@push('scripts')
<script>
(function () {
  var root = document.getElementById('ratingSummaryWidget');
  if (!root) return;
  var rm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var AVG = parseFloat(root.dataset.avg || '0') || 0;
  var DIST = JSON.parse(root.dataset.dist || '[0,0,0,0,0]');
  var total = DIST.reduce(function (a, b) { return a + b; }, 0);
  var max = Math.max(1, Math.max.apply(null, DIST));
  var num = root.querySelector('.u446-n'), st = root.querySelector('.u446-st'), ls = root.querySelector('.u446-ls');
  var STAR = 'M9 1.3l2.3 4.8 5.2.7-3.8 3.6.9 5.2L9 13.1l-4.6 2.5.9-5.2L1.5 6.8l5.2-.7z';
  var stars = [0, 1, 2, 3, 4].map(function (k) { return '<path transform="translate(' + k * 20.75 + ' 0)" d="' + STAR + '"/>'; }).join('');
  st.querySelector('.bs').innerHTML = stars;
  st.querySelector('.fl').innerHTML = stars;

  var half = Math.round(AVG * 2) / 2, whole = Math.floor(half);
  var w = whole * 20.75 + (half - whole) * 18;
  st.style.setProperty('--cut', (101 - w).toFixed(2) + 'px');

  var STAR_S = '<svg viewBox="0 0 18 18" aria-hidden="true"><path d="' + STAR + '"/></svg>';
  ls.innerHTML = DIST.map(function (n, k) {
    var p = total > 0 ? Math.round(n / total * 100) : 0;
    var barScale = total > 0 ? (n / max).toFixed(3) : '0';
    return '<li class="u446-row" tabindex="0" aria-label="' + (5 - k) + ' sao: ' + n + ' đánh giá, ' + p + '%">' +
      '<span aria-hidden="true">' + (5 - k) + STAR_S + '</span>' +
      '<span class="u446-bar" aria-hidden="true"><i style="--k:' + k + ';--p:' + barScale + '"></i></span>' +
      '<span class="u446-v" aria-hidden="true"><b>' + p + '%</b><em>' + n + '</em></span></li>';
  }).join('');

  var rows = [].slice.call(ls.children);
  function on(r) { rows.forEach(function (x) { x.classList.toggle('is-on', x === r); }); ls.classList.toggle('is-hov', !!r); }
  rows.forEach(function (r) {
    r.addEventListener('pointerenter', function () { on(r); });
    r.addEventListener('focus', function () { on(r); });
    r.addEventListener('blur', function () { on(null); });
  });
  ls.addEventListener('pointerleave', function () { on(null); });

  function play() {
    root.classList.add('is-in');
    if (rm || AVG === 0) { num.textContent = AVG.toFixed(1); return; }
    var t0 = performance.now(), dur = 850;
    (function step(t) {
      if (!root.isConnected) return;
      var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      num.textContent = (AVG * e).toFixed(1);
      if (k < 1) requestAnimationFrame(step);
    })(t0);
  }

  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      if (es.some(function (e) { return e.isIntersecting; })) { io.disconnect(); play(); }
    }, { threshold: .2 });
    io.observe(root);
  } else {
    play();
  }
})();
</script>
@endpush
@endonce
