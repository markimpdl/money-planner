<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
$fmtCur = fn(float $v): string =>
    number_format($v, 2, ',', '.') . ' <span class="text-muted fs-6">' . $displayCurrency . '</span>';
?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-speedometer2 me-2 text-primary"></i><?= __t('dashboard.title') ?></h4>
    <p class="text-muted mb-0 small"><?= date('d \d\e F \d\e Y') ?></p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.startTour && window.startTour()">
      <i class="bi bi-question-circle me-1"></i><?= __t('onboarding.btn_show_guide') ?>
    </button>
    <div class="btn-group btn-group-sm" role="group" aria-label="<?= __t('display.currency') ?>">
      <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
        <a href="<?= APP_URL ?>/currency.php?currency=<?= $cur ?>&redirect=/dashboard.php"
           class="btn <?= $displayCurrency === $cur ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <?= $cur ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($rate): ?>
      <span class="badge bg-light text-dark border small py-2 px-3">
        <i class="bi bi-clock me-1"></i>
        <?= __t('rates.date') ?> <?= date('d/m/Y', strtotime($rate['rate_date'])) ?>
        <a href="<?= APP_URL ?>/rates.php?action=refresh" class="ms-2 text-decoration-none text-primary" title="<?= __t('btn.refresh') ?>">
          <i class="bi bi-arrow-clockwise"></i>
        </a>
      </span>
    <?php endif; ?>
  </div>
</div>

<!-- ================================================================
     LINHA 1 — Mês atual
     ================================================================ -->
<div id="dash-month-section" class="row g-3 mb-3">

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-success bg-opacity-10 p-3">
          <i class="bi bi-arrow-up-circle-fill text-success fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_income') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($month['income']) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-danger bg-opacity-10 p-3">
          <i class="bi bi-arrow-down-circle-fill text-danger fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_expense') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($month['expense']) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm <?= $month['saldo'] >= 0 ? 'border-start border-4 border-success' : 'border-start border-4 border-danger' ?>">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle p-3 <?= $month['saldo'] >= 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10' ?>">
          <i class="bi bi-wallet2 fs-3 <?= $month['saldo'] >= 0 ? 'text-success' : 'text-danger' ?>"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_balance') ?></div>
          <div class="fw-bold fs-5 <?= $month['saldo'] >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= $month['saldo'] >= 0 ? '+' : '' ?><?= $fmtCur($month['saldo']) ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="dash-accumulated-section" class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm <?= $accumulatedAed >= 0 ? 'border-start border-4 border-success' : 'border-start border-4 border-danger' ?>" title="<?= e(__t('dashboard.accumulated_hint')) ?>">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle p-3 <?= $accumulatedAed >= 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10' ?>">
          <i class="bi bi-clipboard2-check-fill fs-3 <?= $accumulatedAed >= 0 ? 'text-success' : 'text-danger' ?>"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.accumulated_title') ?></div>
          <div class="fw-bold fs-5 <?= $accumulatedAed >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= $accumulatedAed >= 0 ? '+' : '' ?><?= $fmtCur($accumulatedAed) ?>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     LINHA 2 — Patrimônio (Reservas + BTC + Assets)
     ================================================================ -->
<div id="dash-patrimony-section" class="row g-3 mb-4">

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-primary bg-opacity-10 p-3">
          <i class="bi bi-piggy-bank-fill text-primary fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.reserves') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($reservesAed) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-warning bg-opacity-10 p-3">
          <i class="bi bi-coin text-warning fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.crypto') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($cryptoAed) ?></div>
          <div class="text-muted small">
            $<?= number_format($cryptoUsd, 2, ',', '.') ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-info bg-opacity-10 p-3">
          <i class="bi bi-building text-info fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.assets') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($assetsAed) ?></div>
          <div class="text-muted small"><?= __t('dashboard.assets_hint') ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100 border-0 shadow-sm bg-dark text-white">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-white bg-opacity-10 p-3">
          <i class="bi bi-bank2 text-white fs-3"></i>
        </div>
        <div>
          <div class="text-white-50 small text-uppercase fw-semibold mb-1"><?= __t('dashboard.total') ?></div>
          <div class="fw-bold fs-5"><?= number_format($patrimonio, 2, ',', '.') ?> <?= $displayCurrency ?></div>
          <div class="text-white-50 small"><?= __t('dashboard.total_hint') ?></div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     LINHA 3 — Budget do Mês (só exibe se houver orçamentos)
     ================================================================ -->
