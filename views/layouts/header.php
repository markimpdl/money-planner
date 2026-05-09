<?php
// =============================================================
// Money Planner v2 — Layout: header
// =============================================================

$flash    = get_flash();
$authUser = auth();
$isLogged = $authUser !== null;
$lang     = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/intro.js@7.2.0/minified/introjs.min.css" rel="stylesheet">
  <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
  <style>
    .introjs-skipbutton {
      font-size: 1.2rem !important;
      line-height: 1 !important;
      padding: 2px 8px !important;
      border: none !important;
      color: #6c757d !important;
    }
    .introjs-skipbutton:hover { color: #212529 !important; }
  </style>

<?php
// Google Analytics 4 — só carrega com ID configurado + consent opt-in explícito do usuário.
$gaEnabled = GA4_MEASUREMENT_ID !== ''
    && $isLogged
    && !empty($authUser['analytics_consent_at']);
?>
<?php
// Consome evento enfileirado pelo request anterior (independe de $gaEnabled
// pra não deixar eventos stale presos na sessão quando o consent é revogado).
$queuedEvent = null;
if (!empty($_SESSION['ga_queued_event'])) {
    $queuedEvent = $_SESSION['ga_queued_event'];
    unset($_SESSION['ga_queued_event']);
}
?>
<?php if ($gaEnabled): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(GA4_MEASUREMENT_ID) ?>"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '<?= e(GA4_MEASUREMENT_ID) ?>', {
      anonymize_ip: true,
      allow_google_signals: false,
      allow_ad_personalization_signals: false
    });
    <?php if ($queuedEvent): ?>
    gtag('event', <?= json_encode($queuedEvent['name']) ?>, <?= json_encode($queuedEvent['params'] ?: new stdClass) ?>);
    <?php endif; ?>
  </script>
<?php endif; ?>
</head>
<body class="<?= $isLogged ? 'app-layout' : 'auth-layout' ?>">

<?php if ($isLogged): ?>
<!-- ============================================================
     Sidebar (usuário autenticado)
     ============================================================ -->
