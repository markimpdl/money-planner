<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
$fmt    = fn(float $v, int $d = 2): string => number_format($v, $d, ',', '.');
$fmtCur = fn(float $v): string => number_format($v, 2, ',', '.') . ' ' . $displayCurrency;
?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-coin me-1 text-warning"></i><?= __t('crypto.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('crypto.subtitle') ?></p>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <?php if ($rate): ?>
      <span class="badge bg-light text-dark border small py-2 px-3">
        <i class="bi bi-clock me-1"></i><?= date('d/m/Y', strtotime($rate['rate_date'])) ?>
      </span>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/btc.php?action=form" class="btn btn-warning text-dark btn-sm">
      <i class="bi bi-plus-lg me-1"></i> <?= __t('crypto.new') ?>
    </a>
  </div>
</div>

<!-- ================================================================
     Cards por crypto (apenas com saldo > 0)
     ================================================================ -->
<?php
$activeCryptos = array_filter($cryptoTotals, fn($c) => $c['qty'] > 0);
?>

<?php if (!empty($activeCryptos)): ?>
<div class="row g-3 mb-4">
  <?php foreach ($activeCryptos as $symbol => $c): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="fw-bold text-warning fs-5"><?= e($symbol) ?></span>
          <span class="text-muted small"><?= e($c['name']) ?></span>
        </div>
        <div class="fw-bold fs-5 mb-1">
          <?= $fmtCur($c['value_display']) ?>
        </div>
        <div class="text-muted small">
          <?= $fmt($c['qty'], $c['decimals']) ?> <?= e($symbol) ?>
        </div>
        <?php if ($rate && $c['price_usd'] > 0): ?>
        <div class="text-muted small mt-1 border-top pt-1">
          <?= __t('crypto.rate') ?>: $<?= $fmt($c['price_usd'], 2) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Total geral -->
  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100 bg-dark text-white">
      <div class="card-body">
        <div class="text-white-50 small text-uppercase fw-semibold mb-2">
          <?= __t('crypto.total') ?>
        </div>
        <div class="fw-bold fs-5 mb-1">
          <?= $fmtCur($totalDisplay) ?>
        </div>
        <div class="text-white-50 small">
          $<?= $fmt($totalUsd, 2) ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ================================================================
     Tabela de holdings
     ================================================================ -->
<?php if (empty($holdings)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('crypto.empty') ?>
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
              <th><?= __t('crypto.col_symbol') ?></th>
              <th><?= __t('btc.col_notes') ?></th>
              <th><?= __t('crypto.col_qty') ?></th>
              <th><?= __t('btc.col_buy_price') ?></th>
              <th><?= __t('crypto.col_current_usd') ?></th>
              <th><?= __t('btc.col_buy_date') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($holdings as $h): ?>
              <?php
                $symbol   = $h['crypto_symbol'] ?? 'BTC';
                $qty      = (float)$h['amount_btc'];
                $decimals = $cryptos[$symbol]['decimals'] ?? 8;
                $priceUsd = $rate ? $rateService->getCryptoUsd($symbol, $rate) : 0;
                $vUsd     = $qty * $priceUsd;
                $pnl      = $rate ? $vUsd - ($qty * (float)$h['purchase_price_usd']) : 0;
              ?>
              <tr>
                <td class="text-muted small"><?= $h['id'] ?></td>
                <td>
                  <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold">
                    <?= e($symbol) ?>
                  </span>
                  <div class="text-muted small"><?= e($cryptos[$symbol]['name'] ?? $symbol) ?></div>
                </td>
                <td><?= $h['notes'] ? e($h['notes']) : '<span class="text-muted">—</span>' ?></td>
                <td class="fw-semibold">
                  <?= $fmt($qty, $decimals) ?>
                  <span class="text-muted small"><?= e($symbol) ?></span>
                </td>
                <td class="small text-muted">
                  $ <?= $fmt((float)$h['purchase_price_usd'], 2) ?>
                </td>
                <td>
                  <?= $rate
                      ? '$ ' . $fmt($vUsd, 2)
                      : '<span class="text-muted small">—</span>' ?>
                  <?php if ($rate && $pnl != 0): ?>
                    <span class="small <?= $pnl >= 0 ? 'text-success' : 'text-danger' ?>">
                      (<?= $pnl >= 0 ? '+' : '' ?><?= $fmt($pnl, 2) ?>)
                    </span>
                  <?php endif; ?>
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
