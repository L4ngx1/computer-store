<dialog id="appConfirmDialog" class="cs-dialog" aria-labelledby="appConfirmTitle" aria-describedby="appConfirmMessage">
  <div class="cs-dialog-card">
    <div class="cs-dialog-head">
      <span class="cs-dialog-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></span>
      <h2 id="appConfirmTitle" class="h6 fw-bold mb-0">Xác nhận thao tác</h2>
      <button type="button" class="btn-close ms-auto" id="appConfirmClose" aria-label="Đóng hộp thoại"></button>
    </div>
    <p id="appConfirmMessage" class="cs-dialog-body mb-0">Bạn có chắc muốn thực hiện thao tác này?</p>
    <div class="cs-dialog-foot">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" id="appConfirmCancel" autofocus>Hủy</button>
      <button type="button" class="btn btn-danger rounded-pill px-4 fw-semibold" id="appConfirmProceed">Xác nhận</button>
    </div>
  </div>
</dialog>

@once
@push('scripts')
<script>
(function () {
  var dialog = document.getElementById('appConfirmDialog');
  var titleEl = document.getElementById('appConfirmTitle');
  var msgEl = document.getElementById('appConfirmMessage');
  var cancelBtn = document.getElementById('appConfirmCancel');
  var closeBtn = document.getElementById('appConfirmClose');
  var proceedBtn = document.getElementById('appConfirmProceed');
  var pendingForm = null;
  var pendingCallback = null;

  function openConfirm(opts) {
    if (!dialog || typeof dialog.showModal !== 'function') {
      if (opts && typeof opts.onConfirm === 'function') opts.onConfirm();
      return;
    }
    titleEl.textContent = (opts && opts.title) || 'Xác nhận thao tác';
    msgEl.textContent = (opts && opts.message) || 'Bạn có chắc muốn thực hiện thao tác này?';
    proceedBtn.textContent = (opts && opts.confirmText) || 'Xác nhận';
    proceedBtn.className = 'btn rounded-pill px-4 fw-semibold ' + ((opts && opts.confirmClass) || 'btn-danger');
    pendingForm = (opts && opts.form) || null;
    pendingCallback = (opts && opts.onConfirm) || null;
    dialog.returnValue = '';
    dialog.showModal();
  }

  window.openAppConfirm = openConfirm;

  if (dialog) {
    cancelBtn?.addEventListener('click', function () { dialog.close('cancel'); });
    closeBtn?.addEventListener('click', function () { dialog.close('cancel'); });
    proceedBtn?.addEventListener('click', function () { dialog.close('confirm'); });

    dialog.addEventListener('click', function (e) {
      var rect = dialog.getBoundingClientRect();
      var outside = e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
      if (outside) dialog.close('cancel');
    });

    dialog.addEventListener('close', function () {
      var rv = dialog.returnValue;
      dialog.returnValue = '';
      var form = pendingForm;
      var cb = pendingCallback;
      pendingForm = null;
      pendingCallback = null;
      if (rv !== 'confirm') return;
      if (typeof cb === 'function') {
        cb();
      } else if (form) {
        form.dataset.confirmBypass = '1';
        form.submit();
      }
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form[data-confirm]');
    if (!form) return;
    if (form.dataset.confirmBypass === '1') {
      delete form.dataset.confirmBypass;
      return;
    }
    e.preventDefault();
    openConfirm({
      title: form.dataset.confirmTitle || 'Xác nhận thao tác',
      message: form.dataset.confirm,
      confirmText: form.dataset.confirmBtn || 'Xác nhận',
      confirmClass: form.dataset.confirmClass || 'btn-danger',
      form: form
    });
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-password-toggle]');
    if (!btn) return;
    var targetId = btn.dataset.passwordToggle;
    var input = targetId ? document.getElementById(targetId) : btn.closest('.input-group')?.querySelector('input');
    if (!input) return;
    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.setAttribute('aria-pressed', String(isHidden));
    btn.setAttribute('aria-label', isHidden ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    var icon = btn.querySelector('i');
    if (icon) {
      icon.classList.toggle('bi-eye', !isHidden);
      icon.classList.toggle('bi-eye-slash', isHidden);
    }
  });
})();
</script>
@endpush
@endonce
