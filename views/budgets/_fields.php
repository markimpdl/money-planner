<?php
// =============================================================
// OrtoFin — Campos do formulário de orçamento
// Espera: $budget (array|null), $categories, $unusedCategories.
// =============================================================
$isEdit = !empty($budget['id']);
?>
<?php if (!$isEdit && empty($unusedCategories)): ?>
  <p class="notice"><?= e(__t('budget.all_used')) ?></p>
<?php else: ?>
<form method="post"
      action="<?= APP_URL ?>/budgets.php?action=form<?= $isEdit ? '&id=' . (int)$budget['id'] : '' ?>"
      class="form-grid">
  <?= csrf_field() ?>
  <div class="fld">
    <label for="category"><?= e(__t('budget.category_label')) ?></label>
    <?php if ($isEdit): ?>
      <input type="hidden" name="category" value="<?= e($budget['category']) ?>">
      <input type="text" id="category" value="<?= e(__t($categories[$budget['category']] ?? 'expense.cat.uncategorized')) ?>" disabled>
      <p class="hint"><?= e(__t('budget.category_fixed')) ?></p>
    <?php else: ?>
      <select id="category" name="category" required>
        <option value=""><?= e(__t('lbl.none')) ?></option>
        <?php foreach ($unusedCategories as $catKey): ?>
          <option value="<?= e($catKey) ?>" <?= ($budget['category'] ?? '') === $catKey ? 'selected' : '' ?>><?= e(__t($categories[$catKey])) ?></option>
        <?php endforeach; ?>
      </select>
    <?php endif; ?>
  </div>
  <div class="fld">
    <label for="amount"><?= e(__t('budget.amount_label')) ?></label>
    <input type="number" id="amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required
           value="<?= e((string)($budget['amount'] ?? '')) ?>" placeholder="0,00">
  </div>
  <div class="fld">
    <label for="currency"><?= e(__t('lbl.currency')) ?></label>
    <select id="currency" name="currency" required>
      <?php foreach (['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'] as $cur): ?>
        <option value="<?= $cur ?>" <?= ($budget['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-acts">
    <button type="submit" class="bp"><?= e($isEdit ? __t('btn.save') : __t('btn.create')) ?></button>
    <a class="bs" href="<?= APP_URL ?>/budgets.php"><?= e(__t('btn.cancel')) ?></a>
  </div>
  <p class="hint full"><?= e(__t('bdg.form_hint')) ?></p>
</form>
<?php endif; ?>
