<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-currency-bitcoin me-1 text-warning"></i><?= __t('btc.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('btc.subtitle') ?></p>
  </div>
  <a href="<?= APP_URL ?>/btc.php?action=form" class="btn btn-warning text-dark">
    <i class="bi bi-plus-lg me-1"></i> <?= __t('btc.new') ?>
  </a>
</div>

<!-- Resumo -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card border-warning">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('btc.summary_btc') ?></div>
        <div class="fw-bold fs-5">
          <i class="bi bi-currency-bitcoin text-warning"></i>
          <?= number_format($totalBtc, 8) ?>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('btc.summary_usd') ?></div>
        <div class="fw-bold fs-5">$ <?= number_format($totalUsd, 2, ',', '.') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('btc.summary_aed') ?></div>
        <div class="fw-bold fs-5"><?= number_format($totalAed, 2, ',', '.') ?> AED</div>
      </div>
    </div>
  </div>
  <?php if ($rate): ?>
  <div class="col-sm-6 col-lg-3">
    <div class="card bg-light">
      <div class="card-body py-2 px-3">
        <div class="small text-muted"><?= __t('btc.summary_rate') ?></div>
        <div class="small fw-semibold">$ <?= number_format((float)$rate['btc_to_usd'], 2, ',', '.') ?></div>
        <div class="small"><?= number_format((float)$rate['btc_to_aed'], 2, ',', '.') ?> AED</div>
        <div class="small text-muted"><?= date('d/m/Y', strtotime($rate['rate_date'])) ?></div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (empty($holdings)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('btc.empty') ?>
      <a href="<?= APP_URL ?>/btc.php?action=form"><?= __t('btc.add_first') ?></a>
    </span>
  </div>
<?php else: ?>
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th><?= __t('lbl.id') ?></th>
              <th><?= __t('btc.col_notes') ?></th>
              <th><?= __t('btc.col_qty') ?></th>
              <th><?= __t('btc.col_buy_price') ?></th>
              <th><?= __t('btc.col_current_usd') ?></th>
              <th><?= __t('btc.col_current_aed') ?></th>
              <th><?= __t('btc.col_buy_date') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($holdings as $h): ?>
              <?php
                $qty  = (float)$h['amount_btc'];
                $vUsd = $rate ? $qty * (float)$rate['btc_to_usd'] : 0;
                $vAed = $rate ? $qty * (float)$rate['btc_to_aed'] : 0;
                $pnl  = $rate ? $vUsd - ($qty * (float)$h['purchase_price_usd']) : 0;
              ?>
              <tr>
                <td class="text-muted small"><?= $h['id'] ?></td>
                <td><?= $h['notes'] ? e($h['notes']) : '<span class="text-muted">—</span>' ?></td>
                <td class="fw-semibold">
                  <i class="bi bi-currency-bitcoin text-warning"></i>
                  <?= number_format($qty, 8) ?>
                </td>
                <td class="small text-muted">
                  $ <?= number_format((float)$h['purchase_price_usd'], 2, ',', '.') ?>
                </td>
                <td>
                  <?= $rate
                      ? '$ ' . number_format($vUsd, 2, ',', '.')
                      : '<span class="text-muted small">—</span>' ?>
                  <?php if ($rate && $pnl != 0): ?>
                    <span class="small <?= $pnl >= 0 ? 'text-success' : 'text-danger' ?>">
                      (<?= $pnl >= 0 ? '+' : '' ?><?= number_format($pnl, 2, ',', '.') ?>)
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?= $rate
                      ? number_format($vAed, 2, ',', '.') . ' AED'
                      : '<span class="text-muted small">—</span>' ?>
                </td>
                <td class="small"><?= date('d/m/Y', strtotime($h['purchase_date'])) ?></td>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/btc.php?action=form&id=<?= $h['id'] ?>"
                     class="btn btn-sm btn-outline-primary me-1">
                    <i class="bi bi-pencil"></i> <?= __t('btn.edit') ?>
                  </a>
                  <form method="POST" action="<?= APP_URL ?>/btc.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('btc.confirm_delete')) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $h['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-trash"></i> <?= __t('btn.delete') ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
