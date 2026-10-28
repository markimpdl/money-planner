<?php
// =============================================================
// OrtoFin — Projeções
// Variáveis: $isPremium, $months, $projection, $openingBalance,
// $displayCurrency, $rate, $totalIncome, $totalExpense, $totalSaldo,
// $finalAccumulated, $patrimonioFinal, $lowRow, $wReserves, $wBtc,
// $wAssets, $chartLabels, $chartAccumulated, $hasYieldReserves,
// $premiumPlan, $inviteTitle, $inviteText.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$cur     = $displayCurrency;
$signed  = fn(float $v): string => ($v > 0 ? '+' : '') . money($v, $cur);
$negCls  = fn(float $v): string => $v < 0 ? ' neg' : '';
$curUrl  = fn(string $c): string => APP_URL . '/currency?currency=' . $c . '&redirect='
    . rawurlencode('/projections' . ($isPremium && $months !== 12 ? '?months=' . $months : ''));
?>

<header class="ph">
  <div>
    <h1><?= e(__t('projection.page_title')) ?></h1>
    <p class="lead">
      <?php if (!$isPremium): ?>
        <?= e(__t('projection.lead_free')) ?>
      <?php else: ?>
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
      <?php endif; ?>
    </p>
  </div>
  <div class="acts">
    <?php if (!$isPremium): ?>
      <nav class="seg" aria-label="<?= e(__t('display.currency')) ?>">
      <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $c): ?>
        <a class="bs bsm<?= $cur === $c ? ' bsel' : '' ?>" href="<?= e($curUrl($c)) ?>"<?= $cur === $c ? ' aria-current="true"' : '' ?>><?= $c ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?= theme_toggle() ?>
  </div>
</header>

<?php if (!$isPremium): ?>


  <section class="card pad" aria-labelledby="pv-h">
    <h2 id="pv-h"><?= e(__t('projection.preview_title')) ?></h2>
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
      </table>
    </div>
    <p class="muted small" style="margin-top:12px"><?= e(__t('projection.start_point', ['amount' => money($openingBalance, $cur)])) ?></p>
  </section>

  <?php require ROOT_PATH . '/views/partials/premium_invite.php'; ?>

<?php else: ?>

  <div class="between">
    <nav class="seg" aria-label="<?= e(__t('projection.period_label')) ?>">
      <?php foreach ([12, 24, 36] as $p): ?>
        <a class="bs bsm<?= $months === $p ? ' bsel' : '' ?>" href="<?= APP_URL ?>/projections?months=<?= $p ?>"<?= $months === $p ? ' aria-current="true"' : '' ?>><?= e(__t('projection.period', ['months' => $p])) ?></a>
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

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <script>
  (function () {
    var el = document.getElementById('projectionChart');
    if (!el || !window.Chart) return;
    var labels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var inc   = <?= json_encode($chartIncomes) ?>;
    var exp   = <?= json_encode($chartExpenses) ?>;
    var acc   = <?= json_encode($chartAccumulated) ?>;
    var tot   = <?= json_encode($chartTotal) ?>;
    var names = <?= json_encode([
        __t('projection.chart_income'), __t('projection.chart_expense'),
        __t('projection.chart_accum'), __t('projection.chart_total'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var axes  = <?= json_encode([
        __t('projection.chart_y1', ['currency' => $cur]), __t('projection.chart_y2', ['currency' => $cur]),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var locale = <?= json_encode(($_SESSION['lang'] ?? DEFAULT_LANGUAGE) === 'en' ? 'en-US' : 'pt-BR') ?>;
    var cur    = <?= json_encode(currency_symbol($cur), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var nf     = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var cf     = new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 });
    var pts    = labels.length > 24 ? 0 : 3;
    function v(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }
    function money(y) { return (y < 0 ? '-' : '') + cur + ' ' + nf.format(Math.abs(y)); }

    // Barras (receitas/despesas do mês) no eixo da esquerda; linhas
    // (acumulado/patrimônio) no da direita, que tem outra ordem de grandeza.
    var chart = new Chart(el, {
      data: { labels: labels, datasets: [
        { type: 'bar',  label: names[0], data: inc, yAxisID: 'yBar', order: 3, borderRadius: 3, maxBarThickness: 18 },
        { type: 'bar',  label: names[1], data: exp, yAxisID: 'yBar', order: 4, borderRadius: 3, maxBarThickness: 18 },
        { type: 'line', label: names[2], data: acc, yAxisID: 'yLine', order: 1, borderWidth: 2.5, tension: 0.25, pointRadius: pts, pointHoverRadius: 5 },
        { type: 'line', label: names[3], data: tot, yAxisID: 'yLine', order: 2, borderWidth: 2, borderDash: [6, 4], tension: 0.25, pointRadius: 0, pointHoverRadius: 5 }
      ] },
      options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } },
          tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.y); } } }
        },
        scales: {
          x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, font: { size: 12 } } },
          yBar: { position: 'left', beginAtZero: true, title: { display: true, text: axes[0] },
                  ticks: { font: { size: 12 }, callback: function (n) { return cf.format(n); } } },
          yLine: { position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: axes[1] },
                   ticks: { font: { size: 12 }, callback: function (n) { return cf.format(n); } } }
        }
      }
    });

    function paint() {
      var good = v('--accent'), bad = v('--bad'), ink = v('--ink'), muted = v('--muted'), line = v('--line'), card = v('--card'), warn = v('--warn');
      var d = chart.data.datasets;
      d[0].backgroundColor = good + 'b3'; d[0].borderColor = good;
      d[1].backgroundColor = bad + 'b3';  d[1].borderColor = bad;
      d[2].borderColor = ink; d[2].backgroundColor = ink; d[2].pointBackgroundColor = ink; d[2].pointBorderColor = card;
      d[3].borderColor = warn; d[3].backgroundColor = warn;
      var s = chart.options.scales;
      [s.x, s.yBar, s.yLine].forEach(function (a) { a.ticks.color = muted; a.border = { color: line }; if (a.title) a.title.color = muted; });
      s.yBar.grid = { color: function (c) { return c.tick.value === 0 ? muted : line; } };
      chart.options.plugins.legend.labels.color = ink;
      chart.options.plugins.tooltip.backgroundColor = ink;
      chart.options.plugins.tooltip.titleColor = card;
      chart.options.plugins.tooltip.bodyColor = card;
      chart.update();
    }
    paint();
    new MutationObserver(paint).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
  })();
  </script>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
