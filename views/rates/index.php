<?php
// =============================================================
// OrtoFin — Cotações
// Variáveis: $rate, $fiatRows, $cryptoRows, $history, $indexes,
// $hasIndexes, $rateDate, $rateIsToday.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$refreshForm = static function (string $class, string $label): string {
    return '<form method="post" action="' . APP_URL . '/rates.php" style="margin:0">'
         . csrf_field()
         . '<input type="hidden" name="action" value="refresh">'
         . '<button type="submit" class="' . $class . '">' . icon('refresh', 16) . e($label) . '</button>'
         . '</form>';
};
?>

<header class="ph">
  <div>
    <h1><?= e(__t('fx.title')) ?></h1>
    <p class="lead">
      <?= e(__t('fx.lead')) ?>
      <?php if ($rateDate): ?>
        <?= __t($rateIsToday ? 'fx.lead_today' : 'fx.lead_date', ['date' => '<strong class="num">' . e(date_fmt($rateDate)) . '</strong>']) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <?= $refreshForm('bs', __t('fx.refresh')) ?>
  </div>
</header>

<?php if (!$rate): ?>
  <section class="card pad">
    <p><?= e(__t('rates.no_rates')) ?></p>
    <div class="mt16"><?= $refreshForm('bp', __t('fx.refresh')) ?></div>
  </section>
<?php else: ?>

  <section class="card list" aria-label="<?= e(__t('fx.title')) ?>">
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('fx.col_currency')) ?></th>
            <th scope="col" class="r"><?= e(__t('fx.col_per_aed')) ?></th>
            <th scope="col" class="r"><?= e(__t('fx.col_unit')) ?></th>
            <th scope="col"><?= e(__t('fx.col_source')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($fiatRows as $r): ?>
            <tr>
              <td class="c-main"><strong><?= e($r['code']) ?></strong> <span class="muted"><?= e($r['name']) ?></span></td>
              <td class="r c-amt"><?= e($r['per_aed']) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('fx.col_unit')) ?>"><?= e($r['in_aed']) ?></td>
              <td class="c-meta muted"><?= e($r['source']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php foreach ($cryptoRows as $r): ?>
            <tr>
              <td class="c-main"><strong><?= e($r['code']) ?></strong> <span class="muted"><?= e($r['name']) ?></span></td>
              <td class="r c-amt"><?= e($r['per_aed']) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('fx.col_unit')) ?>"><?= e($r['in_aed']) ?>
                <span class="sub"><?= e($r['in_usd']) ?></span></td>
              <td class="c-meta muted"><?= e($r['source']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="hint"><?= e(__t('fx.peg_note')) ?></p>
  </section>

  <?php if ($hasIndexes): ?>
    <section class="card" aria-labelledby="fx-idx">
      <div class="card-head fx-head">
        <h2 id="fx-idx"><?= e(__t('rates.indexes_title')) ?></h2>
        <p class="muted small"><?= e(__t('fx.indexes_source', ['date' => date_fmt($indexes['reference_date'])])) ?></p>
      </div>
      <div class="kpis fx-kpis">
        <?php foreach (['CDI' => 'rates.index_cdi', 'SELIC' => 'rates.index_selic', 'IPCA' => 'rates.index_ipca'] as $k => $labelKey): ?>
          <div>
            <p class="k"><?= e(__t($labelKey)) ?></p>
            <p class="v"><?= e(num_fmt((float)($indexes[$k] ?? 0))) ?>%</p>
            <p class="d"><?= e(__t('rates.index_period_annual')) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="hint fx-foot"><?= e(__t('rates.indexes_note')) ?></p>
    </section>
  <?php endif; ?>

  <?php if (!empty($history)): ?>
    <details class="card list fx-hist">
      <summary><?= e(__t('fx.history', ['n' => count($history)])) ?></summary>
      <div class="scroll mt8">
        <table class="tbl num">
          <thead>
            <tr>
              <th scope="col"><?= e(__t('rates.col_date')) ?></th>
              <th scope="col" class="r">USD</th>
              <th scope="col" class="r">BRL</th>
              <th scope="col" class="r">EUR</th>
              <th scope="col" class="r">GBP</th>
              <th scope="col" class="r">INR</th>
              <th scope="col" class="r">BTC</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td class="c-main"><?= e(date_fmt($h['rate_date'])) ?></td>
                <td class="r c-meta" data-k="USD">AED <?= e(num_fmt((float)$h['usd_to_aed'], 4)) ?></td>
                <td class="r c-meta" data-k="BRL">AED <?= e(num_fmt((float)$h['brl_to_aed'], 4)) ?></td>
                <td class="r c-meta" data-k="EUR">AED <?= e(num_fmt((float)($h['eur_to_aed'] ?? 0), 4)) ?></td>
                <td class="r c-meta" data-k="GBP">AED <?= e(num_fmt((float)($h['gbp_to_aed'] ?? 0), 4)) ?></td>
                <td class="r c-meta" data-k="INR">AED <?= e(num_fmt((float)($h['inr_to_aed'] ?? 0), 4)) ?></td>
                <td class="r c-meta" data-k="BTC">AED <?= e(num_fmt((float)$h['btc_to_aed'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  <?php endif; ?>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
