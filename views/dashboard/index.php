<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
$fmtCur = fn(float $v): string =>
    number_format($v, 2, ',', '.') . ' <span class="text-muted fs-6">' . e($displayCurrency) . '</span>';

/**
 * Renderiza o breakdown por moeda original em letras menores.
 * Retorna string vazia quando não há dados úteis (lista vazia, tudo zero,
 * ou moeda única igual à display — caso em que o total acima já basta).
 */
$fmtBreakdown = function (array $byCurrency) use ($displayCurrency): string {
    $byCurrency = array_filter($byCurrency, fn($v) => abs((float)$v) > 0.0049);
    if (empty($byCurrency)) {
        return '';
    }
    if (count($byCurrency) === 1 && array_key_first($byCurrency) === $displayCurrency) {
        return '';
    }
    $out   = '';
    $first = true;
    foreach ($byCurrency as $cur => $val) {
        $val = (float)$val;
        $curEscaped = e((string)$cur);
        if ($first) {
            $out .= number_format($val, 2, ',', '.') . ' ' . $curEscaped;
            $first = false;
        } elseif ($val >= 0) {
            $out .= ' + ' . number_format($val, 2, ',', '.') . ' ' . $curEscaped;
        } else {
            $out .= ' − ' . number_format(-$val, 2, ',', '.') . ' ' . $curEscaped;
        }
    }
    return '<div class="text-muted" style="font-size:.7rem">' . $out . '</div>';
};

// Toggle "valores de hoje": preserva os filtros dos painéis (cat_/chart_) e
// adiciona/remove o parâmetro `today`. Alterna apenas nesta visão.
$todayMode = $todayMode ?? false;
$dashKeep  = [];
foreach (['cat_y', 'cat_m', 'chart_y', 'chart_m'] as $k) {
    if (isset($_GET[$k]) && $_GET[$k] !== '') {
        $dashKeep[$k] = (string)$_GET[$k];
    }
}
$todayToggleQuery = $dashKeep;
if (!$todayMode) {
    $todayToggleQuery['today'] = '1';
}
$todayToggleUrl = APP_URL . '/dashboard.php'
    . (!empty($todayToggleQuery) ? '?' . http_build_query($todayToggleQuery) : '');
?>

