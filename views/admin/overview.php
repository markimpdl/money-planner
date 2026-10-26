<?php
// =============================================================
// OrtoFin — Admin: visão geral das contas (protótipo AdminVisao)
// Variáveis: $totals, $revenue, $weeks, $weeksTotal, $thisWeek, $maxWeek,
// $countries, $providers, $orto, $services, $warnings, $isMock.
// =============================================================
require ROOT_PATH . '/views/layouts/admin_header.php';

$pct = fn(int $n, int $of): string => $of > 0 ? num_fmt(100 * $n / $of, 1) . '%' : '—';
$ago = function (?string $dt): string {
    if (!$dt) {
        return '—';
    }
    $s = time() - strtotime($dt);
    if ($s < 3600) {
        return __t('admin.ago.min', ['n' => max(1, intdiv($s, 60))]);
    }
    return date('Y-m-d', strtotime($dt)) === date('Y-m-d')
        ? __t('admin.ago.today', ['time' => date('H:i', strtotime($dt))])
        : date_fmt($dt, true);
};
?>

<header class="ph">
  <div>
    <h1><?= e(__t('admin.overview.title')) ?></h1>
    <p class="lead">
      <?= e(__t('admin.overview.lead_week', ['n' => $thisWeek])) ?>
      <?php foreach ($warnings as $w): ?> <?= e($w['name'] . ': ' . $w['detail'] . '.') ?><?php endforeach; ?>
    </p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bs" href="<?= APP_URL ?>/admin/accounts.php"><?= e(__t('admin.overview.see_accounts')) ?></a>
  </div>
</header>

<section class="card kpis" aria-label="<?= e(__t('admin.overview.kpis')) ?>">
  <div>
    <p class="k"><?= e(__t('admin.kpi.accounts')) ?></p>
    <p class="v"><?= e(num_fmt($totals['accounts'], 0)) ?></p>
    <p class="d"><?= e(__t('admin.kpi.new_week', ['n' => $totals['new7']])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('admin.kpi.active30')) ?></p>
    <p class="v"><?= e(num_fmt($totals['active30'], 0)) ?></p>
    <p class="d"><?= e(__t('admin.kpi.of_accounts', ['pct' => $pct($totals['active30'], $totals['accounts'])])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('plan.premium_name')) ?></p>
    <p class="v"><?= e(num_fmt($totals['premium'], 0)) ?></p>
    <p class="d"><?= e(__t('admin.kpi.of_accounts', ['pct' => $pct($totals['premium'], $totals['accounts'])])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('admin.kpi.revenue')) ?></p>
    <p class="v"><?= e(money($revenue['total'], 'BRL')) ?></p>
    <p class="d"><?= e($isMock
        ? __t('admin.kpi.revenue_mock')
        : __t('admin.kpi.revenue_detail', ['n' => $revenue['subs'], 'price' => money($revenue['price'], 'BRL')])) ?></p>
  </div>
</section>

<section class="card pad" aria-labelledby="wk-h">
  <div class="between">
    <h2 id="wk-h" style="margin:0"><?= e(__t('admin.overview.weekly')) ?></h2>
    <span class="muted"><?= e(__t('admin.overview.weekly_total', ['n' => $weeksTotal])) ?></span>
  </div>
  <div class="wk" role="img" aria-label="<?= e(__t('admin.overview.weekly_aria', ['list' => implode(', ', array_column($weeks, 'n'))])) ?>">
    <?php foreach ($weeks as $i => $w): ?>
      <div>
        <span class="v"><?= (int)$w['n'] ?></span>
        <span class="b<?= $i === count($weeks) - 1 ? ' now' : '' ?>" style="height:<?= max(1, round(150 * $w['n'] / $maxWeek)) ?>px"></span>
        <span class="l" title="<?= e(date_fmt($w['week'])) ?>"><?= e(date('d/m', strtotime($w['week']))) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<div class="grid3">
  <section class="card pad" aria-labelledby="ct-h">
    <h2 id="ct-h"><?= e(__t('admin.overview.countries')) ?></h2>
    <div class="share">
      <?php foreach (array_slice($countries, 0, 5) as $c): ?>
        <div>
          <div class="between"><span><?= e($c['label']) ?></span><span class="num"><?= e(num_fmt($c['pct'], 0)) ?>%</span></div>
          <div class="bar mt8"><i style="width:<?= round($c['pct'], 1) ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card pad" aria-labelledby="pv-h">
    <h2 id="pv-h"><?= e(__t('admin.overview.providers')) ?></h2>
    <div class="share">
      <?php foreach ($providers as $p): ?>
        <div>
          <div class="between"><span><?= e($p['label']) ?></span><span class="num"><?= e(num_fmt($p['pct'], 0)) ?>%</span></div>
          <div class="bar mt8"><i style="width:<?= round($p['pct'], 1) ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card pad" aria-labelledby="or-h">
    <h2 id="or-h"><?= e(__t('admin.overview.orto_today')) ?></h2>
    <div class="kv"><span><?= e(__t('admin.orto.messages')) ?></span><span class="strong"><?= e(num_fmt($orto['messages'], 0)) ?></span></div>
    <div class="kv"><span><?= e(__t('admin.orto.created')) ?></span><span class="strong"><?= e(num_fmt($orto['created'], 0)) ?></span></div>
    <div class="kv"><span><?= e(__t('admin.orto.undone')) ?></span><span class="strong"><?= e($pct($orto['undone'], $orto['created'])) ?></span></div>
    <p class="mt16"><a href="<?= APP_URL ?>/admin/ai.php"><?= e(__t('admin.overview.config_ai')) ?></a></p>
  </section>
</div>

<section class="card list" aria-labelledby="sv-h">
  <h2 id="sv-h"><?= e(__t('admin.overview.health')) ?></h2>
  <div class="scroll">
    <table class="tbl">
      <thead><tr>
        <th scope="col"><?= e(__t('admin.svc.col_service')) ?></th>
        <th scope="col"><?= e(__t('admin.svc.col_state')) ?></th>
        <th scope="col"><?= e(__t('admin.svc.col_last')) ?></th>
        <th scope="col"><?= e(__t('admin.svc.col_detail')) ?></th>
      </tr></thead>
      <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td class="c-main"><?= e($s['name']) ?></td>
            <td class="c-amt st-<?= $s['state'] ?>"><?= e(__t('admin.svc.state.' . $s['state'])) ?></td>
            <td class="c-meta muted" data-k="<?= e(__t('admin.svc.col_last')) ?>"><?= e($ago($s['last'])) ?></td>
            <td class="c-meta"><?= e($s['detail']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
