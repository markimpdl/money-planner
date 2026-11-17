<?php
// =============================================================
// OrtoFin — Extrato do mês
// Variáveis: $statement, $year, $month, $canPdf, $printMode, $prevUrl, $csvUrl,
// $nextUrl, $printUrl, $selfPath, $openingOn, $years, $currencies.
// Tabela simples (sem datatable), otimizada para window.print().
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$movements       = $statement['movements'];
$openingBalance  = (float)$statement['opening_balance'];
$totalIn         = (float)$statement['total_in'];
$totalOut        = (float)$statement['total_out'];
$closingBalance  = (float)$statement['closing_balance'];
$displayCurrency = $statement['display_currency'];
$rateDate        = $statement['rate_date'];

$monthName = __t('month.long.' . $month);
// Saldo com sinal em texto (nunca só cor)
$bal = fn(float $v): string => ($v < 0 ? '−' : '') . num_fmt(abs($v));
?>

<header class="ph">
  <div>
    <h1><?= e(__t('stm.heading', ['month' => $monthName, 'year' => $year])) ?></h1>
    <p class="lead"><?= __t('stm.lead', [
        'opening' => e(money($openingBalance, $displayCurrency)),
        'closing' => '<strong class="num' . ($closingBalance < 0 ? ' neg' : '') . '">' . e(money($closingBalance, $displayCurrency)) . '</strong>',
    ]) ?></p>
    <p class="print-only small"><?= e(__t('stm.print_meta', ['currency' => $displayCurrency])) ?><?php if ($rateDate): ?> · <?= e(__t('statement.rate_date')) ?>: <?= e(date_fmt($rateDate)) ?><?php endif; ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bs" href="<?= e($prevUrl) ?>"><?= e(__t('stm.prev_month')) ?></a>
    <?php if ($nextUrl): ?><a class="bs" href="<?= e($nextUrl) ?>"><?= e(__t('stm.next_month')) ?></a><?php endif; ?>
    <?php if ($canPdf): ?>
      <a class="bs" href="<?= e($printUrl) ?>" data-print><?= icon('download', 16) ?><?= e(__t('stm.download_pdf')) ?></a>
      <a class="bs" href="<?= e($csvUrl) ?>"><?= icon('download', 16) ?>CSV</a>
    <?php else: ?>
      <a class="bs" href="<?= APP_URL ?>/plans"><?= e(__t('stm.download_pdf')) ?> <span class="prem" style="margin-left:8px"><?= e(__t('plan.premium_name')) ?></span></a>
    <?php endif; ?>
  </div>
</header>

<div class="between no-print">
<form method="get" action="<?= APP_URL ?>/statement" class="row" aria-label="<?= e(__t('statement.period')) ?>">
  <label class="sr-only" for="sm"><?= e(__t('lbl.month')) ?></label>
  <select id="sm" name="month" class="inp" style="width:auto;height:32px" data-autosubmit>
    <?php for ($mm = 1; $mm <= 12; $mm++): ?>
      <option value="<?= $mm ?>" <?= $mm === $month ? 'selected' : '' ?>><?= e(__t('month.long.' . $mm)) ?></option>
    <?php endfor; ?>
  </select>
  <label class="sr-only" for="sy"><?= e(__t('lbl.year')) ?></label>
  <select id="sy" name="year" class="inp" style="width:auto;height:32px" data-autosubmit>
    <?php foreach ($years as $yy): ?>
      <option value="<?= $yy ?>" <?= $yy === $year ? 'selected' : '' ?>><?= $yy ?></option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="bs bsm" type="submit"><?= e(__t('btn.filter')) ?></button></noscript>
</form>
<form method="get" action="<?= APP_URL ?>/currency" class="row">
  <input type="hidden" name="redirect" value="<?= e($selfPath) ?>">
  <label class="small muted" for="sc"><?= e(__t('stm.show_in')) ?></label>
  <select id="sc" name="currency" class="inp" style="width:auto;height:32px" data-autosubmit>
    <?php foreach ($currencies as $cur): ?>
      <option value="<?= $cur ?>" <?= $cur === $displayCurrency ? 'selected' : '' ?>><?= e(__t('currency.name.' . $cur)) ?> (<?= $cur ?>)</option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="bs bsm" type="submit"><?= e(__t('btn.filter')) ?></button></noscript>
</form>
</div>

