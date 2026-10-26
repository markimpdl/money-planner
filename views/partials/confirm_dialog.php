<?php
// =============================================================
// OrtoFin — Diálogo de confirmação
// Qualquer <form data-confirm="texto"> passa por aqui antes de enviar
// (app.js). Substitui o confirm() nativo.
// =============================================================
?>
<dialog class="dlg" id="confirmDialog" aria-labelledby="confirmText">
  <p id="confirmText"></p>
  <div class="form-acts" style="justify-content:flex-end">
    <button type="button" class="bs" data-confirm-cancel><?= e(__t('btn.cancel')) ?></button>
    <button type="button" class="bp" data-confirm-ok><?= e(__t('btn.confirm')) ?></button>
  </div>
</dialog>
