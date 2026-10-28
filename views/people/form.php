<?php
// =============================================================
// OrtoFin — Pessoa: nova / editar
// Variáveis: $person (array|null), $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$isEdit = !empty($person['id']);
$action = APP_URL . '/people.php?action=form' . ($isEdit ? '&id=' . (int)$person['id'] : '');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/people.php"><?= e(__t('ppl.title')) ?></a></p>
    <h1><?= e($isEdit ? __t('ppl.edit') : __t('ppl.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <form method="post" action="<?= $action ?>" class="form-grid" style="align-items:start">
    <?= csrf_field() ?>
    <div class="fld span2">
      <label for="name"><?= e(__t('lbl.name')) ?></label>
      <input type="text" id="name" name="name" maxlength="100" required autofocus
             value="<?= e($person['name'] ?? '') ?>" placeholder="<?= e(__t('ppl.name_ph')) ?>">
      <p class="hint"><?= e(__t('ppl.name_hint')) ?></p>
    </div>
    <div class="form-acts full">
      <button type="submit" class="bp"><?= e($isEdit ? __t('btn.save') : __t('btn.create')) ?></button>
      <a class="bs" href="<?= APP_URL ?>/people.php"><?= e(__t('btn.cancel')) ?></a>
    </div>
  </form>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
