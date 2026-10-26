<?php
// =============================================================
// OrtoFin — Folha de instalação do app (PWA)
// Android: botão Instalar (beforeinstallprompt). iPhone: 3 passos.
// Não aparece em display-mode standalone; depois de "Agora não"
// fica só o botão "Instalar app" ([data-pwa-install]) — app.js.
// =============================================================
?>
<div class="sheet hidden" id="pwaSheet" role="dialog" aria-modal="false" aria-labelledby="pwaTitle">
  <div class="between" style="align-items:flex-start">
    <div class="row" style="gap:12px;align-items:center">
      <img src="<?= asset('assets/pwa/icon-192.png') ?>" alt="" width="44" height="44" style="border-radius:10px">
      <div>
        <p id="pwaTitle" class="strong"><?= e(__t('pwa.title')) ?></p>
        <p class="small muted"><?= e(__t('pwa.subtitle')) ?></p>
      </div>
    </div>
  </div>
  <div data-pwa-android>
    <p class="mt16"><?= e(__t('pwa.android_text')) ?></p>
    <div class="form-acts mt16">
      <button type="button" class="bp" data-pwa-accept><?= e(__t('pwa.install')) ?></button>
      <button type="button" class="bs" data-pwa-later><?= e(__t('pwa.later')) ?></button>
    </div>
  </div>
  <div data-pwa-ios class="hidden">
    <ol>
      <li><?= e(__t('pwa.ios_step1')) ?></li>
      <li><?= e(__t('pwa.ios_step2')) ?></li>
      <li><?= e(__t('pwa.ios_step3')) ?></li>
    </ol>
    <button type="button" class="bs" data-pwa-later><?= e(__t('pwa.ok')) ?></button>
  </div>
</div>
