<?php
// =============================================================
// OrtoFin — Histórico mês a mês
// Variáveis: $months (mais antigo primeiro), $tableRows (mais recente
// primeiro), $years, $year (null = tudo), $openingBalance (null = sem
// saldo anterior), $displayCurrency, $rate, $totalIncome, $totalExpense,
// $totalSaldo, $finalAccumulated, $firstLabel, $currentMonth.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$cur    = $displayCurrency;
$signed = fn(float $v): string => ($v > 0 ? '+' : '') . money($v, $cur);
$negCls = fn(float $v): string => $v < 0 ? ' neg' : '';
$curUrl = fn(string $c): string => APP_URL . '/currency?currency=' . $c . '&redirect='
    . rawurlencode('/history' . ($year !== null ? '?year=' . $year : ''));
$accHtml = '<strong class="num' . $negCls($finalAccumulated) . '">' . e(money($finalAccumulated, $cur)) . '</strong>';
$period  = $year !== null ? __t('mhist.in_year', ['year' => $year]) : __t('mhist.since', ['month' => $firstLabel]);
?>

<header class="ph">
  <div>
    <h1><?= e(__t('mhist.title')) ?></h1>
    <p class="lead">
      <?php if (!$months): ?>
        <?= e(__t('mhist.lead_empty')) ?>
      <?php elseif ($year !== null): ?>
        <?= __t('mhist.lead_year', ['year' => $year, 'net' => '<span class="num' . $negCls($totalSaldo) . '">' . e($signed($totalSaldo)) . '</span>', 'amount' => $accHtml]) ?>
      <?php else: ?>
        <?= __t('mhist.lead', ['month' => e($firstLabel), 'amount' => $accHtml]) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
  </div>
</header>

<?php if (!$months): ?>
  <section class="card pad">
    <div class="empty">
      <p><?= e(__t('mhist.empty')) ?></p>
      <p class="row" style="margin-top:12px">
        <a class="bs" href="<?= APP_URL ?>/incomes"><?= e(__t('mhist.empty_income')) ?></a>
        <a class="bs" href="<?= APP_URL ?>/expenses"><?= e(__t('mhist.empty_expense')) ?></a>
      </p>
    </div>
  </section>
