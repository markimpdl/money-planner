<?php
// =============================================================
// OrtoFin — Reservas
// Variáveis: $reserves, $activeReserves, $inactiveReserves, $types,
// $balancesAed (id => AED), $totalAed, $emergencyAed, $hasEmergency,
// $fixedMonthlyAed, $goalAed, $coverageMonths, $selected (array|null),
// $movements, $movTypes, $yieldData.
// =============================================================
$pageCss = ['reserves'];
require ROOT_PATH . '/views/layouts/header.php';

$yieldText = static function (array $r): string {
    if (empty($r['yield_enabled'])) {
        return __t('rsv.yield_none');
    }
    $rate = num_fmt((float)$r['yield_rate_value'], 2);
    $rate = rtrim(rtrim($rate, '0'), ',.');
    return match ($r['yield_type']) {
        'cdi'       => __t('rsv.yield_cdi', ['rate' => $rate]),
        'selic'     => __t('rsv.yield_selic', ['rate' => $rate]),
        'ipca_plus' => __t('rsv.yield_ipca', ['rate' => $rate]),
        default     => __t(($r['yield_frequency'] ?? '') === 'monthly' ? 'rsv.yield_fixed_month' : 'rsv.yield_fixed_year', ['rate' => $rate]),
    };
};
$selectedId = $selected ? (int)$selected['id'] : 0;
?>

<header class="ph">
  <div>
    <h1><?= e(__t('reserve.title')) ?></h1>
    <p class="lead">
      <?= __t('rsv.lead_total', ['amount' => '<strong class="num">' . e(money($totalAed, 'AED')) . '</strong>']) ?>
      <?php if ($hasEmergency && $coverageMonths !== null): ?>
        <?= e(__t('rsv.lead_cover', ['n' => num_fmt($coverageMonths, 1)])) ?>
      <?php elseif ($hasEmergency): ?>
        <?= e(__t('rsv.lead_no_fixed')) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bp" href="<?= APP_URL ?>/reserves.php?action=form"><?= e(__t('rsv.new')) ?></a>
  </div>
</header>

<?php if (empty($reserves)): ?>
  <section class="card pad">
    <p class="empty"><?= e(__t('rsv.empty')) ?>
      <a href="<?= APP_URL ?>/reserves.php?action=form"><?= e(__t('rsv.empty_cta')) ?></a></p>
  </section>
<?php else: ?>

  <?php if (!empty($activeReserves)): ?>
  <nav class="rsv-cards" aria-label="<?= e(__t('rsv.list_label')) ?>">
    <?php foreach ($activeReserves as $r):
        $rid   = (int)$r['id'];
        $isSel = $rid === $selectedId;
        $bal   = (float)$r['balance'];
        $aed   = $balancesAed[$rid] ?? 0.0;
        $isEm  = $r['reserve_type'] === 'emergency' && $goalAed > 0;
        $pct   = $isEm ? (int)round($aed / $goalAed * 100) : 0;
    ?>
      <a class="card rsv-card<?= $isSel ? ' on' : '' ?>" href="<?= APP_URL ?>/reserves.php?action=movements&id=<?= $rid ?>"<?= $isSel ? ' aria-current="true"' : '' ?>>
        <span class="rsv-name"><?= e($r['name']) ?></span>
        <span class="rsv-meta"><?= e(__t($types[$r['reserve_type']] ?? 'reserve.type.other')) ?> · <?= e($yieldText($r)) ?></span>
        <span class="rsv-bal num"><?= e(money($bal, $r['currency'])) ?></span>
        <span class="rsv-aed num"><?= e($r['currency'] === 'AED' ? __t('rsv.account_aed') : __t('rsv.approx_aed', ['amount' => money($aed, 'AED')])) ?></span>
        <?php if ($isEm): ?>
          <span class="bar rsv-bar" aria-hidden="true"><i style="width:<?= min(100, max(0, $pct)) ?>%"></i></span>
          <span class="rsv-goal num"><?= e(__t('rsv.goal', ['pct' => $pct, 'amount' => money($goalAed, 'AED')])) ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if ($selected) require ROOT_PATH . '/views/reserves/movements.php'; ?>

  <?php if ($hasEmergency && $fixedMonthlyAed > 0): ?>
    <p class="muted small"><?= e(__t('rsv.goal_hint', ['amount' => money($fixedMonthlyAed, 'AED')])) ?></p>
  <?php endif; ?>

  <?php if (!empty($inactiveReserves)): ?>
  <section class="card list" aria-labelledby="rsv-inactive-h">
    <h2 id="rsv-inactive-h"><?= e(__t('rsv.inactive_title')) ?></h2>
    <table class="tbl num">
      <thead>
        <tr>
          <th scope="col"><?= e(__t('lbl.name')) ?></th>
          <th scope="col" class="r"><?= e(__t('reserve.col_current')) ?></th>
          <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($inactiveReserves as $r): $rid = (int)$r['id']; ?>
          <tr>
            <td class="c-main"><a href="<?= APP_URL ?>/reserves.php?action=movements&id=<?= $rid ?>"<?= $rid === $selectedId ? ' aria-current="true"' : '' ?>><?= e($r['name']) ?></a>
              <span class="sub"><?= e(__t($types[$r['reserve_type']] ?? 'reserve.type.other')) ?> · <?= e(__t('status.inactive_f')) ?></span></td>
            <td class="r c-amt"><?= e(money((float)$r['balance'], $r['currency'])) ?></td>
            <td class="acts">
              <form method="post" action="<?= APP_URL ?>/reserves.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reactivate">
                <input type="hidden" name="id" value="<?= $rid ?>">
                <button type="submit" class="bs bsm"><?= e(__t('btn.reactivate')) ?></button>
              </form>
              <form method="post" action="<?= APP_URL ?>/reserves.php"
                    data-confirm="<?= e(__t('confirm.delete_reserve', ['name' => $r['name']])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $rid ?>">
                <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $r['name']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <?php endif; ?>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