<nav class="sidebar" id="sidebar">
  <a href="<?= APP_URL ?>/dashboard.php" class="sidebar-brand">
    <i class="bi bi-wallet2 me-2"></i><?= APP_NAME ?>
  </a>

  <ul class="nav flex-column mt-2 flex-grow-1">
    <li class="nav-item">
      <a href="<?= APP_URL ?>/dashboard.php"
         class="nav-link <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> <?= __t('nav.dashboard') ?>
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/people.php"
         class="nav-link <?= ($activePage ?? '') === 'people' ? 'active' : '' ?>">
        <i class="bi bi-people"></i> <?= __t('nav.people') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-incomes" href="<?= APP_URL ?>/incomes.php"
         class="nav-link <?= ($activePage ?? '') === 'incomes' ? 'active' : '' ?>">
        <i class="bi bi-arrow-up-circle"></i> <?= __t('nav.incomes') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-expenses" href="<?= APP_URL ?>/expenses.php"
         class="nav-link <?= ($activePage ?? '') === 'expenses' ? 'active' : '' ?>">
        <i class="bi bi-arrow-down-circle"></i> <?= __t('nav.expenses') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-budgets" href="<?= APP_URL ?>/budgets.php"
         class="nav-link <?= ($activePage ?? '') === 'budgets' ? 'active' : '' ?>">
        <i class="bi bi-clipboard-data"></i> <?= __t('nav.budgets') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-reserves" href="<?= APP_URL ?>/reserves.php"
         class="nav-link <?= ($activePage ?? '') === 'reserves' ? 'active' : '' ?>">
        <i class="bi bi-piggy-bank"></i> <?= __t('nav.reserves') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-btc" href="<?= APP_URL ?>/btc.php"
         class="nav-link <?= ($activePage ?? '') === 'btc' ? 'active' : '' ?>">
        <i class="bi bi-coin"></i> <?= __t('nav.crypto') ?>
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/assets.php"
         class="nav-link <?= ($activePage ?? '') === 'assets' ? 'active' : '' ?>">
        <i class="bi bi-building"></i> <?= __t('nav.assets') ?>
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/rates.php"
         class="nav-link <?= ($activePage ?? '') === 'rates' ? 'active' : '' ?>">
        <i class="bi bi-graph-up"></i> <?= __t('nav.rates') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-projections" href="<?= APP_URL ?>/projections.php"
         class="nav-link <?= ($activePage ?? '') === 'projections' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i> <?= __t('nav.projections') ?>
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/statement.php"
         class="nav-link <?= ($activePage ?? '') === 'statement' ? 'active' : '' ?>">
        <i class="bi bi-receipt"></i> <?= __t('nav.statement') ?>
      </a>
    </li>

    <li class="nav-item mt-2">
      <div class="px-3 pb-1" style="font-size:.65rem;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.35)">
        <?= __t('nav.tools') ?>
      </div>
    </li>
    <li class="nav-item">
      <a id="nav-consultant" href="<?= APP_URL ?>/consultant.php"
         class="nav-link <?= ($activePage ?? '') === 'consultant' ? 'active' : '' ?>">
        <i class="bi bi-robot"></i> <?= __t('nav.consultant') ?>
      </a>
    </li>
    <li class="nav-item">
      <a id="nav-audit" href="<?= APP_URL ?>/audit.php"
         class="nav-link <?= ($activePage ?? '') === 'audit' ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i> <?= __t('nav.audit') ?>
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/plans.php"
         class="nav-link <?= ($activePage ?? '') === 'plans' ? 'active' : '' ?>">
        <i class="bi bi-stars"></i> <?= __t('nav.plans') ?>
      </a>
    </li>
  </ul>

  <!-- Links legais -->
  <div class="px-3 pb-2 pt-2 small" style="font-size:0.7rem;">
    <a href="<?= APP_URL ?>/privacy.php" class="text-secondary text-decoration-none me-2"><?= __t('legal.privacy_link') ?></a>
    <span class="text-secondary">·</span>
    <a href="<?= APP_URL ?>/terms.php" class="text-secondary text-decoration-none ms-2"><?= __t('legal.terms_link') ?></a>
  </div>

  <!-- Usuário + idioma -->
  <div class="sidebar-footer border-top border-secondary mt-auto p-3">
    <a href="<?= APP_URL ?>/profile.php"
       class="d-flex align-items-center gap-2 mb-2 text-decoration-none <?= ($activePage ?? '') === 'profile' ? 'opacity-100' : 'opacity-75' ?>">
      <?php
        $sfPhoto = auth()['profile_photo'] ?? null;
        $sfName  = auth()['name'] ?? ($authUser['name'] ?? '');
        $sfInit  = strtoupper(mb_substr($sfName, 0, 1));
      ?>
      <?php if ($sfPhoto): ?>
        <img src="<?= APP_URL ?>/uploads/<?= e($sfPhoto) ?>"
             class="rounded-circle flex-shrink-0"
             style="width:32px;height:32px;object-fit:cover;" alt="">
      <?php else: ?>
        <i class="bi bi-person-circle text-secondary fs-5 flex-shrink-0"></i>
      <?php endif; ?>
      <div class="small overflow-hidden">
        <div class="text-white fw-semibold text-truncate"><?= e($authUser['name']) ?></div>
        <div class="text-secondary text-truncate" style="font-size:0.75rem;"><?= e($authUser['email']) ?></div>
      </div>
    </a>
    <?php $targetLang = ($lang === 'pt') ? 'en' : 'pt'; ?>
    <div class="d-flex gap-2">
      <a href="<?= APP_URL ?>/logout.php"
         class="btn btn-sm btn-outline-secondary flex-fill text-white border-secondary">
        <i class="bi bi-box-arrow-right me-1"></i><?= __t('nav.logout') ?>
      </a>
      <a href="<?= APP_URL ?>/lang.php?lang=<?= $targetLang ?>"
         class="btn btn-sm btn-outline-secondary text-white border-secondary"
         title="<?= __t('nav.toggle_lang') ?>">
        <i class="bi bi-translate"></i>
        <span class="small ms-1"><?= strtoupper($targetLang) ?></span>
      </a>
    </div>
  </div>
</nav>

<!-- Main content wrapper -->
<main class="main-content">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-4" role="alert">
      <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php require ROOT_PATH . '/views/partials/undo_toast.php'; ?>

<?php else: ?>
<!-- ============================================================
     Layout de autenticação (sem sidebar)
     ============================================================ -->
  <!-- Botão de idioma fixo no canto superior direito -->
  <?php $targetLang = ($lang === 'pt') ? 'en' : 'pt'; ?>
  <div class="position-fixed top-0 end-0 m-3" style="z-index:9999;">
    <a href="<?= APP_URL ?>/lang.php?lang=<?= $targetLang ?>"
       class="btn btn-sm btn-outline-light"
       title="<?= __t('nav.toggle_lang') ?>">
      <i class="bi bi-translate me-1"></i><?= strtoupper($targetLang) ?>
    </a>
  </div>

  <?php if ($flash): ?>
    <div class="position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index:9999;min-width:320px;max-width:480px;">
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow" role="alert">
        <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Legal links (guest layout) -->
  <div class="position-fixed bottom-0 start-50 translate-middle-x mb-3 text-center small" style="z-index:1000;">
    <a href="<?= APP_URL ?>/privacy.php" class="text-white-50 text-decoration-none me-2"><?= __t('legal.privacy_link') ?></a>
    <span class="text-white-50">·</span>
    <a href="<?= APP_URL ?>/terms.php" class="text-white-50 text-decoration-none ms-2"><?= __t('legal.terms_link') ?></a>
  </div>
<?php endif; ?>