<?php else: ?>

  <div class="between">
    <nav class="seg" aria-label="<?= e(__t('mhist.period_label')) ?>">
      <a class="bs bsm<?= $year === null ? ' bsel' : '' ?>" href="<?= APP_URL ?>/history"<?= $year === null ? ' aria-current="true"' : '' ?>><?= e(__t('mhist.all')) ?></a>
      <?php foreach ($years as $y): ?>
        <a class="bs bsm<?= $year === $y ? ' bsel' : '' ?>" href="<?= APP_URL ?>/history?year=<?= $y ?>"<?= $year === $y ? ' aria-current="true"' : '' ?>><?= $y ?></a>
      <?php endforeach; ?>
    </nav>
    <nav class="seg" aria-label="<?= e(__t('display.currency')) ?>">
      <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $c): ?>
        <a class="bs bsm<?= $cur === $c ? ' bsel' : '' ?>" href="<?= e($curUrl($c)) ?>"<?= $cur === $c ? ' aria-current="true"' : '' ?>><?= $c ?></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <section class="card kpis num" aria-label="<?= e(__t('mhist.title')) ?>">
    <div>
      <p class="k"><?= e(__t('mhist.income')) ?></p>
      <p class="v"><?= e(money($totalIncome, $cur)) ?></p>
      <p class="d"><?= e($period) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('mhist.expense')) ?></p>
      <p class="v"><?= e(money($totalExpense, $cur)) ?></p>
      <p class="d"><?= e($period) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('mhist.net_period')) ?></p>
      <p class="v<?= $negCls($totalSaldo) ?>"><?= e($signed($totalSaldo)) ?></p>
      <p class="d"><?= e($period) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('mhist.accumulated')) ?></p>
      <p class="v<?= $negCls($finalAccumulated) ?>"><?= e(money($finalAccumulated, $cur)) ?></p>
      <p class="d"><?= e(__t('mhist.accumulated_hint')) ?></p>
    </div>
  </section>

  <section class="card pad" aria-labelledby="ch-h">
    <h2 id="ch-h"><?= e(__t('mhist.chart_title')) ?></h2>
    <p class="sub"><?= e(__t('mhist.chart_hint', ['currency' => $cur])) ?></p>
    <div class="chart-box"><canvas id="historyChart" role="img" aria-label="<?= e(__t('mhist.chart_title')) ?>"></canvas></div>
  </section>

  <section class="card pad" aria-labelledby="fl-h">
    <h2 id="fl-h"><?= e(__t('mhist.table_title')) ?></h2>
    <p class="sub"><?= e(__t('mhist.basis')) ?>
      <?php if (!empty($rate['rate_date'])): ?> <?= e(__t('mhist.rate_note', ['date' => date_fmt($rate['rate_date'])])) ?><?php endif; ?></p>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('mhist.month')) ?></th>
            <th scope="col" class="r"><?= e(__t('mhist.income')) ?></th>
            <th scope="col" class="r"><?= e(__t('mhist.expense')) ?></th>
            <th scope="col" class="r"><?= e(__t('mhist.net_month')) ?></th>
            <th scope="col" class="r"><?= e(__t('mhist.accumulated')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tableRows as $row): ?>
            <?php $stmUrl = APP_URL . '/statement?' . http_build_query(['year' => (int)substr($row['month'], 0, 4), 'month' => (int)substr($row['month'], 5, 2)]); ?>
            <tr>
              <td class="c-main"><a href="<?= e($stmUrl) ?>" title="<?= e(__t('mhist.open_statement', ['month' => $row['label']])) ?>"><?= e($row['label']) ?></a>
                <?php if ($row['month'] === $currentMonth): ?><span class="sub"><?= e(__t('mhist.until_today')) ?></span><?php endif; ?></td>
              <td class="r c-meta" data-k="<?= e(__t('mhist.income')) ?>"><?= e(money($row['income'], $cur)) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('mhist.expense')) ?>"><?= e(money($row['expense'], $cur)) ?></td>
              <td class="r c-meta<?= $negCls($row['saldo']) ?>" data-k="<?= e(__t('mhist.net_month')) ?>"><?= e($signed($row['saldo'])) ?></td>
              <td class="r c-amt strong<?= $negCls($row['accumulated']) ?>"><?= e(money($row['accumulated'], $cur)) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($openingBalance !== null): ?>
            <tr class="opening">
              <td class="c-main"><?= e(__t('mhist.opening')) ?>
                <span class="sub"><?= e(__t('mhist.opening_hint', ['year' => $year - 1])) ?></span></td>
              <td class="r c-hide">—</td>
              <td class="r c-hide">—</td>
              <td class="r c-hide">—</td>
              <td class="r c-amt<?= $negCls($openingBalance) ?>"><?= e(money($openingBalance, $cur)) ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <td class="c-main"><?= e(__t('mhist.total')) ?></td>
            <td class="r c-meta" data-k="<?= e(__t('mhist.income')) ?>"><?= e(money($totalIncome, $cur)) ?></td>
            <td class="r c-meta" data-k="<?= e(__t('mhist.expense')) ?>"><?= e(money($totalExpense, $cur)) ?></td>
            <td class="r c-meta<?= $negCls($totalSaldo) ?>" data-k="<?= e(__t('mhist.net_period')) ?>"><?= e($signed($totalSaldo)) ?></td>
            <td class="r c-amt<?= $negCls($finalAccumulated) ?>"><?= e(money($finalAccumulated, $cur)) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>

  <?php
  $flowChart = [
      'id'          => 'historyChart',
      'labels'      => array_column($months, 'label'),
      'income'      => array_column($months, 'income'),
      'expense'     => array_column($months, 'expense'),
      'accumulated' => array_column($months, 'accumulated'),
      'axis_line'   => __t('mhist.axis_acc', ['currency' => $cur]),
      'currency'    => $cur,
  ];
require ROOT_PATH . '/views/partials/flow_chart.php';
?>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
