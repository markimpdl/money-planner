<?php
// =============================================================
// OrtoFin — Botões de login social + divisor "ou com e-mail".
// Espera $ssoIntent ('login' | 'register'). Some quando nenhum
// provedor está configurado no .env.
// =============================================================
$ssoList = sso_providers();
if (empty($ssoList)) {
    return;
}
?>
<div class="sso">
  <?php foreach ($ssoList as $key => $label): ?>
    <a href="<?= APP_URL ?>/oauth.php?provider=<?= urlencode($key) ?>&amp;intent=<?= urlencode($ssoIntent) ?>"><?= e(__t('auth.sso_continue', ['provider' => $label])) ?></a>
  <?php endforeach; ?>
</div>
<p class="or"><?= e(__t('auth.or_email')) ?></p>
