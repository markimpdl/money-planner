<?php
// =============================================================
// OrtoFin — Cripto: editar (ou nova, quando a validação falha)
// Variáveis: $holding (array|null), $cryptos, $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/btc.php"><?= e(__t('crypto.page_title')) ?></a></p>
    <h1><?= e(!empty($holding['id']) ? __t('crypto.edit_title') : __t('crypto.add')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <?php require ROOT_PATH . '/views/btc/_fields.php'; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
