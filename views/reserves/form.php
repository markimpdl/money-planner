<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php if (!$reserve) ga_emit_event('add_reserve_started'); ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/reserves.php" class="text-decoration-none"><?= __t('reserve.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $reserve ? __t('reserve.edit') : __t('reserve.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $reserve ? __t('reserve.edit') : __t('reserve.new') ?></h4>
</div>

<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-body p-4">

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST"
              action="<?= APP_URL ?>/reserves.php?action=form<?= $reserve ? '&id=' . $reserve['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Nome -->
          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">
              <?= __t('lbl.name') ?> <span class="text-danger">*</span>
            </label>
            <input type="text" id="name" name="name" class="form-control"
                   value="<?= e($reserve['name'] ?? '') ?>"
                   placeholder="Ex: Fundo de emergência, Poupança viagem..."
                   maxlength="100" required autofocus>
          </div>

          <!-- Tipo -->
          <div class="mb-3">
            <label for="reserve_type" class="form-label fw-semibold">
              <?= __t('lbl.type') ?> <span class="text-danger">*</span>
            </label>
            <select id="reserve_type" name="reserve_type" class="form-select" required>
              <?php foreach ($types as $key => $i18nKey): ?>
                <option value="<?= $key ?>"
                  <?= ($reserve['reserve_type'] ?? 'other') === $key ? 'selected' : '' ?>>
                  <?= __t($i18nKey) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Saldo inicial e Moeda (apenas na criação) -->
          <?php if (!$reserve): ?>
          <div class="row g-3 mb-3">
            <div class="col-sm-7">
              <label for="balance" class="form-label fw-semibold">
                <?= __t('reserve.balance_label') ?> <span class="text-danger">*</span>
              </label>
              <input type="number" id="balance" name="balance" class="form-control"
                     value="<?= e($reserve['balance'] ?? '0.00') ?>"
                     placeholder="0.00" min="0" step="0.01" required>
              <div class="form-text"><?= __t('reserve.balance_hint') ?></div>
            </div>
            <div class="col-sm-5">
              <label for="currency" class="form-label fw-semibold">
                <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
              </label>
              <select id="currency" name="currency" class="form-select" required>
                <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                  <option value="<?= $cur ?>"
                    <?= ($reserve['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                    <?= $cur ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Origem do saldo inicial -->
          <div class="mb-4">
            <label class="form-label fw-semibold"><?= __t('reserve.from_balance_title') ?></label>
            <div class="d-flex gap-4">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="from_balance"
                       id="from_balance_no" value="0"
                       <?= !($reserve['from_balance'] ?? false) ? 'checked' : '' ?>>
                <label class="form-check-label" for="from_balance_no">
                  <?= __t('reserve.from_balance_no') ?> <span class="text-muted small"><?= __t('reserve.from_balance_no_hint') ?></span>
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="from_balance"
                       id="from_balance_yes" value="1"
                       <?= ($reserve['from_balance'] ?? false) ? 'checked' : '' ?>>
                <label class="form-check-label" for="from_balance_yes">
                  <?= __t('reserve.from_balance_yes') ?> <span class="text-muted small"><?= __t('reserve.from_balance_yes_hint') ?></span>
                </label>
              </div>
            </div>
            <div class="form-text"><?= __t('reserve.from_balance_hint') ?></div>
          </div>
          <?php else: ?>
          <!-- Edição: moeda editável, saldo via movimentações -->
          <div class="mb-3">
            <label for="currency" class="form-label fw-semibold">
              <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
            </label>
            <select id="currency" name="currency" class="form-select" required>
              <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                <option value="<?= $cur ?>"
                  <?= ($reserve['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                  <?= $cur ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="alert alert-info py-2 small mb-4">
            <i class="bi bi-info-circle me-1"></i>
            <?= str_replace(
                ':link',
                '<a href="' . APP_URL . '/reserves.php?action=movements&id=' . $reserve['id'] . '">' . __t('reserve.edit_balance_link') . '</a>',
                __t('reserve.edit_balance_info')
            ) ?>
          </div>
          <?php endif; ?>

          <!-- ===================================================
               YIELD PROJECTION
               =================================================== -->
          <hr class="my-4">
          <div class="mb-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch"
                     id="yield_enabled" name="yield_enabled" value="1"
                     <?= !empty($reserve['yield_enabled']) ? 'checked' : '' ?>>
              <label class="form-check-label fw-semibold" for="yield_enabled">
                <?= __t('yield.enabled_label') ?>
              </label>
            </div>
            <div class="form-text"><?= __t('yield.enabled_hint') ?></div>
          </div>

          <!-- Yield fields (shown only when enabled) -->
          <div id="yieldFields" class="<?= empty($reserve['yield_enabled']) ? 'd-none' : '' ?>">

            <!-- Yield Type -->
            <div class="mb-3">
              <label for="yield_type" class="form-label fw-semibold">
                <?= __t('yield.type_label') ?> <span class="text-danger">*</span>
              </label>
              <select id="yield_type" name="yield_type" class="form-select">
                <option value="fixed"     <?= ($reserve['yield_type'] ?? '') === 'fixed'     ? 'selected' : '' ?>><?= __t('yield.type.fixed') ?></option>
                <option value="cdi"       <?= ($reserve['yield_type'] ?? '') === 'cdi'       ? 'selected' : '' ?>><?= __t('yield.type.cdi') ?></option>
                <option value="selic"     <?= ($reserve['yield_type'] ?? '') === 'selic'     ? 'selected' : '' ?>><?= __t('yield.type.selic') ?></option>
                <option value="ipca_plus" <?= ($reserve['yield_type'] ?? '') === 'ipca_plus' ? 'selected' : '' ?>><?= __t('yield.type.ipca_plus') ?></option>
              </select>
            </div>

            <!-- Fixed Rate fields -->
            <div id="yieldFixed">
              <div class="row g-3 mb-3">
                <div class="col-sm-7">
                  <label for="yield_rate_value" class="form-label fw-semibold">
                    <?= __t('yield.rate_value_label') ?> (%) <span class="text-danger">*</span>
                  </label>
                  <input type="number" id="yield_rate_value" name="yield_rate_value"
                         class="form-control"
                         value="<?= e($reserve['yield_rate_value'] ?? '') ?>"
                         placeholder="0.00" min="0.0001" step="0.0001">
                </div>
                <div class="col-sm-5">
                  <label for="yield_frequency" class="form-label fw-semibold">
                    <?= __t('yield.frequency_label') ?>
                  </label>
                  <select id="yield_frequency" name="yield_frequency" class="form-select">
                    <option value="monthly" <?= ($reserve['yield_frequency'] ?? 'monthly') === 'monthly' ? 'selected' : '' ?>><?= __t('yield.frequency.monthly') ?></option>
                    <option value="annual"  <?= ($reserve['yield_frequency'] ?? '') === 'annual'  ? 'selected' : '' ?>><?= __t('yield.frequency.annual') ?></option>
                  </select>
                </div>
              </div>
            </div>

            <!-- CDI fields -->
            <div id="yieldCdi" class="d-none">
              <div class="mb-3">
                <label for="yield_rate_value_cdi" class="form-label fw-semibold">
                  <?= __t('yield.cdi_pct_label') ?> (%) <span class="text-danger">*</span>
                </label>
                <input type="number" id="yield_rate_value_cdi" class="form-control"
                       placeholder="110" min="0.01" step="0.01">
                <div class="form-text">
                  <?= __t('yield.example.cdi') ?>
                  &nbsp;·&nbsp;
                  <?= __t('yield.index_current', ['name' => 'CDI', 'value' => number_format((float)($indexes['CDI'] ?? 10.40), 2)]) ?>
                  <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 small">
                    <i class="bi bi-flag-fill me-1"></i><?= __t('yield.brazil_only_badge') ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- SELIC fields -->
            <div id="yieldSelic" class="d-none">
              <div class="mb-3">
                <label for="yield_rate_value_selic" class="form-label fw-semibold">
                  <?= __t('yield.selic_pct_label') ?> (%) <span class="text-danger">*</span>
                </label>
                <input type="number" id="yield_rate_value_selic" class="form-control"
                       placeholder="100" min="0.01" step="0.01">
                <div class="form-text">
                  <?= __t('yield.example.selic') ?>
                  &nbsp;·&nbsp;
                  <?= __t('yield.index_current', ['name' => 'SELIC', 'value' => number_format((float)($indexes['SELIC'] ?? 10.50), 2)]) ?>
                  <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 small">
                    <i class="bi bi-flag-fill me-1"></i><?= __t('yield.brazil_only_badge') ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- IPCA + Rate fields -->
            <div id="yieldIpca" class="d-none">
              <div class="mb-3">
                <label for="yield_rate_value_ipca" class="form-label fw-semibold">
                  <?= __t('yield.ipca_rate_label') ?> (%) <span class="text-danger">*</span>
                </label>
                <input type="number" id="yield_rate_value_ipca" class="form-control"
                       placeholder="6" min="0" step="0.01">
                <div class="form-text">
                  <?= __t('yield.example.ipca') ?>
                  &nbsp;·&nbsp;
                  <?= __t('yield.index_current', ['name' => 'IPCA', 'value' => number_format((float)($indexes['IPCA'] ?? 4.83), 2)]) ?>
                  <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 small">
                    <i class="bi bi-flag-fill me-1"></i><?= __t('yield.brazil_only_badge') ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- Start Date -->
            <div class="mb-3">
              <label for="yield_start_date" class="form-label fw-semibold">
                <?= __t('yield.start_date_label') ?>
                <span class="text-muted fw-normal small"><?= __t('lbl.optional') ?></span>
              </label>
              <input type="date" id="yield_start_date" name="yield_start_date"
                     class="form-control"
                     value="<?= e($reserve['yield_start_date'] ?? '') ?>">
              <div class="form-text"><?= __t('yield.start_date_hint') ?></div>
            </div>

            <!-- Calculation mode (read-only for now) -->
            <input type="hidden" name="yield_mode" value="compound">
            <div class="alert alert-secondary py-2 small">
              <i class="bi bi-calculator me-1"></i>
              <?= __t('yield.mode_compound_note') ?>
            </div>

          </div><!-- /yieldFields -->

          <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= $reserve ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/reserves.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    // Show/hide yield fields based on checkbox
    const toggle = document.getElementById('yield_enabled');
    const fields = document.getElementById('yieldFields');
    toggle.addEventListener('change', () => {
        fields.classList.toggle('d-none', !toggle.checked);
    });

    // Show/hide sub-fields based on yield type
    // Hidden rate inputs mirror their visible counterparts into the real `yield_rate_value`
    const typeSelect     = document.getElementById('yield_type');
    const realRateInput  = document.getElementById('yield_rate_value');
    const cdiInput       = document.getElementById('yield_rate_value_cdi');
    const selicInput     = document.getElementById('yield_rate_value_selic');
    const ipcaInput      = document.getElementById('yield_rate_value_ipca');

    // Initialise visible inputs from saved value
    const savedRate = realRateInput.value;
    const savedType = typeSelect.value;
    if (savedType === 'cdi'       && cdiInput)   cdiInput.value   = savedRate;
    if (savedType === 'selic'     && selicInput) selicInput.value = savedRate;
    if (savedType === 'ipca_plus' && ipcaInput)  ipcaInput.value  = savedRate;

    function syncRateValue() {
        const type = typeSelect.value;
        if (type === 'cdi'       && cdiInput)   realRateInput.value = cdiInput.value;
        if (type === 'selic'     && selicInput) realRateInput.value = selicInput.value;
        if (type === 'ipca_plus' && ipcaInput)  realRateInput.value = ipcaInput.value;
    }

    [cdiInput, selicInput, ipcaInput].forEach(inp => {
        if (inp) inp.addEventListener('input', syncRateValue);
    });

    function showYieldSubFields() {
        syncRateValue();
        const type = typeSelect.value;
        document.getElementById('yieldFixed').classList.toggle('d-none', type !== 'fixed');
        document.getElementById('yieldCdi').classList.toggle('d-none',   type !== 'cdi');
        document.getElementById('yieldSelic').classList.toggle('d-none', type !== 'selic');
        document.getElementById('yieldIpca').classList.toggle('d-none',  type !== 'ipca_plus');

        // For non-fixed types, yield_frequency is irrelevant — set a safe default
        if (type !== 'fixed') {
            document.getElementById('yield_frequency').value = 'annual';
        }
    }

    typeSelect.addEventListener('change', showYieldSubFields);
    showYieldSubFields(); // run on load
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
