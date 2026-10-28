<?php
// =============================================================
// OrtoFin — <head> compartilhado (área logada, pública e admin)
// Tema: classe no <html>; em 'system' o script inline decide
// antes da pintura para não piscar.
// =============================================================

$lang      = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
$themePref = theme_pref();
$isLogged  = auth() !== null;

// Google Analytics 4 — só com ID configurado + consentimento do usuário.
$gaEnabled = GA4_MEASUREMENT_ID !== ''
    && $isLogged
    && !empty(auth()['analytics_consent_at']);

// Consome o evento enfileirado pelo request anterior mesmo sem GA, para
// não deixar evento velho preso na sessão quando o consentimento cai.
$queuedEvent = $_SESSION['ga_queued_event'] ?? null;
unset($_SESSION['ga_queued_event']);
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'pt-BR' ?>" class="<?= theme_class() ?>" data-theme-pref="<?= e($themePref) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' · ' : '' ?><?= e(APP_NAME) ?></title>
  <script>
    (function () {
      var h = document.documentElement;
      if (h.dataset.themePref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        h.classList.remove('t-light'); h.classList.add('t-dark');
      }
    })();
  </script>
  <meta name="theme-color" content="#00773a" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#0d1210" media="(prefers-color-scheme: dark)">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="manifest" href="<?= APP_URL ?>/manifest.webmanifest">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('assets/pwa/favicon-32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset('assets/pwa/apple-touch-icon.png') ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="OrtoFin">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?= asset('assets/css/ortofin.css') ?>" rel="stylesheet">
<?php foreach ((array)($pageCss ?? []) as $cssFile): ?>
  <link href="<?= asset('assets/css/pages/' . $cssFile . '.css') ?>" rel="stylesheet">
<?php endforeach; ?>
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