<?php if (!empty($budgetSummary)): ?>
<div class="row g-3 mb-3">
  <div class="col-12">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clipboard-data me-2 text-primary"></i><?= __t('dashboard.budget_title') ?></span>
        <a href="<?= APP_URL ?>/budgets.php" class="btn btn-sm btn-outline-secondary">
          <?= __t('dashboard.budget_manage') ?>
        </a>
      </div>
      <div class="card-body pb-2">
        <div class="row g-3">
          <?php foreach ($budgetSummary as $bs): ?>
            <?php
              $barColor = $bs['pct'] >= 100 ? 'bg-danger'
                        : ($bs['pct'] >= 80  ? 'bg-warning'
                        : 'bg-success');
            ?>
            <div class="col-sm-6 col-xl-4">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-muted text-uppercase">
                  <?= __t($categories[$bs['category']] ?? $bs['category']) ?>
                </span>
                <span class="small <?= $bs['pct'] >= 100 ? 'text-danger fw-bold' : 'text-muted' ?>">
                  <?= $bs['pct'] ?>%
                </span>
              </div>
              <div class="progress mb-1" style="height:6px">
                <div class="progress-bar <?= $barColor ?>"
                     role="progressbar"
                     style="width:<?= $bs['pct'] ?>%"
                     aria-valuenow="<?= $bs['pct'] ?>"
                     aria-valuemin="0" aria-valuemax="100">
                </div>
              </div>
              <div class="d-flex justify-content-between">
                <span class="small text-muted">
                  <?= number_format($bs['actual_aed'], 0, ',', '.') ?> <?= $displayCurrency ?>
                </span>
                <span class="small text-muted">
                  <?= number_format($bs['amount'], 0, ',', '.') ?> <?= $bs['currency'] ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ================================================================
     LINHA 4 — Cotações + Despesas por categoria + Gráfico do mês
     ================================================================ -->
