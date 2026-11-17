<?php
// =============================================================
// OrtoFin — Relatório de um membro da família (Premium)
// Variáveis: $person, $movements, $totalIn, $totalOut, $byCat,
// $history, $currency, $year, $month, $monthName, $prevUrl, $nextUrl,
// $csvUrl, $printUrl, $canExport, $printMode.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$net    = $totalIn - $totalOut;
$maxCat = $byCat ? max($byCat) : 0;
?>

<header class="ph">
  <div>
    <p class="small no-print"><a href="<?= APP_URL ?>/people"><?= e(__t('ppl.title')) ?></a></p>
    <h1><?= e(__t('ppl.report_heading', ['name' => $person['name'], 'month' => $monthName, 'year' => $year])) ?></h1>
    <p class="lead"><?= __t('ppl.report_lead', [
        'in'  => '<strong class="num pos">' . e(money($totalIn, $currency)) . '</strong>',
        'out' => '<strong class="num">' . e(money($totalOut, $currency)) . '</strong>',
    ]) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bs" href="<?= e($prevUrl) ?>"><?= e(__t('stm.prev_month')) ?></a>
    <?php if ($nextUrl): ?><a class="bs" href="<?= e($nextUrl) ?>"><?= e(__t('stm.next_month')) ?></a><?php endif; ?>
    <?php if ($canExport): ?>
      <a class="bs" href="<?= e($printUrl) ?>" data-print><?= icon('download', 16) ?>PDF</a>
      <a class="bs" href="<?= e($csvUrl) ?>"><?= icon('download', 16) ?>CSV</a>
    <?php endif; ?>
  </div>
</header>

<section class="card kpis" aria-label="<?= e(__t('ppl.report_summary')) ?>" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div><p class="k"><?= e(__t('ppl.in')) ?></p><p class="v num pos"><?= e(money($totalIn, $currency)) ?></p></div>
  <div><p class="k"><?= e(__t('ppl.out')) ?></p><p class="v num"><?= e(money($totalOut, $currency)) ?></p></div>
  <div><p class="k"><?= e(__t('ppl.report_net')) ?></p><p class="v num<?= $net < 0 ? ' neg' : '' ?>"><?= e(money($net, $currency)) ?></p></div>
</section>

<div class="grid2">
  <section class="card pad" aria-labelledby="cat-h">
    <h2 id="cat-h"><?= e(__t('ppl.report_by_cat')) ?></h2>
    <?php if (!$byCat): ?>
      <p class="empty"><?= e(__t('ppl.report_no_expense')) ?></p>
    <?php else: ?>
      <?php foreach ($byCat as $cat => $v): ?>
        <div class="kv"><span><?= e(__t('expense.cat.' . $cat)) ?>
          <span class="bar" aria-hidden="true" style="display:block;margin-top:4px;width:160px"><i style="width:<?= $maxCat > 0 ? round($v / $maxCat * 100) : 0 ?>%"></i></span></span>
          <span class="num"><?= e(money($v, $currency)) ?> <span class="muted small"><?= $totalOut > 0 ? round($v / $totalOut * 100) : 0 ?>%</span></span></div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="card pad" aria-labelledby="hist-h">
    <h2 id="hist-h"><?= e(__t('ppl.report_history')) ?></h2>
    <table class="tbl num">
      <thead><tr>
        <th scope="col"><?= e(__t('projection.col_month')) ?></th>
        <th scope="col" class="r"><?= e(__t('ppl.in')) ?></th>
        <th scope="col" class="r"><?= e(__t('ppl.out')) ?></th>
      </tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td class="c-main"><?= e($h['label']) ?></td>
            <td class="r c-meta pos" data-k="<?= e(__t('ppl.in')) ?>"><?= e(money($h['in'], $currency)) ?></td>
            <td class="r c-amt"><?= e(money($h['out'], $currency)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<section class="card list" aria-labelledby="mv-h">
  <h2 id="mv-h"><?= e(__t('ppl.report_entries')) ?></h2>
  <?php if (!$movements): ?>
    <p class="empty"><?= e(__t('ppl.report_empty')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num">
        <thead><tr>
          <th scope="col"><?= e(__t('lbl.date')) ?></th>
          <th scope="col"><?= e(__t('lbl.description')) ?></th>
          <th scope="col"><?= e(__t('csv.category')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
        </tr></thead>
        <tbody>
          <?php foreach ($movements as $m): $in = $m['direction'] === 'in'; ?>
            <tr>
              <td class="c-meta muted"><?= e(date_fmt($m['date'])) ?></td>
              <td class="c-main"><?= e($m['description']) ?>
                <?php if ($m['currency'] !== $currency): ?><span class="sub"><?= e(money((float)$m['amount_orig'], $m['currency'])) ?></span><?php endif; ?></td>
              <td class="c-meta"><?= e($in ? __t('csv.type.income') : __t('expense.cat.' . ($m['category'] ?: 'uncategorized'))) ?></td>
              <td class="r c-amt<?= $in ? ' pos' : '' ?>"><?= $in ? '+' : '−' ?><?= e(money((float)$m['amount_display'], $currency)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($canExport): ?>
<script>
(function () {
  <?php if ($printMode): ?>window.addEventListener('load', function () { window.print(); });<?php endif; ?>
  var b = document.querySelector('[data-print]');
  if (b) b.addEventListener('click', function (ev) { ev.preventDefault(); window.print(); });
})();
</script>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
