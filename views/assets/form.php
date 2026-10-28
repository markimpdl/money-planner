<?php
// =============================================================
// OrtoFin — Bem: novo / editar
// Variáveis: $asset (array|null), $types, $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$isEdit = !empty($asset['id']);
$action = APP_URL . '/assets.php?action=form' . ($isEdit ? '&id=' . (int)$asset['id'] : '');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/assets.php"><?= e(__t('bens.title')) ?></a></p>
    <h1><?= e($isEdit ? __t('bens.edit') : __t('bens.new')) ?></h1>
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
      <input type="text" id="name" name="name" maxlength="100" required
             value="<?= e($asset['name'] ?? '') ?>" placeholder="<?= e(__t('bens.name_ph')) ?>">
    </div>
    <div class="fld">
      <label for="asset_type"><?= e(__t('lbl.type')) ?></label>
      <select id="asset_type" name="asset_type" required>
        <?php foreach ($types as $key => $i18nKey): ?>
          <option value="<?= e($key) ?>" <?= ($asset['asset_type'] ?? 'outro') === $key ? 'selected' : '' ?>><?= e(__t($i18nKey)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="fld">
      <label for="currency"><?= e(__t('lbl.currency')) ?></label>
      <select id="currency" name="currency" required>
        <?php foreach (['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'] as $cur): ?>
          <option value="<?= $cur ?>" <?= ($asset['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="fld span2">
      <label for="value"><?= e(__t('asset.value_label')) ?></label>
      <input type="number" id="value" name="value" min="0" step="0.01" inputmode="decimal" required
             value="<?= e((string)($asset['value'] ?? '')) ?>" placeholder="0,00">
      <p class="hint"><?= e(__t('bens.value_hint')) ?></p>
    </div>
    <div class="fld span2">
      <label for="description"><?= e(__t('lbl.description')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
      <textarea id="description" name="description" rows="3" placeholder="<?= e(__t('bens.desc_ph')) ?>"><?= e($asset['description'] ?? '') ?></textarea>
    </div>
    <div class="form-acts full">
      <button type="submit" class="bp"><?= e($isEdit ? __t('btn.save') : __t('btn.create')) ?></button>
      <a class="bs" href="<?= APP_URL ?>/assets.php"><?= e(__t('btn.cancel')) ?></a>
    </div>
  </form>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
