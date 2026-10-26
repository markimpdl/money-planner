<?php
// =============================================================
// OrtoFin — Campos do formulário de receita
// Usado inline na lista (nova) e na página de edição.
// Espera: $income (array|null), $people (array).
// =============================================================
$isRecurring = ($income['entry_type'] ?? 'unique') === 'recurring';
?>
<form method="post"
      action="<?= APP_URL ?>/incomes.php?action=form<?= !empty($income['id']) ? '&id=' . (int)$income['id'] : '' ?>"
      class="form-grid" data-entry-form>
  <?= csrf_field() ?>
  <div class="fld span2">
    <label for="description"><?= e(__t('lbl.description')) ?></label>
    <input type="text" id="description" name="description" maxlength="255" required
           value="<?= e($income['description'] ?? '') ?>" placeholder="<?= e(__t('income.desc_placeholder')) ?>">
  </div>
  <div class="fld">
    <label for="amount"><?= e(__t('lbl.amount')) ?></label>
    <input type="number" id="amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required
           value="<?= e((string)($income['amount'] ?? '')) ?>" placeholder="0,00">
  </div>
  <div class="fld">
    <label for="currency"><?= e(__t('lbl.currency')) ?></label>
    <select id="currency" name="currency" required>
      <?php foreach (['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'] as $cur): ?>
        <option value="<?= $cur ?>" <?= ($income['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="entry_type"><?= e(__t('income.entry_type')) ?></label>
    <select id="entry_type" name="entry_type" data-recurring-switch>
      <option value="unique" <?= !$isRecurring ? 'selected' : '' ?>><?= e(__t('income.type_unique')) ?></option>
      <option value="recurring" <?= $isRecurring ? 'selected' : '' ?>><?= e(__t('income.type_recurring')) ?></option>
    </select>
  </div>
  <div class="fld">
    <label for="person_id"><?= e(__t('income.person_label')) ?></label>
    <select id="person_id" name="person_id">
      <option value=""><?= e(__t('lbl.none_f')) ?></option>
      <?php foreach ($people as $p): ?>
        <option value="<?= (int)$p['id'] ?>" <?= (int)($income['person_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="start_date"><?= e(__t('lbl.start_date')) ?></label>
    <input type="date" id="start_date" name="start_date" required value="<?= e($income['start_date'] ?? date('Y-m-d')) ?>">
  </div>
  <div class="fld<?= $isRecurring ? '' : ' hidden' ?>" data-recurring-only>
    <label for="end_date"><?= e(__t('lbl.end_date')) ?></label>
    <input type="date" id="end_date" name="end_date" value="<?= e($income['end_date'] ?? '') ?>">
    <p class="hint"><?= e(__t('income.end_hint')) ?></p>
  </div>
  <div class="form-acts full">
    <button type="submit" class="bp"><?= e(!empty($income['id']) ? __t('btn.save') : __t('btn.create')) ?></button>
    <a class="bs" href="<?= APP_URL ?>/incomes.php"><?= e(__t('btn.cancel')) ?></a>
  </div>
</form>
<script>
(function () {
  var form = document.currentScript.previousElementSibling;
  var sw = form.querySelector('[data-recurring-switch]');
  var box = form.querySelector('[data-recurring-only]');
  var end = box.querySelector('input');
  function sync() {
    var rec = sw.value === 'recurring';
    box.classList.toggle('hidden', !rec);
    end.required = rec;
    if (!rec) end.value = '';
  }
  sw.addEventListener('change', sync);
  sync();
})();
</script>
