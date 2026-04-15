<?php
// =============================================================
// Money Planner v2 — Statement view
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$movements       = $statement['movements'];
$openingBalance  = $statement['opening_balance'];
$totalIn         = $statement['total_in'];
$totalOut        = $statement['total_out'];
$closingBalance  = $statement['closing_balance'];
$displayCurrency = $statement['display_currency'];
$rateDate        = $statement['rate_date'];

// Helpers
$fmt     = fn(float $v): string => number_format(abs($v), 2, ',', '.');
$fmtCur  = fn(float $v): string => number_format($v, 2, ',', '.') . ' ' . $displayCurrency;
$isNeg   = fn(float $v): bool   => $v < 0;

// Month/year options for selector
$currentYear = (int)(new DateTime())->format('Y');
$years       = range($currentYear - 3, $currentYear + 1);

$monthNames = [];
for ($i = 1; $i <= 12; $i++) {
    $monthNames[$i] = __t('month.short.' . $i);
}

// Period label
$periodLabel = __t('month.short.' . $month) . '/' . $year;

// Available currencies
$currencies = ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'];
?>

<?php // ── Print stylesheet injected in head via inline style ── ?>
<style>
@media print {
  .sidebar, .sidebar-footer, .no-print { display: none !important; }
  .main-content { margin-left: 0 !important; padding: 0 !important; }
  .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
  .print-header { display: block !important; }
  body { font-size: 12px; }
  .table { font-size: 11px; }
  .badge { border: 1px solid #dee2e6 !important; }
  a { text-decoration: none !important; color: inherit !important; }
}
.print-header { display: none; }
</style>

<!-- Print-only header (hidden on screen) -->
<div class="print-header mb-4">
  <h4 class="fw-bold mb-0"><?= e(APP_NAME) ?> — <?= __t('statement.title') ?></h4>
  <p class="text-muted mb-0"><?= __t('statement.period') ?>: <?= $periodLabel ?> &nbsp;|&nbsp; <?= __t('statement.currency') ?>: <?= $displayCurrency ?></p>
  <?php if ($rateDate): ?>
    <p class="text-muted small mb-0"><?= __t('statement.rate_date') ?>: <?= date('d/m/Y', strtotime($rateDate)) ?></p>
  <?php endif; ?>
</div>

<!-- ================================================================
     Page header
     ================================================================ -->
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-receipt me-2 text-primary"></i><?= __t('statement.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('statement.subtitle') ?></p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <!-- Display currency selector -->
    <div class="btn-group btn-group-sm" role="group">
      <?php
        $currentParams = http_build_query(['year' => $year, 'month' => $month]);
      ?>
      <?php foreach ($currencies as $cur): ?>
        <a href="<?= APP_URL ?>/currency.php?currency=<?= $cur ?>&redirect=/statement.php?<?= $currentParams ?>"
           class="btn <?= $displayCurrency === $cur ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <?= $cur ?>
        </a>
      <?php endforeach; ?>
    </div>
    <!-- Print button -->
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
      <i class="bi bi-printer me-1"></i><?= __t('statement.btn_print') ?>
    </button>
  </div>
</div>

<!-- ================================================================
     Period filter
     ================================================================ -->
<div class="card mb-4 no-print">
  <div class="card-body py-2">
    <form method="GET" action="<?= APP_URL ?>/statement.php" class="row g-2 align-items-end">
      <div class="col-auto">
        <label class="form-label small mb-1"><?= __t('statement.filter_month') ?></label>
        <select name="month" class="form-select form-select-sm">
          <?php foreach ($monthNames as $num => $name): ?>
            <option value="<?= $num ?>" <?= $month === $num ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label small mb-1"><?= __t('statement.filter_year') ?></label>
        <select name="year" class="form-select form-select-sm">
          <?php foreach ($years as $y): ?>
            <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="bi bi-search me-1"></i><?= __t('statement.filter_apply') ?>
        </button>
      </div>
      <div class="col-auto ms-auto">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
          <i class="bi bi-calendar3 me-1"></i><?= $periodLabel ?>
          <?php if ($rateDate): ?>
            &nbsp;·&nbsp; <?= __t('lbl.rate_used') ?>: <?= date('d/m/Y', strtotime($rateDate)) ?>
          <?php endif; ?>
        </span>
      </div>
    </form>
  </div>
</div>

<!-- ================================================================
     Summary cards
     ================================================================ -->
<div class="row g-3 mb-4">

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-hourglass-split text-secondary me-1"></i><?= __t('statement.opening') ?>
        </div>
        <div class="fw-bold fs-5 <?= $isNeg($openingBalance) ? 'text-danger' : '' ?>">
          <?= $fmtCur($openingBalance) ?>
        </div>
        <div class="text-muted small"><?= __t('statement.opening_hint') ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-arrow-up-circle-fill text-success me-1"></i><?= __t('statement.total_in') ?>
        </div>
        <div class="fw-bold fs-5 text-success">
          + <?= $fmtCur($totalIn) ?>
        </div>
        <div class="text-muted small"><?= __t('statement.total_in_hint') ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-arrow-down-circle-fill text-danger me-1"></i><?= __t('statement.total_out') ?>
        </div>
        <div class="fw-bold fs-5 text-danger">
          - <?= $fmtCur($totalOut) ?>
        </div>
        <div class="text-muted small"><?= __t('statement.total_out_hint') ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-flag-fill <?= $isNeg($closingBalance) ? 'text-danger' : 'text-primary' ?> me-1"></i><?= __t('statement.closing') ?>
        </div>
        <div class="fw-bold fs-5 <?= $isNeg($closingBalance) ? 'text-danger' : 'text-primary' ?>">
          <?= $fmtCur($closingBalance) ?>
        </div>
        <div class="text-muted small"><?= __t('statement.closing_hint') ?></div>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     Statement table
     ================================================================ -->
<?php if (empty($movements)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('statement.empty') ?></span>
  </div>
<?php else: ?>
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
          <thead class="table-light">
            <tr>
              <th class="ps-3"><?= __t('statement.col_date') ?></th>
              <th><?= __t('statement.col_type') ?></th>
              <th><?= __t('statement.col_desc') ?></th>
              <th><?= __t('statement.col_cat') ?></th>
              <th class="text-center"><?= __t('statement.col_dir') ?></th>
              <th class="text-end"><?= __t('statement.col_amount') ?></th>
              <th class="text-end pe-3"><?= __t('statement.col_balance') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movements as $mv): ?>
              <?php
                $isIn     = $mv['direction'] === 'in';
                $rowClass = $mv['auto'] ? 'text-muted' : '';
              ?>
              <tr class="<?= $rowClass ?>">
                <!-- Date -->
                <td class="ps-3 small text-nowrap">
                  <?= date('d/m/Y', strtotime($mv['date'])) ?>
                </td>

                <!-- Type -->
                <td>
                  <?php if ($isIn): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                      <i class="bi bi-arrow-up"></i> <?= __t('statement.type_income') ?>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                      <i class="bi bi-arrow-down"></i> <?= __t('statement.type_expense') ?>
                    </span>
                  <?php endif; ?>
                </td>

                <!-- Description -->
                <td>
                  <?= e($mv['description']) ?>
                  <?php if ($mv['auto']): ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-1 fw-normal" style="font-size:0.7rem;">
                      <i class="bi bi-robot me-1"></i><?= __t('lbl.auto_badge') ?>
                    </span>
                  <?php endif; ?>
                  <?php if ($mv['occurrences'] > 1): ?>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1 fw-normal" style="font-size:0.7rem;">
                      <?= $mv['occurrences'] ?>×
                    </span>
                  <?php endif; ?>
                </td>

                <!-- Category -->
                <td>
                  <?php if ($mv['category']): ?>
                    <span class="badge bg-light text-dark border" style="font-size:0.7rem;">
                      <?= __t('expense.cat.' . $mv['category']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>

                <!-- Direction -->
                <td class="text-center">
                  <?php if ($isIn): ?>
                    <span class="text-success fw-semibold small">
                      <i class="bi bi-plus-lg"></i> <?= __t('statement.dir_in') ?>
                    </span>
                  <?php else: ?>
                    <span class="text-danger fw-semibold small">
                      <i class="bi bi-dash-lg"></i> <?= __t('statement.dir_out') ?>
                    </span>
                  <?php endif; ?>
                </td>

                <!-- Amount -->
                <td class="text-end fw-semibold text-nowrap">
                  <span class="<?= $isIn ? 'text-success' : 'text-danger' ?>">
                    <?= $isIn ? '+' : '−' ?>
                    <?= $fmt($mv['amount_display']) ?>
                  </span>
                  <span class="text-muted" style="font-size:0.75rem;"><?= $displayCurrency ?></span>
                </td>

                <!-- Running balance -->
                <td class="text-end pe-3 fw-semibold text-nowrap">
                  <?php $rb = $mv['running_balance_display']; ?>
                  <span class="<?= $isNeg($rb) ? 'text-danger' : 'text-dark' ?>">
                    <?= number_format($rb, 2, ',', '.') ?>
                  </span>
                  <span class="text-muted" style="font-size:0.75rem;"><?= $displayCurrency ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>

          <!-- Footer totals -->
          <tfoot class="table-light fw-bold">
            <tr>
              <td colspan="5" class="ps-3 text-muted small"><?= __t('statement.footer_total') ?></td>
              <td class="text-end text-nowrap">
                <div class="text-success small">+<?= $fmt($totalIn) ?> <?= $displayCurrency ?></div>
                <div class="text-danger small">−<?= $fmt($totalOut) ?> <?= $displayCurrency ?></div>
              </td>
              <td class="text-end pe-3 text-nowrap <?= $isNeg($closingBalance) ? 'text-danger' : 'text-primary' ?>">
                <?= number_format($closingBalance, 2, ',', '.') ?> <?= $displayCurrency ?>
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <!-- Note about display currency conversion -->
  <?php if ($displayCurrency !== 'AED' && $rateDate): ?>
    <p class="text-muted small mt-2 no-print">
      <i class="bi bi-info-circle me-1"></i><?= __t('statement.currency_note', ['currency' => $displayCurrency, 'date' => date('d/m/Y', strtotime($rateDate))]) ?>
    </p>
  <?php endif; ?>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