<div class="row g-3 mb-3">

  <div class="col-lg-4 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up me-2"></i><?= __t('dashboard.rates_title') ?></span>
        <?php if ($rate): ?>
          <a href="<?= APP_URL ?>/rates.php" class="btn btn-sm btn-outline-secondary"><?= __t('dashboard.rates_history') ?></a>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (!$rate): ?>
          <div class="p-3 text-muted small">
            <?= __t('dashboard.rates_empty') ?>
            <a href="<?= APP_URL ?>/rates.php?action=refresh"><?= __t('dashboard.rates_fetch') ?></a>
          </div>
        <?php else: ?>
          <?php
          // 1 unit of each currency expressed in AED
          $rateToAed = [
              'AED' => 1.0,
              'USD' => (float)($rate['usd_to_aed'] ?? 0),
              'BRL' => (float)($rate['brl_to_aed'] ?? 0),
              'INR' => (float)($rate['inr_to_aed'] ?? 0),
              'EUR' => (float)($rate['eur_to_aed'] ?? 0),
              'GBP' => (float)($rate['gbp_to_aed'] ?? 0),
              'BTC' => (float)($rate['btc_to_aed'] ?? 0),
          ];
          $currencyFlag = [
              'AED' => '🇦🇪', 'USD' => '🇺🇸', 'BRL' => '🇧🇷',
              'INR' => '🇮🇳', 'EUR' => '🇪🇺', 'GBP' => '🇬🇧', 'BTC' => '₿',
          ];
          $displayToAed = $rateToAed[$displayCurrency] ?? 1.0;
          ?>
          <table class="table table-sm align-middle mb-0">
            <tbody>
              <?php foreach ($rateToAed as $src => $srcInAed): ?>
                <?php if ($src === $displayCurrency) continue; ?>
                <?php
                  $converted = ($displayToAed > 0) ? ($srcInAed / $displayToAed) : 0.0;
                  $decimals  = ($src === 'BTC') ? 2 : 4;
                  $formatted = ($src === 'BTC')
                      ? number_format($converted, $decimals, ',', '.')
                      : number_format($converted, $decimals);
                  $flag = $currencyFlag[$src] ?? '';
                ?>
                <tr>
                  <td class="ps-3 text-muted"><?= $flag ?> <?= $src ?> &rarr; <?= $displayCurrency ?></td>
                  <td class="fw-bold"><?= $formatted ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center gap-2">
        <span class="text-truncate">
          <i class="bi bi-tags me-2 text-primary"></i><?= __t('dashboard.expenses_by_category_title') ?>
        </span>
        <form method="get" action="<?= APP_URL ?>/dashboard.php" class="d-flex gap-1 flex-shrink-0">
          <select name="cat_m" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('dashboard.filter_month')) ?>">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= $m === $catSelectedMonth ? 'selected' : '' ?>>
                <?= __t('month.short.' . $m) ?>
              </option>
            <?php endfor; ?>
          </select>
          <select name="cat_y" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('dashboard.filter_year')) ?>">
            <?php
              $years = [];
              foreach ($catAvailableMonths as $opt) { $years[$opt['year']] = true; }
              krsort($years);
            ?>
            <?php foreach (array_keys($years) as $y): ?>
              <option value="<?= $y ?>" <?= $y === $catSelectedYear ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="card-body p-0">
        <?php if (empty($expensesByCategory)): ?>
          <div class="p-3 text-muted small text-center">
            <i class="bi bi-inbox fs-4 d-block mb-1"></i>
            <?= __t('dashboard.expenses_by_category_empty') ?>
          </div>
        <?php else: ?>
          <?php $catTotal = array_sum($expensesByCategory); ?>
          <table class="table table-sm align-middle mb-0">
            <tbody>
              <?php foreach ($expensesByCategory as $catCode => $aed): ?>
                <?php
                  $catLabel = $catCode === ''
                      ? __t('expense.cat.uncategorized')
                      : __t($categories[$catCode] ?? $catCode);
                  $pct = $catTotal > 0 ? (int)round(($aed / $catTotal) * 100) : 0;
                ?>
                <tr>
                  <td class="ps-3">
                    <div class="text-truncate fw-semibold small"><?= e($catLabel) ?></div>
                    <div class="text-muted" style="font-size:.7rem"><?= $pct ?>%</div>
                  </td>
                  <td class="text-end pe-3 fw-bold">
                    <?= number_format($aed, 2, ',', '.') ?>
                    <span class="text-muted fw-normal" style="font-size:.75rem"><?= $displayCurrency ?></span>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr class="table-light">
                <td class="ps-3 fw-semibold small text-uppercase text-muted"><?= __t('dashboard.expenses_by_category_total') ?></td>
                <td class="text-end pe-3 fw-bold">
                  <?= number_format($catTotal, 2, ',', '.') ?>
                  <span class="text-muted fw-normal" style="font-size:.75rem"><?= $displayCurrency ?></span>
                </td>
              </tr>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4 col-md-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold">
        <i class="bi bi-bar-chart-line me-2"></i><?= __t('dashboard.chart_title') ?>
      </div>
      <div class="card-body">
        <canvas id="monthChart" height="120"></canvas>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     LINHA 5 — Pizzas compactas (por pessoa + composição do patrimônio)
     ================================================================ -->
