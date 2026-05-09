<?php
// =============================================================
// Money Planner v2 — Undo toast partial
// Renders the "Se arrependeu? Você pode desfazer (Xs)" toast at
// the bottom-right corner whenever the current flash carries an
// audit_id. The countdown is purely visual — the 10-second window
// is enforced server-side by AuditService::findRecent().
//
// Expects $flash to be in scope (set by header.php).
// =============================================================
if (empty($flash['audit_id'])) {
    return;
}
?>
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1090;">
  <div id="undoToast"
       class="toast align-items-center border-0 shadow"
       role="status"
       aria-live="polite"
       aria-atomic="true"
       data-bs-autohide="false"
       style="background-color:#ffffff;--bs-toast-bg:#ffffff;">
    <div class="d-flex align-items-center gap-2 p-3">
      <i class="bi bi-arrow-counterclockwise text-primary fs-5"></i>
      <span class="me-auto small">
        <?= e(__t('undo.message')) ?>
        (<span id="undoSeconds" class="fw-bold">10</span>s)
      </span>
      <form method="post" action="<?= APP_URL ?>/undo.php" class="m-0">
        <?= csrf_field() ?>
        <input type="hidden" name="audit_id" value="<?= (int)$flash['audit_id'] ?>">
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="bi bi-arrow-counterclockwise me-1"></i><?= e(__t('undo.button')) ?>
        </button>
      </form>
      <button type="button"
              class="btn-close ms-2"
              data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>
<script>
// Bootstrap JS é carregado pelo footer.php (depois deste script).
// DOMContentLoaded garante que window.bootstrap já existe quando rodarmos.
document.addEventListener('DOMContentLoaded', function () {
    const toastEl = document.getElementById('undoToast');
    if (!toastEl || !window.bootstrap) return;
    const secondsEl = document.getElementById('undoSeconds');
    const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
    toast.show();

    let remaining = 10;
    const interval = setInterval(function () {
        remaining -= 1;
        if (secondsEl) {
            secondsEl.textContent = String(Math.max(remaining, 0));
        }
        if (remaining <= 0) {
            clearInterval(interval);
            toast.hide();
        }
    }, 1000);
});
</script>
