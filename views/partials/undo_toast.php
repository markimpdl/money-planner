<?php
// =============================================================
// OrtoFin — Toast "Desfazer" (10 s)
// Aparece quando o flash atual carrega um audit_id. A contagem é só
// visual; a janela de 10 s é garantida no servidor por
// AuditService::findRecent(). O app.js faz a contagem regressiva.
//
// Espera $flash no escopo (definido no header).
// =============================================================
if (empty($flash['audit_id'])) {
    return;
}
?>
<div class="toast" id="undoToast" role="status" aria-live="polite" aria-atomic="true" data-seconds="10">
  <span><?= e(__t('undo.message')) ?> (<span data-undo-seconds>10</span>s)</span>
  <form method="post" action="<?= APP_URL ?>/undo.php" style="margin:0">
    <?= csrf_field() ?>
    <input type="hidden" name="audit_id" value="<?= (int)$flash['audit_id'] ?>">
    <button type="submit" class="bs bsm"><?= icon('undo', 14) ?><?= e(__t('undo.button')) ?></button>
  </form>
  <button type="button" class="blink" data-dismiss="#undoToast" aria-label="<?= e(__t('btn.close')) ?>"><?= icon('x', 16) ?></button>
</div>
