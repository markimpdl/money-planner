<?php
// =============================================================
// OrtoFin — Cripto: convite Premium (sem o recurso crypto_module)
// Variáveis: $cryptos, $example, $keptCount, $premiumPlan,
// $inviteTitle, $inviteText.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';
$qtyFmt = fn(float $q): string => rtrim(rtrim(num_fmt($q, 8), '0'), ',.');
?>

<header class="ph">
  <div>
    <h1><?= e(__t('crypto.page_title')) ?></h1>
    <p class="lead"><?= e(__t('crypto.lead_free')) ?></p>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if ($keptCount > 0): ?>
  <p class="notice"><?= e(__t($keptCount === 1 ? 'crypto.inv_kept_one' : 'crypto.inv_kept', ['n' => $keptCount])) ?></p>
<?php endif; ?>

<div class="prem-two">
  <?php require ROOT_PATH . '/views/partials/premium_invite.php'; ?>

  <section class="card pad" aria-labelledby="ex-h">
    <div class="ex-head">
      <h2 id="ex-h"><?= e(__t('crypto.ex_title')) ?></h2>
      <span class="example-tag"><?= e(__t('crypto.ex_tag')) ?></span>
    </div>
    <p class="muted small" style="margin:2px 0 12px"><?= e(__t('crypto.ex_note')) ?></p>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('crypto.col_coin')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_qty')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_buy')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_now')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_change')) ?></th>
            <th scope="col" class="r"><?= e(__t('crypto.col_in', ['cur' => 'AED'])) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($example as $x):
              $chg = round(($x['now'] - $x['buy']) / $x['buy'] * 100); ?>
            <tr>
              <td class="c-main"><strong><?= e($x['sym']) ?></strong> <span class="muted"><?= e($x['name']) ?></span></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_qty')) ?>"><?= e($qtyFmt($x['qty'])) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_buy')) ?>"><?= e(money($x['buy'], 'USD')) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('crypto.col_now')) ?>"><?= e(money($x['now'], 'USD')) ?></td>
              <td class="r c-meta <?= $chg >= 0 ? 'pos' : 'neg' ?>" data-k="<?= e(__t('crypto.col_change')) ?>"><?= ($chg >= 0 ? '+' : '−') . abs($chg) ?>%</td>
              <td class="r c-amt"><?= e(money($x['aed'], 'AED')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="muted small" style="margin:16px 0 6px"><?= e(__t('crypto.supported')) ?></p>
    <div class="row">
      <?php foreach (array_keys($cryptos) as $sym): ?>
        <span class="coin-pill" title="<?= e($cryptos[$sym]['name']) ?>"><?= e($sym) ?></span>
      <?php endforeach; ?>
    </div>
    <p class="muted small" style="margin-top:12px"><?= e(__t('crypto.source')) ?></p>
  </section>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
