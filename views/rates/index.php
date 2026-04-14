<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2 class="mb-0 fw-bold"><?= __t('rates.title') ?></h2>
        <p class="text-muted mb-0 small"><?= __t('rates.subtitle') ?></p>
    </div>
    <a href="<?= APP_URL ?>/rates.php?action=refresh" class="btn btn-outline-primary">
        <i class="bi bi-arrow-clockwise me-1"></i> <?= __t('rates.update') ?>
    </a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> d-flex align-items-center gap-2">
        <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
        <span><?= e($message) ?></span>
    </div>
<?php endif; ?>

<?php if (!$rate): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>
            <?= __t('rates.no_rates') ?>
            <a href="<?= APP_URL ?>/rates.php?action=refresh"><?= __t('rates.fetch_now') ?></a>
        </span>
    </div>
<?php else: ?>

<!-- Cards de cotação -->
<div class="row g-3 mb-4">

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">🇺🇸 → 🇦🇪</div>
                <div class="text-muted small mb-1">USD → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['usd_to_aed'], 4) ?>
                </div>
                <div class="text-muted small">1 USD = <?= number_format((float)$rate['usd_to_aed'], 4) ?> AED</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">🇧🇷 → 🇦🇪</div>
                <div class="text-muted small mb-1">BRL → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['brl_to_aed'], 4) ?>
                </div>
                <div class="text-muted small">1 BRL = <?= number_format((float)$rate['brl_to_aed'], 4) ?> AED</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">🇮🇳 → 🇦🇪</div>
                <div class="text-muted small mb-1">INR → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['inr_to_aed'], 4) ?>
                </div>
                <div class="text-muted small">1 INR = <?= number_format((float)$rate['inr_to_aed'], 4) ?> AED</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">🇪🇺 → 🇦🇪</div>
                <div class="text-muted small mb-1">EUR → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['eur_to_aed'], 4) ?>
                </div>
                <div class="text-muted small">1 EUR = <?= number_format((float)$rate['eur_to_aed'], 4) ?> AED</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">🇬🇧 → 🇦🇪</div>
                <div class="text-muted small mb-1">GBP → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['gbp_to_aed'], 4) ?>
                </div>
                <div class="text-muted small">1 GBP = <?= number_format((float)$rate['gbp_to_aed'], 4) ?> AED</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">₿ → 🇺🇸</div>
                <div class="text-muted small mb-1">BTC → USD</div>
                <div class="fw-bold fs-4">
                    $ <?= number_format((float)$rate['btc_to_usd'], 2, ',', '.') ?>
                </div>
                <div class="text-muted small">1 BTC = $ <?= number_format((float)$rate['btc_to_usd'], 2, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="fs-1 mb-2">₿ → 🇦🇪</div>
                <div class="text-muted small mb-1">BTC → AED</div>
                <div class="fw-bold fs-4">
                    <?= number_format((float)$rate['btc_to_aed'], 2, ',', '.') ?>
                </div>
                <div class="text-muted small">1 BTC = <?= number_format((float)$rate['btc_to_aed'], 2, ',', '.') ?> AED</div>
            </div>
        </div>
    </div>

</div>

<div class="d-flex align-items-center gap-2 text-muted small mb-4">
    <i class="bi bi-clock"></i>
    <?= __t('rates.date') ?> <strong><?= date('d/m/Y', strtotime($rate['rate_date'])) ?></strong>
    &nbsp;|&nbsp; <?= __t('rates.saved') ?> <strong><?= date('d/m/Y H:i', strtotime($rate['created_at'])) ?></strong>
</div>

<!-- Brazilian Financial Indexes -->
<?php if (!empty($indexes) && ($indexes['CDI'] ?? 0) > 0): ?>
<div class="card mb-4">
  <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center">
    <span>
      <span class="fi fi-br me-1"></span>
      <i class="bi bi-bank me-2 text-success"></i><?= __t('rates.indexes_title') ?>
    </span>
    <?php if ($indexes['reference_date']): ?>
      <span class="text-muted small">
        <?= __t('rates.index_updated', ['date' => date('d/m/Y', strtotime($indexes['reference_date']))]) ?>
      </span>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-sm-4">
        <div class="card h-100 border-success-subtle bg-success-subtle">
          <div class="card-body text-center py-3">
            <div class="fs-4 mb-1">🇧🇷</div>
            <div class="text-muted small mb-1"><?= __t('rates.index_cdi') ?></div>
            <div class="fw-bold fs-4 text-success"><?= number_format((float)($indexes['CDI'] ?? 0), 2) ?>%</div>
            <div class="text-muted small"><?= __t('rates.index_period_annual') ?></div>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="card h-100 border-primary-subtle bg-primary-subtle">
          <div class="card-body text-center py-3">
            <div class="fs-4 mb-1">🇧🇷</div>
            <div class="text-muted small mb-1"><?= __t('rates.index_selic') ?></div>
            <div class="fw-bold fs-4 text-primary"><?= number_format((float)($indexes['SELIC'] ?? 0), 2) ?>%</div>
            <div class="text-muted small"><?= __t('rates.index_period_annual') ?></div>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="card h-100 border-warning-subtle bg-warning-subtle">
          <div class="card-body text-center py-3">
            <div class="fs-4 mb-1">🇧🇷</div>
            <div class="text-muted small mb-1"><?= __t('rates.index_ipca') ?></div>
            <div class="fw-bold fs-4 text-warning"><?= number_format((float)($indexes['IPCA'] ?? 0), 2) ?>%</div>
            <div class="text-muted small"><?= __t('rates.index_period_annual') ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="text-muted small">
      <i class="bi bi-info-circle me-1"></i><?= __t('rates.indexes_note') ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Histórico -->
<?php if (!empty($history)): ?>
    <h5 class="fw-bold mb-3"><?= __t('rates.history') ?></h5>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= __t('rates.col_date') ?></th>
                            <th>USD → AED</th>
                            <th>BRL → AED</th>
                            <th>INR → AED</th>
                            <th>EUR → AED</th>
                            <th>GBP → AED</th>
                            <th>BTC → USD</th>
                            <th>BTC → AED</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="fw-semibold small">
                                    <?= date('d/m/Y', strtotime($h['rate_date'])) ?>
                                </td>
                                <td class="small"><?= number_format((float)$h['usd_to_aed'], 4) ?></td>
                                <td class="small"><?= number_format((float)$h['brl_to_aed'], 4) ?></td>
                                <td class="small"><?= number_format((float)($h['inr_to_aed'] ?? 0), 4) ?></td>
                                <td class="small"><?= number_format((float)($h['eur_to_aed'] ?? 0), 4) ?></td>
                                <td class="small"><?= number_format((float)($h['gbp_to_aed'] ?? 0), 4) ?></td>
                                <td class="small">$ <?= number_format((float)$h['btc_to_usd'], 2, ',', '.') ?></td>
                                <td class="small"><?= number_format((float)$h['btc_to_aed'], 2, ',', '.') ?> AED</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