<section class="card kpis" aria-label="<?= e(__t('stm.summary')) ?>">
  <div><p class="k"><?= e(__t('stm.opening')) ?></p><p class="v<?= $openingBalance < 0 ? ' neg' : '' ?>"><?= e(money($openingBalance, $displayCurrency)) ?></p></div>
  <div><p class="k"><?= e(__t('stm.in')) ?></p><p class="v"><?= e(money($totalIn, $displayCurrency)) ?></p></div>
  <div><p class="k"><?= e(__t('stm.out')) ?></p><p class="v"><?= e(money($totalOut, $displayCurrency)) ?></p></div>
  <div><p class="k"><?= e(__t('stm.closing')) ?></p><p class="v<?= $closingBalance < 0 ? ' neg' : '' ?>"><?= e(money($closingBalance, $displayCurrency)) ?></p></div>
</section>

<section class="card list stm" aria-label="<?= e(__t('stm.list_label')) ?>">
  <div class="scroll">
    <table class="tbl num">
      <thead>
        <tr>
          <th scope="col"><?= e(__t('stm.col_day')) ?></th>
          <th scope="col"><?= e(__t('stm.col_entry')) ?></th>
          <th scope="col" class="r"><?= e(__t('stm.col_original')) ?></th>
          <th scope="col" class="r"><?= e($displayCurrency) ?></th>
          <th scope="col" class="r"><?= e(__t('statement.col_balance')) ?></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="c-hide muted"><?= e(date('d/m', strtotime($openingOn))) ?></td>
          <td class="c-main"><?= e(__t('stm.opening_on', ['date' => date('d/m', strtotime($openingOn))])) ?></td>
          <td class="c-meta"></td>
          <td class="c-hide"></td>
          <td class="r c-amt<?= $openingBalance < 0 ? ' neg' : '' ?>"><?= e($bal($openingBalance)) ?></td>
        </tr>
        <?php foreach ($movements as $mv):
            $isIn = $mv['direction'] === 'in';
            $meta = [];
            if ($isIn) {
                $meta[] = __t('statement.type_income');
            } else {
                $meta[] = __t('expense.cat.' . ($mv['category'] ?: 'uncategorized'));
            }
            if (!empty($mv['person'])) {
                $meta[] = $mv['person'];
            }
            if (!empty($mv['auto'])) {
                $meta[] = __t('origin.reserve');
            } elseif (($mv['source'] ?? 'manual') === 'consultant') {
                $meta[] = __t('origin.via_orto');
            }
            if ((int)$mv['occurrences'] > 1) {
                $meta[] = __t('stm.times', ['n' => (int)$mv['occurrences']]);
            }
            $rb = (float)$mv['running_balance_display'];
        ?>
          <tr>
            <td class="c-meta muted"><?= e(date('d/m', strtotime($mv['date']))) ?></td>
            <td class="c-main"><?= e($mv['description']) ?><span class="sub"><?= e(implode(' · ', $meta)) ?></span></td>
            <td class="r c-meta muted"><?= $mv['currency'] !== $displayCurrency ? e(money((float)$mv['amount_orig'], $mv['currency'])) : '' ?></td>
            <td class="r c-amt<?= $isIn ? ' pos' : '' ?>"><?= $isIn ? '+' : '−' ?><?= e(num_fmt((float)$mv['amount_display'])) ?></td>
            <td class="r c-meta<?= $rb < 0 ? ' neg' : '' ?>" data-k="<?= e(__t('statement.col_balance')) ?>"><?= e($bal($rb)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td class="c-hide"></td>
          <td class="c-main"><?= e(__t('stm.closing_on', ['date' => date('d/m', strtotime(sprintf('%04d-%02d-01', $year, $month) . ' +1 month -1 day'))])) ?></td>
          <td class="c-meta"></td>
          <td class="c-hide"></td>
          <td class="r c-amt<?= $closingBalance < 0 ? ' neg' : '' ?>"><?= e($bal($closingBalance)) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php if (empty($movements)): ?>
    <p class="empty"><?= e(__t('statement.empty')) ?></p>
  <?php endif; ?>
</section>

<?php if ($rateDate): ?>
  <p class="small muted"><?= e(__t('stm.rate_note', ['currency' => $displayCurrency, 'date' => date_fmt($rateDate)])) ?></p>
<?php endif; ?>

<?php if ($canPdf): ?>
<script>
(function () {
  <?php if ($printMode): ?>
  window.addEventListener('load', function () { window.print(); });
  <?php endif; ?>
  var b = document.querySelector('[data-print]');
  if (b) b.addEventListener('click', function (ev) { ev.preventDefault(); window.print(); });
})();
</script>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
