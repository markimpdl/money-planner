<?php
// =============================================================
// OrtoFin — Dívida: nova / editar
// Variáveis: $debt (array|null), $errors, $isEdit.
// =============================================================
$pageCss = ['debts'];
require ROOT_PATH . '/views/layouts/header.php';

$dir    = $debt['direction'] ?? 'payable';
$action = APP_URL . '/debts?action=form' . ($isEdit ? '&id=' . (int)$debt['id'] : '');
$back   = APP_URL . '/debts' . ($isEdit ? '?action=show&id=' . (int)$debt['id'] : '');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= $back ?>"><?= e(__t('debt.title')) ?></a></p>
    <h1><?= e($isEdit ? __t('debt.edit') : __t('debt.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <form method="post" action="<?= $action ?>" id="debtForm">
    <?= csrf_field() ?>
    <fieldset class="debt-dir">
      <legend class="lbl"><?= e(__t('debt.dir_legend')) ?></legend>
      <label class="chk"><input type="radio" name="direction" value="payable" <?= $dir === 'payable' ? 'checked' : '' ?>> <?= e(__t('debt.dir.payable_long')) ?></label>
      <label class="chk"><input type="radio" name="direction" value="receivable" <?= $dir === 'receivable' ? 'checked' : '' ?>> <?= e(__t('debt.dir.receivable_long')) ?></label>
    </fieldset>

    <div class="form-grid" style="align-items:start">
      <div class="fld span2">
        <label for="counterparty" data-label-payable="<?= e(__t('debt.lbl_creditor')) ?>" data-label-receivable="<?= e(__t('debt.lbl_debtor')) ?>"><?= e(__t($dir === 'payable' ? 'debt.lbl_creditor' : 'debt.lbl_debtor')) ?></label>
        <input type="text" id="counterparty" name="counterparty" maxlength="120" required
               value="<?= e($debt['counterparty'] ?? '') ?>" placeholder="<?= e(__t('debt.counterparty_ph')) ?>">
      </div>
      <div class="fld span2">
        <label for="description"><?= e(__t('lbl.description')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
        <input type="text" id="description" name="description" maxlength="255"
               value="<?= e($debt['description'] ?? '') ?>" placeholder="<?= e(__t('debt.description_ph')) ?>">
      </div>

      <div class="fld">
        <label for="currency"><?= e(__t('lbl.currency')) ?></label>
        <select id="currency" name="currency" required>
          <?php foreach (Debt::CURRENCIES as $cur): ?>
            <option value="<?= $cur ?>" <?= ($debt['currency'] ?? 'BRL') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fld">
        <label for="principal"><?= e(__t('debt.lbl_principal')) ?></label>
        <input type="number" id="principal" name="principal" min="0.01" step="0.01" inputmode="decimal" required
               value="<?= e((string)($debt['principal'] ?? '')) ?>" placeholder="0,00">
      </div>
      <div class="fld">
        <label for="total_interest"><?= e(__t('debt.lbl_interest')) ?></label>
        <input type="number" id="total_interest" name="total_interest" min="0" step="0.01" inputmode="decimal"
               value="<?= e((string)($debt['total_interest'] ?? '0')) ?>" placeholder="0,00">
        <p class="hint"><?= e(__t('debt.interest_hint')) ?></p>
      </div>
      <div class="fld">
        <label for="installments"><?= e(__t('debt.lbl_months')) ?></label>
        <input type="number" id="installments" name="installments" min="1" max="600" step="1" inputmode="numeric" required
               value="<?= e((string)($debt['installments'] ?? '1')) ?>">
      </div>
      <div class="fld">
        <label for="first_due_date"><?= e(__t('debt.lbl_first_due')) ?></label>
        <input type="date" id="first_due_date" name="first_due_date" required
               value="<?= e($debt['first_due_date'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="fld span3">
        <p class="debt-preview" id="debtPreview" aria-live="polite"
           data-tpl="<?= e(__t('debt.preview')) ?>" data-lang="<?= e($_SESSION['lang'] ?? DEFAULT_LANGUAGE) ?>"></p>
      </div>
      <div class="fld full">
        <label for="notes"><?= e(__t('lbl.notes')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
        <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="<?= e(__t('debt.notes_ph')) ?>"><?= e($debt['notes'] ?? '') ?></textarea>
      </div>
      <div class="form-acts full">
        <button type="submit" class="bp"><?= e($isEdit ? __t('btn.save') : __t('btn.create')) ?></button>
        <a class="bs" href="<?= $back ?>"><?= e(__t('btn.cancel')) ?></a>
      </div>
    </div>
  </form>
</section>

<script>
(function () {
  var f = document.getElementById('debtForm');
  if (!f) return;
  var out = document.getElementById('debtPreview');
  var lbl = f.querySelector('label[for=counterparty]');
  function num(id) { var v = parseFloat((f.elements[id].value || '').replace(',', '.')); return isNaN(v) ? 0 : v; }
  function update() {
    var dir = f.querySelector('input[name=direction]:checked');
    if (dir) lbl.textContent = lbl.getAttribute('data-label-' + dir.value);
    var total = num('principal') + num('total_interest');
    var n = Math.max(1, Math.floor(num('installments')));
    if (total <= 0) { out.textContent = ''; return; }
    var fmt = new Intl.NumberFormat(out.getAttribute('data-lang') === 'en' ? 'en-US' : 'pt-BR', { style: 'currency', currency: f.elements.currency.value });
    out.textContent = out.getAttribute('data-tpl')
      .replace(':total', fmt.format(total))
      .replace(':n', n)
      .replace(':each', fmt.format(Math.floor(total / n * 100) / 100));
  }
  f.addEventListener('input', update);
  f.addEventListener('change', update);
  update();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
