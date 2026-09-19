<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
function fmt(float $v): string { return number_format($v, 2, ',', '.'); }
$fmtCur     = fn(float $v): string => number_format($v, 2, ',', '.') . ' ' . $displayCurrency;
$saldoClass = fn(float $v) => $v >= 0 ? 'text-success' : 'text-danger';
$saldoSign  = fn(float $v) => $v >= 0 ? '+' : '';

// Componentes do patrimônio (mesmos em todas as linhas — saldos atuais)
$wReserves = $lastRow ? $lastRow['reserves'] : 0.0;
$wBtc      = $lastRow ? $lastRow['btc']      : 0.0;
$wAssets   = $lastRow ? $lastRow['assets']   : 0.0;
?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-bar-chart-line me-2 text-primary"></i><?= __t('projection.title') ?></h4>
    <p class="text-muted mb-0 small">
      <?= $rate
          ? __t('projection.subtitle', ['currency' => $displayCurrency, 'date' => date('d/m/Y', strtotime($rate['rate_date']))])
          : __t('projection.subtitle_nodate', ['currency' => $displayCurrency]) ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="<?= __t('display.currency') ?>">
      <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
        <a href="<?= APP_URL ?>/currency.php?currency=<?= $cur ?>&redirect=/projections.php<?= $months !== 12 ? '?months=' . $months : '' ?>"
           class="btn <?= $displayCurrency === $cur ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <?= $cur ?>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="btn-group btn-group-sm" role="group">
      <?php foreach ([12, 24, 36] as $p): ?>
        <a href="<?= APP_URL ?>/projections.php?months=<?= $p ?>"
           class="btn <?= $months === $p ? 'btn-primary' : 'btn-outline-primary' ?>">
          <?= __t('projection.period', ['months' => $p]) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ================================================================
     Cards de resumo do fluxo
     ================================================================ -->
<div class="row g-3 mb-4">

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-arrow-up-circle-fill text-success me-1"></i><?= __t('projection.total_income') ?>
        </div>
        <div class="fw-bold fs-5"><?= $fmtCur($totalIncome) ?></div>
        <div class="text-muted small"><?= __t('projection.in_months', ['months' => $months]) ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-arrow-down-circle-fill text-danger me-1"></i><?= __t('projection.total_expense') ?>
        </div>
        <div class="fw-bold fs-5"><?= $fmtCur($totalExpense) ?></div>
        <div class="text-muted small"><?= __t('projection.in_months', ['months' => $months]) ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <i class="bi bi-wallet2 me-1"></i><?= __t('projection.total_balance') ?>
        </div>
        <div class="fw-bold fs-5 <?= ($saldoClass)($finalAccumulated) ?>">
          <?= ($saldoSign)($finalAccumulated) . $fmtCur($finalAccumulated) ?>
        </div>
        <div class="text-muted small"><?= __t('projection.at_end', ['months' => $months]) ?></div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100 bg-dark text-white">
      <div class="card-body">
        <div class="text-white-50 small text-uppercase fw-semibold mb-2">
          <i class="bi bi-bank2 me-1"></i><?= __t('projection.final_patrimony') ?>
        </div>
        <div class="fw-bold fs-5"><?= fmt($patrimonioFinal) ?> <?= $displayCurrency ?></div>
        <div class="text-white-50 small"><?= __t('projection.final_hint') ?></div>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     Gráfico do fluxo mensal
     ================================================================ -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center">
    <span><i class="bi bi-bar-chart-line me-2"></i><?= __t('projection.evolution', ['months' => $months]) ?></span>
    <span class="text-muted small"><?= __t('projection.values_in', ['currency' => $displayCurrency]) ?></span>
  </div>
  <div class="card-body">
    <canvas id="projectionChart" style="max-height:380px;"></canvas>
  </div>
</div>

