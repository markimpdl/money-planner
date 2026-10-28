<?php
// =============================================================
// OrtoFin — Layout: header das páginas públicas
// (landing, entrar, criar conta, senha, termos, checkout)
// $publicNote: texto opcional à direita (ex.: "Pagamento processado pelo Asaas").
// =============================================================

$flash      = get_flash();
$lang       = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
$targetLang = $lang === 'pt' ? 'en' : 'pt';

require ROOT_PATH . '/views/layouts/head.php';
?>
<body>
<div class="pub">
  <header class="pub-h">
    <a href="<?= APP_URL ?>/<?= auth() ? 'dashboard.php' : '' ?>" aria-label="<?= e(__t('pub.home_link')) ?>" style="display:inline-flex">
      <img class="lg-l" src="<?= asset('assets/brand/wordmark-light.png') ?>" alt="OrtoFin">
      <img class="lg-d" src="<?= asset('assets/brand/wordmark-dark.png') ?>" alt="OrtoFin">
    </a>
    <div class="row" style="gap:12px">
      <?php if (!empty($publicNote)): ?>
        <span class="small muted row pub-note" style="gap:6px"><?= icon('lock', 16) ?><?= e($publicNote) ?></span>
      <?php endif; ?>
      <?php if (!empty($publicNav)): ?><?= $publicNav ?><?php endif; ?>
      <a class="small" href="<?= APP_URL ?>/lang.php?lang=<?= $targetLang ?>" title="<?= e(__t('nav.toggle_lang')) ?>" style="color:var(--ink);text-decoration:none"><?= strtoupper($targetLang) ?></a>
      <?= theme_toggle(40) ?>
    </div>
  </header>
  <main class="pub-m" id="main">
    <?php if (!empty($flash['message'])): ?>
      <div style="max-width:640px;margin:0 auto 16px"><?php require ROOT_PATH . '/views/partials/flash.php'; ?></div>
    <?php endif; ?>
