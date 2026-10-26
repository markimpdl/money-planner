<?php
// =============================================================
// OrtoFin — Cripto (Premium)
// Variáveis: $rows, $cryptos, $cryptoTotals, $rate, $displayCurrency,
// $totalDisplay, $totalUsd, $costUsd, $totalChange, $coinCount,
// $holding (null), $errors.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$openForm = isset($_GET['new']);
$qtyFmt   = fn(float $q, int $d): string => rtrim(rtrim(num_fmt($q, $d), '0'), ',.');
$pctFmt   = fn(float $p): string => ($p >= 0 ? '+' : '−') . num_fmt(abs($p), 1) . '%';
?>

<header class="ph">
  <div>
    <h1><?= e(__t('crypto.page_title')) ?></h1>
    <p class="lead"><?= empty($rows)
        ? e(__t('crypto.lead_empty'))
        : __t('crypto.lead', ['amount' => '<strong class="num">' . e(money($totalDisplay, $displayCurrency)) . '</strong>']) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <button type="button" class="bp" data-toggle="#newCrypto" aria-expanded="<?= $openForm ? 'true' : 'false' ?>"><?= e(__t('crypto.add')) ?></button>
  </div>
</header>

<section class="card pad<?= $openForm ? '' : ' hidden' ?>" id="newCrypto" aria-label="<?= e(__t('crypto.add')) ?>">
  <?php require ROOT_PATH . '/views/btc/_fields.php'; ?>
</section>

<?php if (!$rate): ?>
  <p class="notice"><?= e(__t('crypto.no_rate')) ?></p>
<?php endif; ?>

<?php if (!empty($rows) && $rate): ?>
  <section class="card kpis num" aria-label="<?= e(__t('crypto.list_label')) ?>">
    <div>
      <p class="k"><?= e(__t('crypto.k_total', ['cur' => $displayCurrency])) ?></p>
      <p class="v"><?= e(money($totalDisplay, $displayCurrency)) ?></p>
      <p class="d"><?= e(__t('crypto.k_coins', ['n' => $coinCount])) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('crypto.k_usd')) ?></p>
      <p class="v"><?= e(money($totalUsd, 'USD')) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('crypto.k_cost')) ?></p>
      <p class="v"><?= e(money($costUsd, 'USD')) ?></p>
      <p class="d"><?= e(__t('crypto.k_cost_hint')) ?></p>
    </div>
    <div>
      <p class="k"><?= e(__t('crypto.k_change')) ?></p>
      <p class="v<?= $totalChange !== null && $totalChange < 0 ? ' neg' : '' ?>"><?= $totalChange === null ? '—' : e($pctFmt($totalChange)) ?></p>
      <p class="d"><?= e(__t('crypto.k_change_hint')) ?></p>
    </div>
  </section>
<?php endif; ?>

<section class="card list" aria-label="<?= e(__t('crypto.list_label')) ?>">
  <?php if (empty($rows)): ?>
    <p class="empty"><?= e(__t('crypto.empty_list')) ?>
      <button type="button" class="blink" data-toggle="#newCrypto"><?= e(__t('crypto.add_first')) ?></button></p>
  <?php else: ?>
    <p class="muted small" style="margin-bottom:8px"><?= e(__t('crypto.count', ['n' => count($rows)])) ?></p>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('crypto.col_coin')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_qty')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_buy')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_now')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_change')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_in', ['cur' => $displayCurrency])) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r):
              $label = $r['symbol'] . ' ' . $qtyFmt($r['qty'], $r['decimals']); ?>
            <tr>
              <td class="c-main"><strong><?= e($r['symbol']) ?></strong> <span class="muted"><?= e($r['name']) ?></span>
                <span class="sub"><?= e(__t('crypto.bought_on', ['date' => date_fmt($r['date'])])) ?><?= $r['notes'] !== '' ? ' · ' . e($r['notes']) : '' ?></span></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_qty')) ?>"><?= e($qtyFmt($r['qty'], $r['decimals'])) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_buy')) ?>"><?= e(money($r['buy_usd'], 'USD')) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_now')) ?>"><?= $r['now_usd'] > 0 ? e(money($r['now_usd'], 'USD')) : '—' ?></td>
              <td class="r c-meta<?= $r['change_pct'] !== null ? ($r['change_pct'] >= 0 ? ' pos' : ' neg') : '' ?>" data-k="<?= e(__t('crypto.col_change')) ?>"><?= $r['change_pct'] === null ? '—' : e($pctFmt($r['change_pct'])) ?></td>
              <td class="r c-amt"><?= $r['value'] === null ? '—' : e(money($r['value'], $displayCurrency)) ?></td>
              <td class="acts">
                <a class="ib sq" href="<?= APP_URL ?>/btc.php?action=form&id=<?= $r['id'] ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $label) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                <form method="post" action="<?= APP_URL ?>/btc.php"
                      data-confirm="<?= e(__t('crypto.confirm_delete', ['name' => $label])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $label) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <p class="muted small" style="margin-top:12px"><?= e($rate
      ? __t('crypto.source_date', ['date' => date_fmt($rate['rate_date'])])
      : __t('crypto.source')) ?></p>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