<?php
$incomePersonLabels = [];
$incomePersonValues = [];
foreach ($incomeByPerson as $person => $val) {
    if ($val <= 0) continue;
    $incomePersonLabels[] = $person !== '' ? $person : __t('dashboard.no_person');
    $incomePersonValues[] = round((float)$val, 2);
}

$expensePersonLabels = [];
$expensePersonValues = [];
foreach ($expenseByPerson as $person => $val) {
    if ($val <= 0) continue;
    $expensePersonLabels[] = $person !== '' ? $person : __t('dashboard.no_person');
    $expensePersonValues[] = round((float)$val, 2);
}

$hasPersonData = !empty($incomePersonValues) || !empty($expensePersonValues);

$patrimonyChartData = [
    'labels'  => [
        __t('dashboard.reserves'),
        __t('dashboard.crypto'),
        __t('dashboard.assets'),
        __t('dashboard.accumulated_title'),
    ],
    // Valores reais (podem ser negativos) — usados na tabela e no total
    'display' => [
        (float)$reservesAed,
        (float)$cryptoAed,
        (float)$assetsAed,
        (float)$accumulatedAed,
    ],
    // Valores para o gráfico (pizza não aceita fatia negativa, clampa em 0)
    'chart'   => [
        max(0.0, (float)$reservesAed),
        max(0.0, (float)$cryptoAed),
        max(0.0, (float)$assetsAed),
        max(0.0, (float)$accumulatedAed),
    ],
    'colors'  => ['#0d6efd', '#ffc107', '#0dcaf0', '#198754'],
];
$patrimonyTotal   = array_sum($patrimonyChartData['display']);
$hasPatrimonyData = array_sum($patrimonyChartData['chart']) > 0 || abs($patrimonyTotal) > 0.01;
?>
<?php if ($hasPersonData || $hasPatrimonyData): ?>
<div class="row g-3 mb-3">

  <?php if ($hasPersonData): ?>
  <div class="col-lg-<?= $hasPatrimonyData ? '6' : '12' ?> col-md-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold">
        <i class="bi bi-people me-2 text-primary"></i><?= __t('dashboard.persons_title') ?>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6">
            <div class="text-center fw-semibold text-success small text-uppercase mb-2">
              <i class="bi bi-arrow-up-circle me-1"></i><?= __t('dashboard.income_by_person') ?>
            </div>
            <?php if (empty($incomePersonValues)): ?>
              <div class="text-muted small text-center py-4">
                <i class="bi bi-inbox d-block mb-1 fs-4"></i>
                <?= __t('dashboard.persons_empty') ?>
              </div>
            <?php else: ?>
              <div style="position:relative; height:180px;">
                <canvas id="incomePersonChart"></canvas>
              </div>
            <?php endif; ?>
          </div>
          <div class="col-6">
            <div class="text-center fw-semibold text-danger small text-uppercase mb-2">
              <i class="bi bi-arrow-down-circle me-1"></i><?= __t('dashboard.expense_by_person') ?>
            </div>
            <?php if (empty($expensePersonValues)): ?>
              <div class="text-muted small text-center py-4">
                <i class="bi bi-inbox d-block mb-1 fs-4"></i>
                <?= __t('dashboard.persons_empty') ?>
              </div>
            <?php else: ?>
              <div style="position:relative; height:180px;">
                <canvas id="expensePersonChart"></canvas>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($hasPatrimonyData): ?>
  <div class="col-lg-<?= $hasPersonData ? '6' : '12' ?> col-md-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold">
        <i class="bi bi-pie-chart me-2 text-primary"></i><?= __t('dashboard.patrimony_chart_title') ?>
      </div>
      <div class="card-body">
        <div style="position:relative; height:180px;">
          <canvas id="patrimonyChart"></canvas>
        </div>
        <table class="table table-sm align-middle mb-0 mt-3">
          <tbody>
            <?php foreach ($patrimonyChartData['labels'] as $i => $label):
              $val = $patrimonyChartData['display'][$i];
              // Percentual sobre a soma das fatias positivas (denominador do chart)
              $positiveTotal = array_sum($patrimonyChartData['chart']);
              $pct = $positiveTotal > 0 && $val > 0 ? round(($val / $positiveTotal) * 100, 1) : 0;
              $valClass = $val < 0 ? 'text-danger' : '';
            ?>
              <tr>
                <td class="ps-2 py-1">
                  <span class="d-inline-block rounded-circle me-2"
                        style="width:10px;height:10px;background:<?= $patrimonyChartData['colors'][$i] ?>"></span>
                  <span class="fw-semibold small"><?= e($label) ?></span>
                </td>
                <td class="text-end pe-2 py-1">
                  <span class="fw-bold small <?= $valClass ?>"><?= number_format($val, 2, ',', '.') ?></span>
                  <span class="text-muted" style="font-size:.7rem"><?= $displayCurrency ?></span>
                  <?php if ($val > 0): ?>
                    <span class="text-muted ms-2" style="font-size:.7rem">(<?= number_format($pct, 1, ',', '.') ?>%)</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr class="table-light">
              <td class="ps-2 py-1 fw-semibold text-uppercase text-muted" style="font-size:.7rem"><?= __t('dashboard.total') ?></td>
              <td class="text-end pe-2 py-1 fw-bold small <?= $patrimonyTotal < 0 ? 'text-danger' : '' ?>">
                <?= number_format($patrimonyTotal, 2, ',', '.') ?>
                <span class="text-muted fw-normal" style="font-size:.7rem"><?= $displayCurrency ?></span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>
