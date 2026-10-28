<?php
// =============================================================
// OrtoFin — Reserva: nova / editar
// Variáveis: $reserve (array|null), $types, $errors, $isEdit, $indexes.
// =============================================================
$pageCss = ['reserves'];
require ROOT_PATH . '/views/layouts/header.php';
if (!$reserve) ga_emit_event('add_reserve_started');

$yieldOn   = !empty($reserve['yield_enabled']);
$yieldType = $reserve['yield_type'] ?? 'fixed';
if (!in_array($yieldType, ['fixed', 'cdi', 'selic', 'ipca_plus'], true)) {
    $yieldType = 'fixed';
}
$rateLabels = [
    'fixed'     => __t('rsv.rate_fixed'),
    'cdi'       => __t('rsv.rate_cdi'),
    'selic'     => __t('rsv.rate_selic'),
    'ipca_plus' => __t('rsv.rate_ipca'),
];
$rateHints = [
    'fixed'     => __t('yield.example.fixed_monthly') . ' · ' . __t('yield.example.fixed_annual'),
    'cdi'       => __t('yield.example.cdi') . ' · ' . __t('yield.index_current', ['name' => 'CDI', 'value' => num_fmt((float)($indexes['CDI'] ?? 10.40), 2)]),
    'selic'     => __t('yield.example.selic') . ' · ' . __t('yield.index_current', ['name' => 'SELIC', 'value' => num_fmt((float)($indexes['SELIC'] ?? 10.50), 2)]),
    'ipca_plus' => __t('yield.example.ipca') . ' · ' . __t('yield.index_current', ['name' => 'IPCA', 'value' => num_fmt((float)($indexes['IPCA'] ?? 4.83), 2)]),
];
$action = APP_URL . '/reserves.php?action=form' . ($isEdit ? '&id=' . (int)$reserve['id'] : '');
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/reserves.php<?= $isEdit ? '?action=movements&id=' . (int)$reserve['id'] : '' ?>"><?= e(__t('reserve.title')) ?></a></p>
    <h1><?= e($isEdit ? __t('rsv.edit') : __t('rsv.new')) ?></h1>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<section class="card pad">
  <form method="post" action="<?= $action ?>" id="reserveForm">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="fld span2">
        <label for="name"><?= e(__t('lbl.name')) ?></label>
        <input type="text" id="name" name="name" maxlength="100" required
               value="<?= e($reserve['name'] ?? '') ?>" placeholder="<?= e(__t('rsv.name_ph')) ?>">
      </div>
      <div class="fld">
        <label for="reserve_type"><?= e(__t('lbl.type')) ?></label>
        <select id="reserve_type" name="reserve_type" required>
          <?php foreach ($types as $key => $i18nKey): ?>
            <option value="<?= e($key) ?>" <?= ($reserve['reserve_type'] ?? 'other') === $key ? 'selected' : '' ?>><?= e(__t($i18nKey)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fld">
        <label for="currency"><?= e(__t('lbl.currency')) ?></label>
        <select id="currency" name="currency" required>
          <?php foreach (['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'] as $cur): ?>
            <option value="<?= $cur ?>" <?= ($reserve['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (!$isEdit): ?>
        <div class="fld">
          <label for="balance"><?= e(__t('reserve.balance_label')) ?></label>
          <input type="number" id="balance" name="balance" min="0" step="0.01" inputmode="decimal" required
                 value="<?= e((string)($reserve['balance'] ?? '0.00')) ?>">
          <p class="hint"><?= e(__t('reserve.balance_hint')) ?></p>
        </div>
        <fieldset class="fld span3 rsv-src" style="margin:0">
          <legend class="lbl"><?= e(__t('reserve.from_balance_title')) ?></legend>
          <label class="chk"><input type="radio" name="from_balance" value="0" <?= empty($reserve['from_balance']) ? 'checked' : '' ?>>
            <?= e(__t('reserve.from_balance_no')) ?> <span class="muted"><?= e(__t('reserve.from_balance_no_hint')) ?></span></label>
          <label class="chk"><input type="radio" name="from_balance" value="1" <?= !empty($reserve['from_balance']) ? 'checked' : '' ?>>
            <?= e(__t('reserve.from_balance_yes')) ?> <span class="muted"><?= e(__t('reserve.from_balance_yes_hint')) ?></span></label>
          <p class="hint"><?= e(__t('reserve.from_balance_hint')) ?></p>
        </fieldset>
      <?php else: ?>
        <p class="notice full"><?= e(__t('rsv.form_balance_note')) ?>
          <a href="<?= APP_URL ?>/reserves.php?action=movements&id=<?= (int)$reserve['id'] ?>"><?= e(__t('reserve.movements_btn')) ?></a></p>
      <?php endif; ?>
    </div>

    <div class="rsv-form-sec">
      <h2><?= e(__t('rsv.yield_section')) ?></h2>
      <label class="chk">
        <span class="sw"><input type="checkbox" id="yield_enabled" name="yield_enabled" value="1" <?= $yieldOn ? 'checked' : '' ?>><span></span></span>
        <?= e(__t('yield.enabled_label')) ?>
      </label>
      <p class="hint"><?= e(__t('yield.enabled_hint')) ?></p>

      <div class="form-grid mt16<?= $yieldOn ? '' : ' hidden' ?>" id="yieldFields">
        <div class="fld">
          <label for="yield_type"><?= e(__t('yield.type_label')) ?></label>
          <select id="yield_type" name="yield_type">
            <?php foreach (['fixed', 'cdi', 'selic', 'ipca_plus'] as $yt): ?>
              <option value="<?= $yt ?>" <?= $yieldType === $yt ? 'selected' : '' ?>
                      data-label="<?= e($rateLabels[$yt]) ?>" data-hint="<?= e($rateHints[$yt]) ?>"><?= e(__t('yield.type.' . $yt)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="yield_rate_value" id="yieldRateLabel"><?= e($rateLabels[$yieldType]) ?></label>
          <input type="number" id="yield_rate_value" name="yield_rate_value" min="0.0001" step="0.0001" inputmode="decimal"
                 value="<?= e((string)($reserve['yield_rate_value'] ?? '')) ?>">
          <p class="hint" id="yieldRateHint"><?= e($rateHints[$yieldType]) ?></p>
        </div>
        <div class="fld<?= $yieldType === 'fixed' ? '' : ' hidden' ?>" id="yieldFreq">
          <label for="yield_frequency"><?= e(__t('yield.frequency_label')) ?></label>
          <select id="yield_frequency" name="yield_frequency">
            <option value="monthly" <?= ($reserve['yield_frequency'] ?? 'monthly') === 'monthly' ? 'selected' : '' ?>><?= e(__t('yield.frequency.monthly')) ?></option>
            <option value="annual" <?= ($reserve['yield_frequency'] ?? '') === 'annual' ? 'selected' : '' ?>><?= e(__t('yield.frequency.annual')) ?></option>
          </select>
        </div>
        <div class="fld">
          <label for="yield_start_date"><?= e(__t('yield.start_date_label')) ?></label>
          <input type="date" id="yield_start_date" name="yield_start_date" value="<?= e($reserve['yield_start_date'] ?? '') ?>">
          <p class="hint"><?= e(__t('yield.start_date_hint')) ?></p>
        </div>
        <p class="hint full"><?= e(__t('yield.mode_compound_note')) ?></p>
      </div>
    </div>

    <div class="form-acts mt24">
      <button type="submit" class="bp"><?= e($isEdit ? __t('btn.save') : __t('btn.create')) ?></button>
      <a class="bs" href="<?= APP_URL ?>/reserves.php<?= $isEdit ? '?action=movements&id=' . (int)$reserve['id'] : '' ?>"><?= e(__t('btn.cancel')) ?></a>
    </div>
  </form>
</section>
<script>
(function () {
  var on = document.getElementById('yield_enabled');
  var box = document.getElementById('yieldFields');
  var type = document.getElementById('yield_type');
  var rate = document.getElementById('yield_rate_value');
  var freqBox = document.getElementById('yieldFreq');
  var freq = document.getElementById('yield_frequency');
  function syncOn() { box.classList.toggle('hidden', !on.checked); rate.required = on.checked; }
  function syncType() {
    var opt = type.options[type.selectedIndex];
    document.getElementById('yieldRateLabel').textContent = opt.getAttribute('data-label');
    document.getElementById('yieldRateHint').textContent = opt.getAttribute('data-hint');
    var fixed = type.value === 'fixed';
    freqBox.classList.toggle('hidden', !fixed);
    // Para CDI/SELIC/IPCA a frequência não se aplica; a taxa é anual.
    if (!fixed) freq.value = 'annual';
  }
  on.addEventListener('change', syncOn);
  type.addEventListener('change', syncType);
  syncOn();
  syncType();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
