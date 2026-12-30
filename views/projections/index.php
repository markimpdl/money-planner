<?php
// =============================================================
// OrtoFin — Projeções
// Variáveis: $isPremium, $months, $projection, $openingBalance,
// $displayCurrency, $rate, $totalIncome, $totalExpense, $totalSaldo,
// $finalAccumulated, $patrimonioFinal, $lowRow, $wReserves, $wBtc,
// $wAssets, $chartLabels, $chartAccumulated, $hasYieldReserves,
// $premiumPlan, $inviteTitle, $inviteText.
// Grátis: 12 meses completos; 24 e 36 meses são Premium (advanced_projections).
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$cur     = $displayCurrency;
$signed  = fn(float $v): string => ($v > 0 ? '+' : '') . money($v, $cur);
$negCls  = fn(float $v): string => $v < 0 ? ' neg' : '';
$curUrl  = fn(string $c): string => APP_URL . '/currency?currency=' . $c . '&redirect='
    . rawurlencode('/projections' . ($months !== 12 ? '?months=' . $months : ''));
?>

<header class="ph">
  <div>
    <h1><?= e(__t('projection.page_title')) ?></h1>
    <p class="lead">
        <?= __t('projection.lead', [
            'months' => $months,
            'amount' => '<strong class="num' . $negCls($finalAccumulated) . '">' . e(money($finalAccumulated, $cur)) . '</strong>',
        ]) ?>
        <?php if ($lowRow && $lowRow['accumulated'] < $openingBalance): ?>
          <?= __t('projection.lead_low', [
              'month'  => e($lowRow['label']),
              'amount' => '<span class="num' . $negCls($lowRow['accumulated']) . '">' . e(money($lowRow['accumulated'], $cur)) . '</span>',
          ]) ?>
        <?php endif; ?>
    </p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
  </div>