<?php endif; ?>

<!-- ================================================================
     Atalhos rápidos
     ================================================================ -->
<div class="row g-3">
  <div class="col-12">
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= APP_URL ?>/incomes.php?action=form"  class="btn btn-outline-success btn-sm">
        <i class="bi bi-plus-circle me-1"></i> <?= __t('dashboard.new_income') ?>
      </a>
      <a href="<?= APP_URL ?>/expenses.php?action=form" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-plus-circle me-1"></i> <?= __t('dashboard.new_expense') ?>
      </a>
      <a href="<?= APP_URL ?>/reserves.php?action=form" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i> <?= __t('dashboard.new_reserve') ?>
      </a>
      <a href="<?= APP_URL ?>/assets.php?action=form" class="btn btn-outline-info btn-sm">
        <i class="bi bi-plus-circle me-1"></i> <?= __t('dashboard.new_asset') ?>
      </a>
      <a href="<?= APP_URL ?>/projections.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-bar-chart-line me-1"></i> <?= __t('dashboard.see_projections') ?>
      </a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const ctx = document.getElementById('monthChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['<?= date('M/Y') ?>'],
            datasets: [
                {
                    label: '<?= addslashes(__t('projection.chart_income')) ?>',
                    data: [<?= $month['income'] ?>],
                    backgroundColor: 'rgba(25, 135, 84, 0.7)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                },
                {
                    label: '<?= addslashes(__t('projection.chart_expense')) ?>',
                    data: [<?= $month['expense'] ?>],
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                },
            ],
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.label + ': ' +
                            new Intl.NumberFormat('pt-BR', {minimumFractionDigits: 2}).format(ctx.parsed.y) + ' <?= $displayCurrency ?>',
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: v => new Intl.NumberFormat('pt-BR', {notation: 'compact'}).format(v) + ' <?= $displayCurrency ?>'
                    }
                }
            }
        }
    });
})();
</script>

<?php if ($hasPatrimonyData): ?>
<script>
(function () {
    const ctx = document.getElementById('patrimonyChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($patrimonyChartData['labels'], JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                data: <?= json_encode($patrimonyChartData['chart']) ?>,
                backgroundColor: <?= json_encode($patrimonyChartData['colors']) ?>,
                borderWidth: 1,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.label + ': ' +
                            new Intl.NumberFormat('pt-BR', {minimumFractionDigits: 2}).format(ctx.parsed) +
                            ' <?= $displayCurrency ?>',
                    }
                }
            }
        }
    });
})();
</script>
<?php endif; ?>

