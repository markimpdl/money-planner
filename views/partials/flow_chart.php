<?php
// =============================================================
// OrtoFin — Gráfico de fluxo mensal (Projeções e Histórico)
// Espera $flowChart: id (do canvas), labels, income, expense,
// accumulated, axis_line, currency e, opcional, total (patrimônio).
// =============================================================
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <script>
  (function () {
    var el = document.getElementById(<?= json_encode($flowChart['id'], $jsonFlags) ?>);
    if (!el || !window.Chart) return;
    var labels = <?= json_encode($flowChart['labels'], $jsonFlags) ?>;
    var inc   = <?= json_encode($flowChart['income']) ?>;
    var exp   = <?= json_encode($flowChart['expense']) ?>;
    var acc   = <?= json_encode($flowChart['accumulated']) ?>;
    var tot   = <?= json_encode($flowChart['total'] ?? null) ?>;
    var names = <?= json_encode([
        __t('projection.chart_income'), __t('projection.chart_expense'),
        __t('projection.chart_accum'), __t('projection.chart_total'),
    ], $jsonFlags) ?>;
    var axes  = <?= json_encode([
        __t('projection.chart_y1', ['currency' => $flowChart['currency']]), $flowChart['axis_line'],
    ], $jsonFlags) ?>;
    var locale = <?= json_encode(($_SESSION['lang'] ?? DEFAULT_LANGUAGE) === 'en' ? 'en-US' : 'pt-BR') ?>;
    var cur    = <?= json_encode(currency_symbol($flowChart['currency']), $jsonFlags) ?>;
    var nf     = new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var cf     = new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 });
    var pts    = labels.length > 24 ? 0 : 3;
    function v(n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); }
    function money(y) { return (y < 0 ? '-' : '') + cur + ' ' + nf.format(Math.abs(y)); }

    // Barras (receitas/despesas do mês) no eixo da esquerda; linhas
    // (acumulado e, se houver, patrimônio) no da direita, que tem outra ordem de grandeza.
    var chart = new Chart(el, {
      data: { labels: labels, datasets: [
        { type: 'bar',  label: names[0], data: inc, yAxisID: 'yBar', order: 3, borderRadius: 3, maxBarThickness: 18 },
        { type: 'bar',  label: names[1], data: exp, yAxisID: 'yBar', order: 4, borderRadius: 3, maxBarThickness: 18 },
        { type: 'line', label: names[2], data: acc, yAxisID: 'yLine', order: 1, borderWidth: 2.5, tension: 0.25, pointRadius: pts, pointHoverRadius: 5 }
      ].concat(tot ? [
        { type: 'line', label: names[3], data: tot, yAxisID: 'yLine', order: 2, borderWidth: 2, borderDash: [6, 4], tension: 0.25, pointRadius: 0, pointHoverRadius: 5 }
      ] : []) },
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
      if (d[3]) { d[3].borderColor = warn; d[3].backgroundColor = warn; }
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