<!-- ================================================================
     Tabela mensal — apenas fluxo de caixa
     ================================================================ -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-transparent fw-semibold">
    <i class="bi bi-table me-2"></i><?= __t('projection.table_title', ['currency' => $displayCurrency]) ?>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th class="ps-3"><?= __t('projection.col_month') ?></th>
            <th class="text-end"><?= __t('projection.col_income') ?></th>
            <th class="text-end"><?= __t('projection.col_expense') ?></th>
            <th class="text-end"><?= __t('projection.col_saldo') ?></th>
            <th class="text-end pe-3"><?= __t('projection.col_accumulated') ?></th>
          </tr>
        </thead>
        <tbody>
          <tr class="table-secondary">
            <td class="ps-3 fw-semibold small">
              <i class="bi bi-arrow-return-right me-1 text-muted"></i><?= __t('projection.opening_balance') ?>
              <span class="text-muted fw-normal d-none d-md-inline">· <?= __t('projection.opening_hint') ?></span>
            </td>
            <td class="text-end small text-muted">—</td>
            <td class="text-end small text-muted">—</td>
            <td class="text-end small text-muted">—</td>
            <td class="text-end small fw-semibold pe-3 <?= ($saldoClass)($openingBalance) ?>">
              <?= ($saldoSign)($openingBalance) . fmt($openingBalance) ?>
            </td>
          </tr>
          <?php foreach ($projection as $i => $row): ?>
            <tr class="<?= $i % 2 === 0 ? '' : 'table-light' ?>">
              <td class="ps-3 fw-semibold small"><?= $row['label'] ?></td>
              <td class="text-end small text-success"><?= fmt($row['income']) ?></td>
              <td class="text-end small text-danger"><?= fmt($row['expense']) ?></td>
              <td class="text-end small fw-semibold <?= ($saldoClass)($row['saldo']) ?>">
                <?= ($saldoSign)($row['saldo']) . fmt($row['saldo']) ?>
              </td>
              <td class="text-end small fw-semibold pe-3 <?= ($saldoClass)($row['accumulated']) ?>">
                <?= ($saldoSign)($row['accumulated']) . fmt($row['accumulated']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot class="table-dark">
          <tr>
            <th class="ps-3">Total</th>
            <th class="text-end text-success"><?= fmt($totalIncome) ?></th>
            <th class="text-end text-danger"><?= fmt($totalExpense) ?></th>
            <th class="text-end <?= ($saldoClass)($totalSaldo) ?>"><?= ($saldoSign)($totalSaldo) . fmt($totalSaldo) ?></th>
            <th class="text-end pe-3 <?= ($saldoClass)($finalAccumulated) ?>"><?= ($saldoSign)($finalAccumulated) . fmt($finalAccumulated) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<!-- ================================================================
     Patrimônio atual — bloco separado
     ================================================================ -->
<div class="card border-0 shadow-sm">
  <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><i class="bi bi-bank2 me-2 text-warning"></i><?= __t('projection.wealth_title') ?></span>
    <span class="text-muted small"><i class="bi bi-info-circle me-1"></i><?= __t('projection.wealth_note') ?></span>
  </div>
  <?php if ($hasYieldReserves ?? false): ?>
  <div class="px-3 pt-3">
    <div class="alert alert-warning py-2 small mb-0">
      <i class="bi bi-exclamation-triangle me-1"></i>
      <?= __t('yield.disclaimer') ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="card-body">
    <div class="row g-3">

      <div class="col-sm-6 col-xl-4">
        <div class="card h-100 border-0 bg-light">
          <div class="card-body d-flex align-items-center gap-3">
            <div class="flex-shrink-0 rounded-circle bg-primary bg-opacity-10 p-3">
              <i class="bi bi-piggy-bank-fill text-primary fs-4"></i>
            </div>
            <div>
              <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.reserves') ?></div>
              <div class="fw-bold fs-6"><?= $fmtCur($wReserves) ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-4">
        <div class="card h-100 border-0 bg-light">
          <div class="card-body d-flex align-items-center gap-3">
            <div class="flex-shrink-0 rounded-circle bg-warning bg-opacity-10 p-3">
              <i class="bi bi-currency-bitcoin text-warning fs-4"></i>
            </div>
            <div>
              <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.btc') ?></div>
              <div class="fw-bold fs-6"><?= $fmtCur($wBtc) ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-4">
        <div class="card h-100 border-0 bg-light">
          <div class="card-body d-flex align-items-center gap-3">
            <div class="flex-shrink-0 rounded-circle bg-info bg-opacity-10 p-3">
              <i class="bi bi-building text-info fs-4"></i>
            </div>
            <div>
              <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.assets') ?></div>
              <div class="fw-bold fs-6"><?= $fmtCur($wAssets) ?></div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const labels      = <?= $chartLabels ?>;
    const incomes     = <?= $chartIncomes ?>;
    const expenses    = <?= $chartExpenses ?>;
    const accumulated = <?= $chartAccumulated ?>;
    const totals      = <?= $chartTotal ?>;

    const fmtAed = v => new Intl.NumberFormat('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(v) + ' <?= $displayCurrency ?>';

    new Chart(document.getElementById('projectionChart'), {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar',
                    label: '<?= addslashes(__t('projection.chart_income')) ?>',
                    data: incomes,
                    backgroundColor: 'rgba(25, 135, 84, 0.6)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    yAxisID: 'yBar',
                    order: 2,
                },
                {
                    type: 'bar',
                    label: '<?= addslashes(__t('projection.chart_expense')) ?>',
                    data: expenses,
                    backgroundColor: 'rgba(220, 53, 69, 0.6)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    yAxisID: 'yBar',
                    order: 3,
                },
                {
                    type: 'line',
                    label: '<?= addslashes(__t('projection.chart_accum')) ?>',
                    data: accumulated,
                    borderColor: 'rgba(13, 110, 253, 1)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    borderWidth: 2.5,
                    pointRadius: labels.length > 24 ? 2 : 4,
                    fill: true,
                    tension: 0.35,
                    yAxisID: 'yLine',
                    order: 1,
                },
                {
                    type: 'line',
                    label: '<?= addslashes(__t('projection.chart_total')) ?>',
                    data: totals,
                    borderColor: 'rgba(255, 193, 7, 1)',
                    backgroundColor: 'rgba(255, 193, 7, 0)',
                    borderWidth: 2.5,
                    borderDash: [6, 3],
                    pointRadius: labels.length > 24 ? 2 : 4,
                    tension: 0.35,
                    yAxisID: 'yLine',
                    order: 0,
                },
            ],
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } },
                tooltip: {
                    callbacks: { label: ctx => ' ' + ctx.dataset.label + ': ' + $fmtCur(ctx.parsed.y) }
                }
            },
            scales: {
                yBar: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { callback: v => new Intl.NumberFormat('pt-BR', {notation: 'compact'}).format(v) },
                    title: { display: true, text: '<?= addslashes(__t('projection.chart_y1')) ?>' },
                },
                yLine: {
                    type: 'linear',
                    position: 'right',
                    grid: { drawOnChartArea: false },
                    ticks: { callback: v => new Intl.NumberFormat('pt-BR', {notation: 'compact'}).format(v) },
                    title: { display: true, text: '<?= addslashes(__t('projection.chart_y2')) ?>' },
                },
                x: {
                    ticks: { maxRotation: labels.length > 18 ? 45 : 0, font: { size: 11 } }
                }
            }
        }
    });
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
