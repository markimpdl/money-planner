<?php
// =============================================================
// OrtoFin — Layout: header da área logada
// Menu lateral (.sb) + conteúdo (.ct > .page). Páginas públicas
// usam views/layouts/public_header.php.
// A view define $pageTitle e $activePage antes do require.
// =============================================================

$flash    = get_flash();
$authUser = auth();
$lang     = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
$active   = $activePage ?? '';

// [chave da página, rota, ícone, chave de tradução, feature Premium]
$navGroups = [
    '' => [
        ['dashboard',  '/dashboard',  'home',  'nav.dashboard',  null],
        ['consultant', '/consultant', 'chat',  'nav.consultant', null],
        ['statement',  '/statement',  'doc',   'nav.statement',  null],
        ['history',    '/history',    'clock', 'nav.history',    null],
        ['incomes',    '/incomes',    'in',    'nav.incomes',    null],
        ['expenses',   '/expenses',   'out',   'nav.expenses',   null],
        ['budgets',    '/budgets',    'pie',   'nav.budgets',    null],
        ['debts',      '/debts',      'card',  'nav.debts',      'debt_tracking'],
    ],
    'nav.group_wealth' => [
        ['reserves',    '/reserves',    'safe',  'nav.reserves',    null],
        ['btc',         '/btc',         'coin',  'nav.crypto',      'crypto_module'],
        ['assets',      '/holdings',      'house', 'nav.assets',      null],
        ['projections', '/projections', 'trend', 'nav.projections', null],
    ],
    'nav.group_account' => [
        ['people',  '/people',  'people', 'nav.people',  null],
        ['audit',   '/audit',   'undo',   'nav.audit',   null],
        ['rates',   '/rates',   'swap',   'nav.rates',   null],
        ['profile', '/profile', 'user',   'nav.profile', null],
    ],
];

$planLabel  = (int)($authUser['plan_id'] ?? 1) === 2 ? __t('plan.premium_name') : __t('plan.free_name');
$initial    = mb_strtoupper(mb_substr($authUser['name'] ?? '?', 0, 1));
$targetLang = $lang === 'pt' ? 'en' : 'pt';

require ROOT_PATH . '/views/layouts/head.php';
?>
<body>
<a class="sr-only" href="#main"><?= e(__t('nav.skip')) ?></a>
<div class="app">
  <nav class="sb" aria-label="<?= e(__t('nav.main')) ?>">
    <div class="logo">
      <a href="<?= APP_URL ?>/dashboard" aria-label="<?= e(__t('nav.dashboard')) ?>">
        <img class="lg-l" src="<?= asset('assets/brand/wordmark-light.png') ?>" alt="OrtoFin">
        <img class="lg-d" src="<?= asset('assets/brand/wordmark-dark.png') ?>" alt="OrtoFin">
      </a>
      <p><?= e($planLabel) ?></p>
    </div>
    <a class="quick" href="<?= APP_URL ?>/consultant"><?= icon('plus', 16) ?><?= e(__t('nav.quick_orto')) ?></a>

    <?php foreach ($navGroups as $groupKey => $items): ?>
      <?php if ($groupKey !== ''): ?><p class="grp"><?= e(__t($groupKey)) ?></p><?php endif; ?>
      <?php foreach ($items as [$key, $href, $ico, $labelKey, $feature]): ?>
        <a class="nv<?= $active === $key ? ' on' : '' ?>" href="<?= APP_URL . $href ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
          <?= icon($ico) ?><?= e(__t($labelKey)) ?>
          <?php if ($feature !== null && !can_use($feature)): ?><span class="prem"><?= e(__t('plan.premium_name')) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <?php if (is_admin()): ?>
      <p class="grp"><?= e(__t('nav.group_admin')) ?></p>
      <a class="nv" href="<?= APP_URL ?>/admin/"><?= icon('shield') ?><?= e(__t('nav.admin')) ?></a>
    <?php endif; ?>

    <div class="foot">
      <a class="who" href="<?= APP_URL ?>/profile">
        <?php if (!empty($authUser['profile_photo'])): ?>
          <img class="avatar" src="<?= APP_URL ?>/uploads/<?= e($authUser['profile_photo']) ?>" alt="">
        <?php else: ?>
          <span class="avatar" aria-hidden="true"><?= e($initial) ?></span>
        <?php endif; ?>
        <span><?= e($authUser['name'] ?? '') ?></span>
      </a>
      <div class="links">
        <a href="<?= APP_URL ?>/language?lang=<?= $targetLang ?>" title="<?= e(__t('nav.toggle_lang')) ?>"><?= strtoupper($targetLang) ?></a>
        <a href="<?= APP_URL ?>/terms"><?= e(__t('legal.terms_link')) ?></a>
        <a href="<?= APP_URL ?>/logout"><?= e(__t('nav.logout')) ?></a>
      </div>
    </div>
  </nav>

  <main class="ct" id="main">
    <div class="page">
      <?php require ROOT_PATH . '/views/partials/flash.php'; ?>