</header>


  <div class="between">
    <nav class="seg" aria-label="<?= e(__t('projection.period_label')) ?>">
      <?php foreach ([12, 24, 36] as $p): ?>
        <?php if (!$isPremium && $p > 12): ?>
          <a class="bs bsm" href="<?= APP_URL ?>/plans" title="<?= e(__t('feature.upgrade_required')) ?>"><?= e(__t('projection.period', ['months' => $p])) ?> <span class="prem" style="margin-left:6px"><?= e(__t('plan.premium_name')) ?></span></a>
        <?php else: ?>
          <a class="bs bsm<?= $months === $p ? ' bsel' : '' ?>" href="<?= APP_URL ?>/projections?months=<?= $p ?>"<?= $months === $p ? ' aria-current="true"' : '' ?>><?= e(__t('projection.period', ['months' => $p])) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
      <nav class="seg" aria-label="<?= e(__t('display.currency')) ?>">
      <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $c): ?>
        <a class="bs bsm<?= $cur === $c ? ' bsel' : '' ?>" href="<?= e($curUrl($c)) ?>"<?= $cur === $c ? ' aria-current="true"' : '' ?>><?= $c ?></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <section class="card kpis num" aria-label="<?= e(__t('projection.page_title')) ?>">
    <div>
      <p class="k"><?= e(__t('projection.k_in')) ?></p>
      <p class="v"><?= e(money($totalIncome, $cur)) ?></p>
      <p class="d"><?= e(__t('projection.k_months', ['months' => $months])) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('projection.k_out')) ?></p>
      <p class="v"><?= e(money($totalExpense, $cur)) ?></p>
      <p class="d"><?= e(__t('projection.k_months', ['months' => $months])) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('projection.k_acc')) ?></p>
      <p class="v<?= $negCls($finalAccumulated) ?>"><?= e(money($finalAccumulated, $cur)) ?></p>
      <p class="d"><?= e(__t('projection.k_end', ['months' => $months])) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('projection.k_wealth')) ?></p>
      <p class="v<?= $negCls($patrimonioFinal) ?>"><?= e(money($patrimonioFinal, $cur)) ?></p>
      <p class="d"><?= e(__t('projection.k_wealth_hint')) ?></p>
    </div>
  </section>

  <section class="card pad" aria-labelledby="ch-h">
    <h2 id="ch-h"><?= e(__t('projection.chart_title')) ?></h2>
    <p class="sub"><?= e(__t('projection.chart_hint', ['currency' => $cur])) ?>
      <?php if ($rate): ?> <?= e(__t('projection.rate_of', ['date' => date_fmt($rate['rate_date'])])) ?>.<?php endif; ?></p>
    <div class="chart-box"><canvas id="projectionChart" role="img" aria-label="<?= e(__t('projection.chart_title')) ?>"></canvas></div>
  </section>

  <section class="card pad" aria-labelledby="fl-h">
    <h2 id="fl-h"><?= e(__t('projection.table_flow')) ?></h2>
    <p class="sub"><?= e(__t('projection.basis')) ?></p>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('projection.col_month')) ?></th>
            <th scope="col" class="r"><?= e(__t('projection.col_in')) ?></th>
            <th scope="col" class="r"><?= e(__t('projection.col_out')) ?></th>
            <th scope="col" class="r"><?= e(__t('projection.col_net')) ?></th>
            <th scope="col" class="r"><?= e(__t('projection.col_acc')) ?></th>
          </tr>
        </thead>
        <tbody>
          <tr class="opening">
            <td class="c-main"><?= e(__t('projection.opening_balance')) ?>
              <span class="sub"><?= e(__t('projection.opening_hint')) ?></span></td>
            <td class="r c-hide">—</td>
            <td class="r c-hide">—</td>
            <td class="r c-hide">—</td>
            <td class="r c-amt<?= $negCls($openingBalance) ?>"><?= e(money($openingBalance, $cur)) ?></td>
          </tr>
          <?php foreach ($projection as $row): ?>
            <tr>
              <td class="c-main"><?= e($row['label']) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('projection.col_in')) ?>"><?= e(money($row['income'], $cur)) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('projection.col_out')) ?>"><?= e(money($row['expense'], $cur)) ?></td>
              <td class="r c-meta<?= $negCls($row['saldo']) ?>" data-k="<?= e(__t('projection.col_net')) ?>"><?= e($signed($row['saldo'])) ?></td>
              <td class="r c-amt strong<?= $negCls($row['accumulated']) ?>"><?= e(money($row['accumulated'], $cur)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td class="c-main"><?= e(__t('projection.total')) ?></td>
            <td class="r c-meta" data-k="<?= e(__t('projection.col_in')) ?>"><?= e(money($totalIncome, $cur)) ?></td>
            <td class="r c-meta" data-k="<?= e(__t('projection.col_out')) ?>"><?= e(money($totalExpense, $cur)) ?></td>
            <td class="r c-meta<?= $negCls($totalSaldo) ?>" data-k="<?= e(__t('projection.col_net')) ?>"><?= e($signed($totalSaldo)) ?></td>
            <td class="r c-amt<?= $negCls($finalAccumulated) ?>"><?= e(money($finalAccumulated, $cur)) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </section>

  <section class="card pad" aria-labelledby="w-h">
    <h2 id="w-h"><?= e(__t('projection.wealth_now')) ?></h2>
    <p class="sub"><?= e(__t('projection.wealth_hint')) ?></p>
    <?php if ($hasYieldReserves): ?>
      <p class="notice small" style="margin-bottom:12px"><?= e(__t('yield.disclaimer')) ?></p>
    <?php endif; ?>
    <div class="kv"><span><?= e(__t('projection.w_reserves')) ?></span><span><?= e(money($wReserves, $cur)) ?></span></div>
    <div class="kv"><span><?= e(__t('projection.w_crypto')) ?></span><span><?= e(money($wBtc, $cur)) ?></span></div>
    <div class="kv"><span><?= e(__t('projection.w_assets')) ?></span><span><?= e(money($wAssets, $cur)) ?></span></div>
  </section>

  <?php
  $flowChart = [
      'id'     => 'projectionChart',
      'labels' => $chartLabels,
      'income' => $chartIncomes, 'expense' => $chartExpenses,
      'accumulated' => $chartAccumulated, 'total' => $chartTotal,
      'axis_line' => __t('projection.chart_y2', ['currency' => $cur]),
      'currency'  => $cur,
  ];
  require ROOT_PATH . '/views/partials/flow_chart.php';
  ?>

<?php if (!$isPremium) { require ROOT_PATH . '/views/partials/premium_invite.php'; } ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
