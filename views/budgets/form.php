<?php
// =============================================================
// OrtoFin — Orçamento: editar (ou novo, quando a validação falha)
// Variáveis: $budget (array|null), $categories, $unusedCategories, $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/budgets.php"><?= e(__t('budget.title')) ?></a></p>
    <h1><?= e(!empty($budget['id']) ? __t('budget.edit') : __t('budget.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <?php require ROOT_PATH . '/views/budgets/_fields.php'; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
