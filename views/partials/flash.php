<?php
// =============================================================
// OrtoFin — Aviso de resultado (flash) no topo do conteúdo
// Espera $flash no escopo. O toast de desfazer cobre o caso com
// audit_id; aqui fica só a mensagem.
// =============================================================
if (empty($flash['message'])) {
    return;
}
$flashType = in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
?>
<div class="flash <?= $flashType ?>" id="flashMsg" role="<?= $flashType === 'danger' ? 'alert' : 'status' ?>">
  <span><?= e($flash['message']) ?></span>
  <button type="button" class="x" data-dismiss="#flashMsg" aria-label="<?= e(__t('btn.close')) ?>">&times;</button>
</div>
