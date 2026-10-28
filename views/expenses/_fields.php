<?php
// =============================================================
// OrtoFin — Campos do formulário de despesa
// Usado inline na lista (nova) e na página de edição.
// Espera: $expense (array|null), $people (array), $categories (array).
// =============================================================
$isRecurring = ($expense['entry_type'] ?? 'unique') === 'recurring';
$natureVal   = $expense['expense_nature'] ?? 'variable';
?>
<form method="post"
      action="<?= APP_URL ?>/expenses.php?action=form<?= !empty($expense['id']) ? '&id=' . (int)$expense['id'] : '' ?>"
      class="form-grid" data-entry-form>
  <?= csrf_field() ?>
  <div class="fld span2">
    <label for="description"><?= e(__t('lbl.description')) ?></label>
    <input type="text" id="description" name="description" maxlength="255" required
           value="<?= e($expense['description'] ?? '') ?>" placeholder="<?= e(__t('expense.desc_placeholder')) ?>">
  </div>
  <div class="fld">
    <label for="amount"><?= e(__t('lbl.amount')) ?></label>
    <input type="number" id="amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required
           value="<?= e((string)($expense['amount'] ?? '')) ?>" placeholder="0,00">
  </div>
  <div class="fld">
    <label for="currency"><?= e(__t('lbl.currency')) ?></label>
    <select id="currency" name="currency" required>
      <?php foreach (['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'] as $cur): ?>
        <option value="<?= $cur ?>" <?= ($expense['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="category"><?= e(__t('expense.category_label')) ?></label>
    <select id="category" name="category" required>
      <?php foreach ($categories as $key => $i18nKey): ?>
        <option value="<?= e($key) ?>" <?= ($expense['category'] ?? 'other') === $key ? 'selected' : '' ?>><?= e(__t($i18nKey)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="expense_nature"><?= e(__t('expense.nature_label')) ?></label>
    <select id="expense_nature" name="expense_nature" required>
      <option value="variable" <?= $natureVal !== 'fixed' ? 'selected' : '' ?>><?= e(__t('expense.nature_variable')) ?></option>
      <option value="fixed" <?= $natureVal === 'fixed' ? 'selected' : '' ?>><?= e(__t('expense.nature_fixed')) ?></option>
    </select>
  </div>
  <div class="fld">
    <label for="person_id"><?= e(__t('income.person_label')) ?></label>
    <select id="person_id" name="person_id">
      <option value=""><?= e(__t('lbl.none_f')) ?></option>
      <?php foreach ($people as $p): ?>
        <option value="<?= (int)$p['id'] ?>" <?= (int)($expense['person_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="start_date"><?= e(__t('lbl.start_date')) ?></label>
    <input type="date" id="start_date" name="start_date" required value="<?= e($expense['start_date'] ?? date('Y-m-d')) ?>">
  </div>
  <div class="fld">
    <label for="entry_type"><?= e(__t('expense.entry_type')) ?></label>
    <select id="entry_type" name="entry_type" data-recurring-switch>
      <option value="unique" <?= !$isRecurring ? 'selected' : '' ?>><?= e(__t('expense.type_unique')) ?></option>
      <option value="recurring" <?= $isRecurring ? 'selected' : '' ?>><?= e(__t('expense.type_recurring')) ?></option>
    </select>
  </div>
  <div class="fld<?= $isRecurring ? '' : ' hidden' ?>" data-recurring-only>
    <label for="recurrence_interval"><?= e(__t('expense.recurrence_label')) ?></label>
    <div class="row" style="flex-wrap:nowrap">
      <input type="number" id="recurrence_interval" name="recurrence_interval" min="1" max="52" style="width:72px"
             value="<?= (int)($expense['recurrence_interval'] ?? 1) ?: 1 ?>">
      <label class="sr-only" for="recurrence_unit"><?= e(__t('expn.recurrence_unit')) ?></label>
      <select id="recurrence_unit" name="recurrence_unit">
        <option value="month" <?= ($expense['recurrence_unit'] ?? 'month') === 'month' ? 'selected' : '' ?>><?= e(__t('expense.recurrence_months')) ?></option>
        <option value="week" <?= ($expense['recurrence_unit'] ?? '') === 'week' ? 'selected' : '' ?>><?= e(__t('expense.recurrence_weeks')) ?></option>
      </select>
    </div>
  </div>
  <div class="fld<?= $isRecurring ? '' : ' hidden' ?>" data-recurring-only>
    <label for="end_date"><?= e(__t('lbl.end_date')) ?></label>
    <input type="date" id="end_date" name="end_date" value="<?= e($expense['end_date'] ?? '') ?>">
    <p class="hint"><?= e(__t('expense.end_hint')) ?></p>
  </div>
  <div class="form-acts full">
    <button type="submit" class="bp"><?= e(!empty($expense['id']) ? __t('btn.save') : __t('btn.create')) ?></button>
    <a class="bs" href="<?= APP_URL ?>/expenses.php"><?= e(__t('btn.cancel')) ?></a>
  </div>
</form>
<script>
(function () {
  var form = document.currentScript.previousElementSibling;
  var sw = form.querySelector('[data-recurring-switch]');
  var boxes = form.querySelectorAll('[data-recurring-only]');
  var end = form.querySelector('#end_date');
  var interval = form.querySelector('#recurrence_interval');
  function sync() {
    var rec = sw.value === 'recurring';
    boxes.forEach(function (b) { b.classList.toggle('hidden', !rec); });
    end.required = rec;
    interval.required = rec;
    if (!rec) end.value = '';
  }
  sw.addEventListener('change', sync);
  sync();
})();
</script>