<style>
  .dash-kpi { cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
  .dash-kpi:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.1) !important; }
  .dash-kpi.is-active { box-shadow: 0 0 0 2px var(--bs-primary), 0 .5rem 1rem rgba(0,0,0,.08) !important; }
  .dash-kpi.is-active.bg-dark { box-shadow: 0 0 0 2px #ffffff, 0 .5rem 1rem rgba(0,0,0,.4) !important; }
</style>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-speedometer2 me-2 text-primary"></i><?= __t('dashboard.title') ?></h4>
    <p class="text-muted mb-0 small">
      <?= date('d \d\e F \d\e Y') ?>
      <?php if ($todayMode): ?>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">
          <i class="bi bi-calendar-check me-1"></i><?= __t('dashboard.today_badge') ?>
        </span>
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <a href="<?= e($todayToggleUrl) ?>"
       class="btn btn-sm <?= $todayMode ? 'btn-primary' : 'btn-outline-primary' ?>"
       title="<?= e(__t($todayMode ? 'dashboard.show_month' : 'dashboard.show_today')) ?>">
      <i class="bi bi-calendar-check me-1"></i><?= __t($todayMode ? 'dashboard.show_month' : 'dashboard.show_today') ?>
    </a>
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
    <div class="card dash-kpi h-100 border-0 shadow-sm" data-context="income" role="button" tabindex="0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-success bg-opacity-10 p-3">
          <i class="bi bi-arrow-up-circle-fill text-success fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_income') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($month['income']) ?></div>
          <?= $fmtBreakdown($monthByCurrency['income']) ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card dash-kpi h-100 border-0 shadow-sm" data-context="expense" role="button" tabindex="0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-danger bg-opacity-10 p-3">
          <i class="bi bi-arrow-down-circle-fill text-danger fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_expense') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($month['expense']) ?></div>
          <?= $fmtBreakdown($monthByCurrency['expense']) ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card dash-kpi h-100 border-0 shadow-sm <?= $month['saldo'] >= 0 ? 'border-start border-4 border-success' : 'border-start border-4 border-danger' ?>" data-context="balance" role="button" tabindex="0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle p-3 <?= $month['saldo'] >= 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10' ?>">
          <i class="bi bi-wallet2 fs-3 <?= $month['saldo'] >= 0 ? 'text-success' : 'text-danger' ?>"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.month_balance') ?></div>
          <div class="fw-bold fs-5 <?= $month['saldo'] >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= $month['saldo'] >= 0 ? '+' : '' ?><?= $fmtCur($month['saldo']) ?>
          </div>
          <?= $fmtBreakdown($balanceByCurrency) ?>
        </div>
      </div>
    </div>
  </div>

  <div id="dash-accumulated-section" class="col-sm-6 col-xl-3">
    <div class="card dash-kpi h-100 border-0 shadow-sm <?= $accumulatedAed >= 0 ? 'border-start border-4 border-success' : 'border-start border-4 border-danger' ?>" data-context="accumulated" role="button" tabindex="0" title="<?= e(__t('dashboard.accumulated_hint')) ?>">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle p-3 <?= $accumulatedAed >= 0 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10' ?>">
          <i class="bi bi-clipboard2-check-fill fs-3 <?= $accumulatedAed >= 0 ? 'text-success' : 'text-danger' ?>"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.accumulated_title') ?></div>
          <div class="fw-bold fs-5 <?= $accumulatedAed >= 0 ? 'text-success' : 'text-danger' ?>">
            <?= $accumulatedAed >= 0 ? '+' : '' ?><?= $fmtCur($accumulatedAed) ?>
          </div>
          <?= $fmtBreakdown($accumulatedByCurrency) ?>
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
    <div class="card dash-kpi h-100 border-0 shadow-sm" data-context="reserves" role="button" tabindex="0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-primary bg-opacity-10 p-3">
          <i class="bi bi-piggy-bank-fill text-primary fs-3"></i>
        </div>
        <div>
          <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('dashboard.reserves') ?></div>
          <div class="fw-bold fs-5"><?= $fmtCur($reservesAed) ?></div>
          <?= $fmtBreakdown($reservesByCurrency) ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card dash-kpi h-100 border-0 shadow-sm" data-context="crypto" role="button" tabindex="0">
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
    <div class="card dash-kpi h-100 border-0 shadow-sm" data-context="assets" role="button" tabindex="0">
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
    <div class="card dash-kpi h-100 border-0 shadow-sm bg-dark text-white is-active" data-context="patrimony" role="button" tabindex="0">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="flex-shrink-0 rounded-circle bg-white bg-opacity-10 p-3">
          <i class="bi bi-bank2 text-white fs-3"></i>
        </div>
        <div>
          <div class="text-white-50 small text-uppercase fw-semibold mb-1"><?= __t('dashboard.total') ?></div>
          <div class="fw-bold fs-5"><?= number_format($patrimonio, 2, ',', '.') ?> <?= e($displayCurrency) ?></div>
          <div class="text-white-50 small"><?= __t('dashboard.total_hint') ?></div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     LINHA 3 — Card dinâmico (esquerda) + Receitas/despesas por pessoa (direita)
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

// Composição do patrimônio (default do card dinâmico)
$patrimonyLabels = [
    __t('dashboard.reserves'),
    __t('dashboard.crypto'),
    __t('dashboard.assets'),
    __t('dashboard.accumulated_title'),
];
$patrimonyDisplay = [
    (float)$reservesAed,
    (float)$cryptoAed,
    (float)$assetsAed,
    (float)$accumulatedAed,
];
$patrimonyColors = ['#0d6efd', '#ffc107', '#0dcaf0', '#198754'];

// Despesas por categoria: reutilizamos $expensesByCategory; quando o usuário troca o
// filtro do card "Despesas por categoria" lá embaixo, o gráfico contextual de despesas
// passa a refletir o mesmo mês — comportamento intencional pra manter os dois sincronizados.

// ── Contextos disponíveis no card dinâmico (chave = data-context dos KPIs) ──
$expensesCategoryRows = [];
foreach ($expensesByCategory as $catCode => $aed) {
    $catLabel = $catCode === ''
        ? __t('expense.cat.uncategorized')
        : __t($categories[$catCode] ?? $catCode);
    $expensesCategoryRows[] = ['label' => $catLabel, 'value' => round((float)$aed, 2)];
}

$patrimonyRows = [];
foreach ($patrimonyLabels as $i => $label) {
    $patrimonyRows[] = [
        'label' => $label,
        'value' => $patrimonyDisplay[$i],
        'color' => $patrimonyColors[$i],
    ];
}

$dashContexts = [
    'income' => [
        'title' => __t('dashboard.context.income'),
        'icon'  => 'bi-arrow-up-circle text-success',
        'type'  => 'doughnut',
        'rows'  => array_map(
            fn($lbl, $val) => ['label' => $lbl, 'value' => (float)$val],
            $incomePersonLabels, $incomePersonValues
        ),
    ],
    'expense' => [
        'title' => __t('dashboard.context.expense'),
        'icon'  => 'bi-arrow-down-circle text-danger',
        'type'  => 'doughnut',
        'rows'  => $expensesCategoryRows,
    ],
    'balance' => [
        'title'   => __t('dashboard.context.balance'),
        'icon'    => 'bi-wallet2 text-primary',
        'type'    => 'bar',
        'income'  => (float)$month['income'],
        'expense' => (float)$month['expense'],
    ],
    'accumulated' => [
        'title'      => __t('dashboard.context.accumulated'),
        'icon'       => 'bi-clipboard2-check text-primary',
        'type'       => 'waterfall',
        'previous'   => round((float)$accumulatedAed - (float)$month['saldo'], 2),
        'current'    => (float)$month['saldo'],
        'cumulative' => (float)$accumulatedAed,
        'labels'     => [
            __t('dashboard.waterfall.previous'),
            __t('dashboard.waterfall.month'),
            __t('dashboard.waterfall.total'),
        ],
    ],
    'reserves' => [
        'title' => __t('dashboard.context.reserves'),
        'icon'  => 'bi-piggy-bank-fill text-primary',
        'type'  => 'doughnut',
        'rows'  => array_map(fn($r) => ['label' => $r['label'], 'value' => $r['aed']], $reservesByItem),
    ],
    'crypto' => [
        'title' => __t('dashboard.context.crypto'),
        'icon'  => 'bi-coin text-warning',
        'type'  => 'doughnut',
        'rows'  => array_map(fn($r) => ['label' => $r['label'], 'value' => $r['aed']], $cryptosByCoin),
    ],
    'assets' => [
        'title' => __t('dashboard.context.assets'),
        'icon'  => 'bi-building text-info',
        'type'  => 'doughnut',
        'rows'  => array_map(fn($r) => ['label' => $r['label'], 'value' => $r['aed']], $assetsByItem),
    ],
    'patrimony' => [
        'title' => __t('dashboard.patrimony_chart_title'),
        'icon'  => 'bi-pie-chart text-primary',
        'type'  => 'doughnut',
        'rows'  => $patrimonyRows,
    ],
];
?>
<div class="row g-3 mb-3">

  <div class="col-lg-6 col-md-12">
    <div id="dash-context-card" class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold d-flex align-items-center gap-2">
        <i id="contextIcon" class="bi bi-pie-chart text-primary"></i>
        <span id="contextTitle"><?= __t('dashboard.patrimony_chart_title') ?></span>
      </div>
      <div class="card-body">
        <div id="contextChartWrap" style="position:relative; height:180px;">
          <canvas id="contextChart"></canvas>
        </div>
        <div id="contextEmpty" class="text-muted small text-center py-4 d-none">
          <i class="bi bi-inbox fs-4 d-block mb-1"></i>
          <span><?= __t('dashboard.context.empty') ?></span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 mt-3">
            <tbody id="contextTableBody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6 col-md-12">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-transparent fw-semibold">
        <i class="bi bi-people me-2 text-primary"></i><?= __t('dashboard.persons_title') ?>
      </div>
      <div class="card-body">
        <?php if (!$hasPersonData): ?>
          <div class="text-muted small text-center py-4">
            <i class="bi bi-inbox fs-4 d-block mb-1"></i>
            <?= __t('dashboard.persons_empty') ?>
          </div>
        <?php else: ?>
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
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<!-- ================================================================
     LINHA 4 — Budget do Mês (só exibe se houver orçamentos)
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
          <?php if ($todayMode): ?>
            <input type="hidden" name="today" value="1">
          <?php endif; ?>
          <?php if (isset($_GET['chart_y'])): ?>
            <input type="hidden" name="chart_y" value="<?= (int)$_GET['chart_y'] ?>">
          <?php endif; ?>
          <?php if (isset($_GET['chart_m'])): ?>
            <input type="hidden" name="chart_m" value="<?= (int)$_GET['chart_m'] ?>">
          <?php endif; ?>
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
      <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center gap-2">
        <span class="text-truncate">
          <i class="bi bi-bar-chart-line me-2"></i><?= __t('dashboard.chart_title') ?>
        </span>
        <form method="get" action="<?= APP_URL ?>/dashboard.php" class="d-flex gap-1 flex-shrink-0">
          <?php if ($todayMode): ?>
            <input type="hidden" name="today" value="1">
          <?php endif; ?>
          <?php if (isset($_GET['cat_y'])): ?>
            <input type="hidden" name="cat_y" value="<?= (int)$_GET['cat_y'] ?>">
          <?php endif; ?>
          <?php if (isset($_GET['cat_m'])): ?>
            <input type="hidden" name="cat_m" value="<?= (int)$_GET['cat_m'] ?>">
          <?php endif; ?>
          <select name="chart_m" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('dashboard.filter_month')) ?>">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= $m === $chartSelectedMonth ? 'selected' : '' ?>>
                <?= __t('month.short.' . $m) ?>
              </option>
            <?php endfor; ?>
          </select>
          <select name="chart_y" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('dashboard.filter_year')) ?>">
            <?php
              $chartYears = [];
              foreach ($chartAvailableMonths as $opt) { $chartYears[$opt['year']] = true; }
              krsort($chartYears);
            ?>
            <?php foreach (array_keys($chartYears) as $y): ?>
              <option value="<?= $y ?>" <?= $y === $chartSelectedYear ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="card-body">
        <canvas id="monthChart" height="120"></canvas>
      </div>
    </div>
  </div>

