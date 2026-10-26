<?php
// =============================================================
// OrtoFin — Receita: editar (ou nova, quando a validação falha)
// Variáveis: $income (array|null), $people, $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';
if (!$income) ga_emit_event('add_income_started');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/incomes.php"><?= e(__t('income.title')) ?></a></p>
    <h1><?= e(!empty($income['id']) ? __t('income.edit') : __t('income.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if (empty($people)): ?>
  <p class="notice"><?= e(__t('income.no_people')) ?>
    <a href="<?= APP_URL ?>/people.php?action=form"><?= e(__t('income.no_people_link')) ?></a> <?= e(__t('income.no_people_suffix')) ?></p>
<?php endif; ?>

<section class="card pad">
  <?php require ROOT_PATH . '/views/incomes/_fields.php'; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
