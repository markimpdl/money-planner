<?php
// =============================================================
// OrtoFin — Despesa: editar (ou nova, quando a validação falha)
// Variáveis: $expense (array|null), $people, $categories, $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';
if (!$expense) ga_emit_event('add_expense_started');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/expenses.php"><?= e(__t('expense.title')) ?></a></p>
    <h1><?= e(!empty($expense['id']) ? __t('expense.edit') : __t('expense.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <?php require ROOT_PATH . '/views/expenses/_fields.php'; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