</div>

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
            labels: ['<?= addslashes(__t('month.short.' . $chartSelectedMonth) . '/' . $chartSelectedYear) ?>'],
            datasets: [
                {
                    label: '<?= addslashes(__t('projection.chart_income')) ?>',
                    data: [<?= $chartMonth['income'] ?>],
                    backgroundColor: 'rgba(25, 135, 84, 0.7)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                },
                {
                    label: '<?= addslashes(__t('projection.chart_expense')) ?>',
                    data: [<?= $chartMonth['expense'] ?>],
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

<script>
(function () {
    const contexts = <?= json_encode($dashContexts, JSON_UNESCAPED_UNICODE) ?>;
    const displayCurrency = '<?= addslashes($displayCurrency) ?>';
    const monthLabel = '<?= addslashes(date('M/Y')) ?>';
    const labelIncome  = '<?= addslashes(__t('projection.chart_income')) ?>';
    const labelExpense = '<?= addslashes(__t('projection.chart_expense')) ?>';
    const labelTotal   = '<?= addslashes(__t('dashboard.total')) ?>';
    const palette = [
        '#0d6efd','#ffc107','#0dcaf0','#198754','#dc3545',
        '#6f42c1','#fd7e14','#20c997','#d63384','#6c757d'
    ];
    const fmtNum = v => new Intl.NumberFormat('pt-BR', {minimumFractionDigits: 2}).format(v);
    const fmtCur = v => fmtNum(v) + ' ' + displayCurrency;

    const titleEl = document.getElementById('contextTitle');
    const iconEl  = document.getElementById('contextIcon');
    const wrapEl  = document.getElementById('contextChartWrap');
    const emptyEl = document.getElementById('contextEmpty');
    const tbodyEl = document.getElementById('contextTableBody');
    let chartInstance = null;

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function destroyChart() {
        if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
    }

    function renderTable(rows, colors) {
        if (!rows || !rows.length) { tbodyEl.innerHTML = ''; return; }
        const positiveTotal = rows.reduce((s, r) => s + Math.max(0, Number(r.value) || 0), 0);
        const total = rows.reduce((s, r) => s + (Number(r.value) || 0), 0);
        let html = '';
        rows.forEach((r, i) => {
            const v = Number(r.value) || 0;
            const pct = positiveTotal > 0 && v > 0 ? ((v / positiveTotal) * 100).toFixed(1).replace('.', ',') : null;
            const cls = v < 0 ? 'text-danger' : '';
            const dot = colors[i] || palette[i % palette.length];
            html += '<tr><td class="ps-2 py-1">'
                  +   '<span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:' + dot + '"></span>'
                  +   '<span class="fw-semibold small">' + escapeHtml(r.label) + '</span>'
                  + '</td>'
                  + '<td class="text-end pe-2 py-1">'
                  +   '<span class="fw-bold small ' + cls + '">' + fmtNum(v) + '</span>'
                  +   ' <span class="text-muted" style="font-size:.7rem">' + displayCurrency + '</span>'
                  +   (pct ? ' <span class="text-muted ms-2" style="font-size:.7rem">(' + pct + '%)</span>' : '')
                  + '</td></tr>';
        });
        html += '<tr class="table-light">'
              +   '<td class="ps-2 py-1 fw-semibold text-uppercase text-muted" style="font-size:.7rem">' + labelTotal + '</td>'
              +   '<td class="text-end pe-2 py-1 fw-bold small ' + (total < 0 ? 'text-danger' : '') + '">'
              +     fmtNum(total) + ' <span class="text-muted fw-normal" style="font-size:.7rem">' + displayCurrency + '</span>'
              +   '</td>'
              + '</tr>';
        tbodyEl.innerHTML = html;
    }

    function buildBar(income, expense) {
        return new Chart(document.getElementById('contextChart'), {
            type: 'bar',
            data: {
                labels: [monthLabel],
                datasets: [
                    { label: labelIncome,  data: [income],  backgroundColor: 'rgba(25,135,84,.7)',  borderColor: 'rgba(25,135,84,1)',  borderWidth: 1, borderRadius: 6 },
                    { label: labelExpense, data: [expense], backgroundColor: 'rgba(220,53,69,.7)', borderColor: 'rgba(220,53,69,1)', borderWidth: 1, borderRadius: 6 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } },
                    tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmtCur(c.parsed.y) } }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: v => new Intl.NumberFormat('pt-BR', {notation: 'compact'}).format(v) + ' ' + displayCurrency }
                    }
                }
            }
        });
    }

    function buildDoughnut(rows, colors) {
        const labels = rows.map(r => r.label);
        const values = rows.map(r => Math.max(0, Number(r.value) || 0));
        return new Chart(document.getElementById('contextChart'), {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 1 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } },
                    tooltip: { callbacks: { label: c => c.label + ': ' + fmtCur(c.parsed) } }
                }
            }
        });
    }

    function buildWaterfall(ctxData) {
        // 3 barras: anterior (0→prev), mês (floating prev→prev+cur), acumulado (0→cum).
        const prev = Number(ctxData.previous) || 0;
        const cur  = Number(ctxData.current)  || 0;
        const cum  = Number(ctxData.cumulative) || 0;
        const colorPrev  = '#6c757d';
        const colorMonth = cur >= 0 ? 'rgba(25,135,84,.8)' : 'rgba(220,53,69,.8)';
        const colorCum   = cum >= 0 ? '#0d6efd' : '#dc3545';
        return new Chart(document.getElementById('contextChart'), {
            type: 'bar',
            data: {
                labels: ctxData.labels,
                datasets: [{
                    data: [prev, [prev, prev + cur], cum],
                    backgroundColor: [colorPrev, colorMonth, colorCum],
                    borderWidth: 0,
                    borderRadius: 4,
                    barPercentage: 0.7,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: c => {
                                const raw = c.raw;
                                const v = Array.isArray(raw) ? (raw[1] - raw[0]) : raw;
                                return c.label + ': ' + fmtCur(v);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: { callback: v => new Intl.NumberFormat('pt-BR', {notation: 'compact'}).format(v) + ' ' + displayCurrency }
                    }
                }
            }
        });
    }

    function renderWaterfallTable(ctxData) {
        const rows = [
            { label: ctxData.labels[0], value: Number(ctxData.previous)   || 0, color: '#6c757d' },
            { label: ctxData.labels[1], value: Number(ctxData.current)    || 0, color: (Number(ctxData.current) || 0) >= 0 ? '#198754' : '#dc3545' },
            { label: ctxData.labels[2], value: Number(ctxData.cumulative) || 0, color: (Number(ctxData.cumulative) || 0) >= 0 ? '#0d6efd' : '#dc3545' },
        ];
        let html = '';
        rows.forEach(r => {
            const v = r.value;
            const cls = v < 0 ? 'text-danger' : '';
            html += '<tr><td class="ps-2 py-1">'
                  +   '<span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:' + r.color + '"></span>'
                  +   '<span class="fw-semibold small">' + escapeHtml(r.label) + '</span>'
                  + '</td>'
                  + '<td class="text-end pe-2 py-1">'
                  +   '<span class="fw-bold small ' + cls + '">' + fmtNum(v) + '</span>'
                  +   ' <span class="text-muted" style="font-size:.7rem">' + displayCurrency + '</span>'
                  + '</td></tr>';
        });
        tbodyEl.innerHTML = html;
    }

    function render(key) {
        const ctx = contexts[key];
        if (!ctx) return;
        titleEl.textContent = ctx.title;
        iconEl.className = 'bi ' + ctx.icon;
        destroyChart();

        if (ctx.type === 'bar') {
            wrapEl.classList.remove('d-none');
            emptyEl.classList.add('d-none');
            chartInstance = buildBar(Number(ctx.income) || 0, Number(ctx.expense) || 0);
            tbodyEl.innerHTML = '';
            return;
        }

        if (ctx.type === 'waterfall') {
            wrapEl.classList.remove('d-none');
            emptyEl.classList.add('d-none');
            chartInstance = buildWaterfall(ctx);
            renderWaterfallTable(ctx);
            return;
        }

        const rows = ctx.rows || [];
        const positiveSum = rows.reduce((s, r) => s + Math.max(0, Number(r.value) || 0), 0);
        if (!rows.length || positiveSum <= 0) {
            wrapEl.classList.add('d-none');
            emptyEl.classList.remove('d-none');
            tbodyEl.innerHTML = '';
            return;
        }
        wrapEl.classList.remove('d-none');
        emptyEl.classList.add('d-none');
        const explicit = rows.every(r => r.color);
        const colors = explicit ? rows.map(r => r.color) : rows.map((_, i) => palette[i % palette.length]);
        chartInstance = buildDoughnut(rows, colors);
        renderTable(rows, colors);
    }

    document.querySelectorAll('.dash-kpi').forEach(el => {
        const trigger = () => {
            document.querySelectorAll('.dash-kpi.is-active').forEach(a => a.classList.remove('is-active'));
            el.classList.add('is-active');
            render(el.dataset.context);
        };
        el.addEventListener('click', trigger);
        el.addEventListener('keydown', ev => {
            if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); trigger(); }
        });
    });

    render('patrimony');
})();
</script>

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
    ['element' => '#nav-audit',             'title' => __t('onboarding.step_audit_title'),      'intro' => __t('onboarding.step_audit_body')],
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