<?php if ($hasPersonData): ?>
<script>
(function () {
    const palette = [
        '#198754','#0d6efd','#ffc107','#dc3545','#0dcaf0',
        '#6f42c1','#fd7e14','#20c997','#d63384','#6c757d'
    ];
    const fmt = v => new Intl.NumberFormat('pt-BR', {minimumFractionDigits: 2}).format(v) + ' <?= $displayCurrency ?>';

    function buildChart(elId, labels, values) {
        const el = document.getElementById(elId);
        if (!el) return;
        new Chart(el, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map((_, i) => palette[i % palette.length]),
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } },
                    tooltip: { callbacks: { label: ctx => ctx.label + ': ' + fmt(ctx.parsed) } }
                }
            }
        });
    }

    buildChart('incomePersonChart',
        <?= json_encode($incomePersonLabels, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode($incomePersonValues) ?>);
    buildChart('expensePersonChart',
        <?= json_encode($expensePersonLabels, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode($expensePersonValues) ?>);
})();
</script>
<?php endif; ?>

<?php
$tourSteps = [
    ['title' => __t('onboarding.step_welcome_title'),    'intro' => __t('onboarding.step_welcome_body')],
    ['element' => '#dash-month-section',    'title' => __t('onboarding.step_month_title'),      'intro' => __t('onboarding.step_month_body')],
    ['element' => '#dash-patrimony-section','title' => __t('onboarding.step_patrimony_title'),  'intro' => __t('onboarding.step_patrimony_body')],
    ['element' => '#nav-incomes',           'title' => __t('onboarding.step_incomes_title'),    'intro' => __t('onboarding.step_incomes_body')],
    ['element' => '#nav-expenses',          'title' => __t('onboarding.step_expenses_title'),   'intro' => __t('onboarding.step_expenses_body')],
    ['element' => '#nav-budgets',           'title' => __t('onboarding.step_budgets_title'),    'intro' => __t('onboarding.step_budgets_body')],
    ['element' => '#nav-reserves',          'title' => __t('onboarding.step_reserves_title'),  'intro' => __t('onboarding.step_reserves_body')],
    ['element' => '#nav-btc',               'title' => __t('onboarding.step_btc_title'),        'intro' => __t('onboarding.step_btc_body')],
    ['element' => '#nav-projections',       'title' => __t('onboarding.step_projections_title'),'intro' => __t('onboarding.step_projections_body')],
    ['element' => '#nav-consultant',        'title' => __t('onboarding.step_consultant_title'), 'intro' => __t('onboarding.step_consultant_body')],
    ['title' => __t('onboarding.step_done_title'),       'intro' => __t('onboarding.step_done_body')],
];
?>
<script>
(function () {
    var steps   = <?= json_encode($tourSteps, JSON_UNESCAPED_UNICODE) ?>;
    var appUrl  = '<?= APP_URL ?>';
    var autoRun = <?= ($showOnboarding ?? false) ? 'true' : 'false' ?>;

    function markDone() {
        fetch(appUrl + '/onboarding.php', { method: 'POST' }).catch(function () {});
    }

    window.startTour = function () {
        introJs().setOptions({
            steps         : steps,
            nextLabel     : '<?= addslashes(__t('onboarding.btn_next')) ?> →',
            prevLabel     : '← <?= addslashes(__t('onboarding.btn_prev')) ?>',
            doneLabel     : '<?= addslashes(__t('onboarding.btn_done')) ?>',
            skipLabel     : '&times;',
            showProgress  : true,
            showBullets   : false,
            scrollToElement: true,
        }).oncomplete(markDone).onexit(markDone).start();
    };

    if (autoRun) {
        window.addEventListener('load', function () {
            setTimeout(window.startTour, 500);
        });
    }
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
