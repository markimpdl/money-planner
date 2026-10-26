<?php
// =============================================================
// OrtoFin — Layout: header do painel administrativo
// Mesmo shell da área logada, com menu próprio e "Voltar ao app".
// A view define $pageTitle e o controller $activeAdmin.
// Fecha com views/layouts/footer.php.
// =============================================================

$flash    = get_flash();
$authUser = auth();
$pageCss  = array_merge(['admin'], (array)($pageCss ?? []));

$adminNav = [
    ['overview', '/admin/',             'home',   'admin.nav.overview'],
    ['accounts', '/admin/accounts.php', 'people', 'admin.nav.accounts'],
    ['ai',       '/admin/ai.php',       'chat',   'admin.nav.ai'],
    ['billing',  '/admin/billing.php',  'safe',   'admin.nav.billing'],
];

require ROOT_PATH . '/views/layouts/head.php';
?>
<body>
<a class="sr-only" href="#main"><?= e(__t('nav.skip')) ?></a>
<div class="app">
  <nav class="sb" aria-label="<?= e(__t('admin.nav.label')) ?>">
    <div class="logo">
      <a href="<?= APP_URL ?>/admin/" aria-label="<?= e(__t('admin.nav.overview')) ?>">
        <img class="lg-l" src="<?= asset('assets/brand/wordmark-light.png') ?>" alt="OrtoFin">
        <img class="lg-d" src="<?= asset('assets/brand/wordmark-dark.png') ?>" alt="OrtoFin">
      </a>
      <p class="strong" style="color:var(--ink)"><?= e(__t('nav.admin')) ?></p>
    </div>
    <?php foreach ($adminNav as [$key, $href, $ico, $labelKey]): ?>
      <a class="nv<?= ($activeAdmin ?? '') === $key ? ' on' : '' ?>" href="<?= APP_URL . $href ?>"<?= ($activeAdmin ?? '') === $key ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><?= e(__t($labelKey)) ?></a>
    <?php endforeach; ?>
    <p class="grp"><?= e(__t('admin.nav.exit')) ?></p>
    <a class="nv" href="<?= APP_URL ?>/dashboard.php"><?= icon('back') ?><?= e(__t('admin.nav.back')) ?></a>
    <div class="foot">
      <div>
        <p class="strong"><?= e($authUser['name'] ?? '') ?></p>
        <p class="small muted"><?= e(__t('admin.role')) ?></p>
      </div>
    </div>
  </nav>

  <main class="ct" id="main">
    <div class="page">
      <?php require ROOT_PATH . '/views/partials/flash.php'; ?>
