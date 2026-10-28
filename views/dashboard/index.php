<?php
// =============================================================
// OrtoFin — Visão geral
// Variáveis (DashboardController): $displayCurrency, $currencies, $cvt, $fmt,
// $monthOptions, $selYear, $selMonth, $isCurrentMonth, $todayMode, $month,
// $prev, $prevMonth, $series, $charts, $accumulatedAed, $reservesAed,
// $cryptoLocked, $cryptoAed, $assetsAed, $patrimonyAed, $houses, $upcoming,
// $upcomingDays, $attention, $showProjInvite, $premiumPrice, $canOrto,
// $rateDate, $rateBrl, $rateDisp.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$ucfirst   = fn(string $s): string => mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
$monthName = __t('month.long.' . $selMonth);
$prevName  = __t('month.long.' . $prevMonth);

// Query atual do painel (mês + modo "hoje"), usada nos links que voltam para cá.
$keep = [];
if (!$isCurrentMonth) {
    $keep['ym'] = sprintf('%04d-%02d', $selYear, $selMonth);
}
$todayQuery = $keep;
if (!$todayMode && $isCurrentMonth) {
    $todayQuery['today'] = '1';
}
if ($todayMode) {
    $keep['today'] = '1';
}
$selfPath  = '/dashboard.php' . ($keep ? '?' . http_build_query($keep) : '');
$todayUrl  = APP_URL . '/dashboard.php' . ($todayQuery ? '?' . http_build_query($todayQuery) : '');

// Frase do cabeçalho: sobra do mês + ponto de atenção
$leadKey = $todayMode
    ? ($month['saldo'] < 0 ? 'dash.lead_today_short' : 'dash.lead_today')
    : ($month['saldo'] < 0 ? 'dash.lead_short' : 'dash.lead_left');
$lead = __t($leadKey, ['amount' => '<strong class="num">' . e($fmt(abs($month['saldo']))) . '</strong>']);
if ($attention) {
    $lead .= ' ' . e(__t($attention['key'], $attention['params']));
}

$seriesKeys = ['income', 'expense', 'saldo'];
$first      = $series[0];
$last       = $series[11];
$fromLabel  = __t('month.long.' . $first['month']) . ' ' . $first['year'];
$toLabel    = __t('month.long.' . $last['month']) . ' ' . $last['year'];

// Comparação com o mês anterior: [chave, sobe é bom?]
$cmpRows = [['income', true], ['expense', false], ['saldo', true]];

$houseColor = ['ae' => 'var(--ink)', 'br' => 'var(--accent)', 'other' => 'var(--dot)'];
$housesTotal = array_sum(array_column($houses, 'aed'));
?>

<header class="ph">
  <div>
    <h1><?= e(__t('dash.title_month', ['month' => $ucfirst($monthName), 'year' => $selYear])) ?></h1>
    <p class="lead"><?= $lead ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <div class="curseg" role="group" aria-label="<?= e(__t('display.currency')) ?>">
      <?php foreach ($currencies as $c): ?>
        <a href="<?= APP_URL ?>/currency.php?<?= e(http_build_query(['currency' => $c, 'redirect' => $selfPath])) ?>"
           class="<?= $c === $displayCurrency ? 'on' : '' ?>"
           <?= $c === $displayCurrency ? 'aria-current="true"' : '' ?>><?= e($c) ?></a>
      <?php endforeach; ?>
    </div>
    <a class="bs" href="<?= APP_URL ?>/expenses.php?new=1"><?= e(__t('dash.new_entry')) ?></a>
  </div>
</header>

<div class="between">
  <form method="get" action="<?= APP_URL ?>/dashboard.php" class="row">
    <label class="sr-only" for="dm"><?= e(__t('dash.month_select')) ?></label>
    <select id="dm" name="ym" class="inp" style="width:auto;height:32px" data-autosubmit>
      <?php foreach ($monthOptions as $opt): ?>
        <option value="<?= e($opt['key']) ?>" <?= ($opt['year'] === $selYear && $opt['month'] === $selMonth) ? 'selected' : '' ?>>
          <?= e($ucfirst(__t('month.long.' . $opt['month'])) . ' ' . $opt['year']) ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="bs bsm" type="submit"><?= e(__t('btn.filter')) ?></button></noscript>
  </form>
  <?php if ($isCurrentMonth): ?>
    <a class="chk" href="<?= e($todayUrl) ?>" role="switch" aria-checked="<?= $todayMode ? 'true' : 'false' ?>"
       title="<?= e(__t($todayMode ? 'dashboard.show_month' : 'dashboard.show_today')) ?>" style="color:var(--ink);text-decoration:none">
      <span class="sw" aria-hidden="true"><input type="checkbox" tabindex="-1" <?= $todayMode ? 'checked' : '' ?> onclick="return false"><span></span></span>
      <?= e(__t('dashboard.show_today')) ?>
    </a>
  <?php endif; ?>
</div>

<section class="card kpis dash-bal" aria-label="<?= e(__t('dash.bal_label')) ?>">
  <div>
    <p class="k"><?= e(__t('dash.k_accumulated')) ?></p>
    <p class="v<?= $accumulatedAed < 0 ? ' neg' : '' ?>"><?= e($fmt($accumulatedAed)) ?></p>
    <p class="d"><?= e(__t('dash.k_accumulated_d')) ?></p>
  </div>
  <div>
    <p class="k"><a href="<?= APP_URL ?>/reserves.php"><?= e(__t('dash.k_reserves')) ?></a></p>
    <p class="v"><?= e($fmt($reservesAed)) ?></p>
    <p class="d"><?= e(__t('dash.k_reserves_d')) ?></p>
  </div>
  <div>
    <p class="k"><a href="<?= APP_URL ?>/btc.php"><?= e(__t('dash.k_crypto')) ?></a></p>
    <?php if ($cryptoLocked && $cryptoAed <= 0): ?>
      <p class="v">—</p>
      <p class="d"><?= e(__t('dash.k_crypto_locked')) ?></p>
    <?php else: ?>
      <p class="v"><?= e($fmt($cryptoAed)) ?></p>
      <p class="d"><?= e(__t('dash.k_crypto_d')) ?></p>
    <?php endif; ?>
  </div>
  <div>
    <p class="k"><a href="<?= APP_URL ?>/assets.php"><?= e(__t('dash.k_assets')) ?></a></p>
    <p class="v"><?= e($fmt($assetsAed)) ?></p>
    <p class="d"><?= e(__t('dash.k_assets_d')) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('dash.k_total')) ?></p>
    <p class="v<?= $patrimonyAed < 0 ? ' neg' : '' ?>"><?= e($fmt($patrimonyAed)) ?></p>
    <p class="d"><?= e(__t('dash.k_total_d')) ?></p>
  </div>
</section>

<section class="card pad" aria-labelledby="ch-h">
  <h2 id="ch-h"><?= e(__t('dash.chart_title')) ?></h2>
  <div class="dtabs" role="tablist" aria-label="<?= e(__t('dash.chart_series')) ?>" data-tabs>
    <?php foreach ($seriesKeys as $k): $on = $k === 'saldo'; ?>
      <button type="button" role="tab" id="tab-<?= $k ?>" aria-controls="panel-<?= $k ?>"
              aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>">
        <span class="t"><?= e(__t('dash.tab_' . $k, ['month' => $monthName])) ?></span>
        <span class="v num<?= $month[$k] < 0 ? ' neg' : '' ?>"><?= e($fmt($month[$k])) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($seriesKeys as $k): $ch = $charts[$k]; $lastPt = $ch['pts'][11]; ?>
    <div id="panel-<?= $k ?>" role="tabpanel" aria-labelledby="tab-<?= $k ?>" class="dchart<?= $k === 'saldo' ? '' : ' hidden' ?>">
      <div class="plot" role="img" aria-label="<?= e(__t('dash.chart_aria', ['series' => __t('dash.s_' . $k), 'from' => $fromLabel, 'to' => $toLabel, 'cur' => $displayCurrency])) ?>">
        <?php foreach ($ch['grid'] as $g): ?>
          <span class="gl" style="top:<?= round($g['y'] / 2, 2) ?>%" aria-hidden="true"><?= e($g['label']) ?></span>
        <?php endforeach; ?>
        <svg viewBox="0 0 1000 200" preserveAspectRatio="none" aria-hidden="true" focusable="false">
          <?php foreach ($ch['grid'] as $g): ?>
            <line x1="0" x2="1000" y1="<?= $g['y'] ?>" y2="<?= $g['y'] ?>" class="grid" vector-effect="non-scaling-stroke"/>
          <?php endforeach; ?>
          <path d="<?= e($ch['path']) ?>" class="line" vector-effect="non-scaling-stroke"/>
        </svg>
        <span class="dot" style="left:<?= round($lastPt['x'] / 10, 2) ?>%;top:<?= round($lastPt['y'] / 2, 2) ?>%" aria-hidden="true"></span>
      </div>
      <div class="xl" aria-hidden="true">
        <?php foreach ($series as $s): ?><span><?= e(__t('month.short.' . $s['month'])) ?></span><?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <table class="tbl num dash-cmp">
    <thead><tr>
      <th scope="col"><?= e(__t('dash.cmp_vs', ['month' => $prevName])) ?></th>
      <th scope="col" class="r"><?= e($ucfirst($prevName)) ?></th>
      <th scope="col" class="r"><?= e($ucfirst($monthName)) ?></th>
      <th scope="col" class="r"><?= e(__t('dash.cmp_diff')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($cmpRows as [$k, $upIsGood]):
          $d    = round($month[$k] - $prev[$k], 2);
          $good = $upIsGood ? $d >= 0 : $d <= 0;
      ?>
        <tr>
          <td class="c-main"><?= e(__t('dash.s_' . $k)) ?></td>
          <td class="r c-meta" data-k="<?= e($ucfirst($prevName)) ?>"><?= e($fmt($prev[$k])) ?></td>
          <td class="r c-amt"><?= e($fmt($month[$k])) ?></td>
          <td class="r c-meta <?= abs($d) < 0.01 ? 'muted' : ($good ? 'pos' : 'neg') ?>" data-k="<?= e(__t('dash.cmp_diff')) ?>">
            <?php if (abs($d) < 0.01): ?>—<?php else: ?>
              <span aria-hidden="true"><?= $d > 0 ? '▲' : '▼' ?></span>
              <span class="sr-only"><?= e(__t($d > 0 ? 'dash.cmp_up' : 'dash.cmp_down')) ?></span>
              <?= e(money(abs($cvt($d)), $displayCurrency)) ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<div class="grid2">
  <section class="card pad" aria-labelledby="casas-h">
    <h2 id="casas-h"><?= e(__t('dash.houses_title', ['month' => $monthName])) ?></h2>
    <p class="sub"><?= e(__t('dash.houses_hint')) ?></p>
    <?php if ($housesTotal <= 0): ?>
      <p class="empty"><?= e(__t('dash.houses_empty')) ?></p>
    <?php else: ?>
      <div class="hbar" aria-hidden="true">
        <?php foreach ($houses as $h): if ($h['aed'] <= 0) continue; ?>
          <i style="width:<?= round($h['aed'] / $housesTotal * 100, 2) ?>%;background:<?= $houseColor[$h['key']] ?>"></i>
        <?php endforeach; ?>
      </div>
      <div class="houses">
        <?php foreach ($houses as $h): ?>
          <div>
            <p class="hn"><span class="sw-c" style="background:<?= $houseColor[$h['key']] ?>" aria-hidden="true"></span><?= e($h['label']) ?>
              <?php if ($h['time']): ?><span class="muted"> · <?= e($h['time']) ?></span><?php endif; ?></p>
            <p class="ht num"><?= e($fmt($h['aed'])) ?></p>
            <p class="small muted"><?= e(__t('dash.house_share', ['n' => $h['share']])) ?></p>
            <?php if (!$h['items']): ?>
              <p class="small muted hi-empty"><?= e(__t('dash.house_empty')) ?></p>
            <?php endif; ?>
            <?php foreach ($h['items'] as $it): ?>
              <div class="kv"><span><?= e($it['description']) ?></span><span><?= e(money($it['amount'], $it['currency'])) ?></span></div>
            <?php endforeach; ?>
            <?php if ($h['more'] > 0): ?>
              <p class="small muted hi-more"><?= e(__t('dash.house_more', ['n' => $h['more']])) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="card pad" aria-labelledby="venc-h">
    <div class="between" style="margin-bottom:12px">
      <h2 id="venc-h" style="margin:0"><?= e(__t('dash.up_title', ['n' => $upcomingDays])) ?></h2>
      <a class="small" href="<?= APP_URL ?>/expenses.php"><?= e(__t('dash.up_all')) ?></a>
    </div>
    <?php if (!$upcoming): ?>
      <p class="empty"><?= e(__t('dash.up_empty', ['n' => $upcomingDays])) ?></p>
    <?php else: ?>
      <table class="tbl num dash-up">
        <thead><tr>
          <th scope="col"><?= e(__t('dash.up_day')) ?></th>
          <th scope="col"><?= e(__t('dash.up_bill')) ?></th>
          <th scope="col"><?= e(__t('dash.up_when')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
        </tr></thead>
        <tbody>
          <?php foreach ($upcoming as $u):
              $when = $u['days'] === 0 ? __t('dash.up_today') : ($u['days'] === 1 ? __t('dash.up_tomorrow') : __t('dash.up_in', ['n' => $u['days']]));
          ?>
            <tr>
              <td class="c-hide muted"><?= e(date('d/m', strtotime($u['date']))) ?></td>
              <td class="c-main"><?= e($u['description']) ?>
                <?php if ($u['person'] !== ''): ?><span class="sub"><?= e($u['person']) ?></span><?php endif; ?></td>
              <td class="c-meta"><span class="dd"><?= e(date('d/m', strtotime($u['date']))) ?> · </span><?= e($when) ?></td>
              <td class="r c-amt"><?= e(money($u['amount'], $u['currency'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div class="orto-box">
      <p class="strong">Orto</p>
      <?php if ($canOrto): ?>
        <form method="get" action="<?= APP_URL ?>/consultant.php">
          <label for="dq" class="small muted" style="display:block;margin:4px 0 6px"><?= e(__t('dash.orto_label')) ?></label>
          <div class="row" style="flex-wrap:nowrap">
            <input id="dq" name="q" type="text" class="inp" maxlength="500" placeholder="<?= e(__t('dash.orto_ph')) ?>">
            <button type="submit" class="ib sq" aria-label="<?= e(__t('dash.orto_send')) ?>" title="<?= e(__t('dash.orto_send')) ?>"><?= icon('send', 18) ?></button>
          </div>
        </form>
        <div class="chips" style="margin-top:10px">
          <?php foreach ([__t('dash.orto_chip1'), __t('dash.orto_chip2', ['month' => $prevName]), __t('dash.orto_chip3')] as $chip): ?>
            <a class="chip" href="<?= APP_URL ?>/consultant.php?<?= e(http_build_query(['q' => $chip])) ?>"><?= e($chip) ?></a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p style="margin:4px 0 10px"><?= e(__t('dash.orto_premium')) ?></p>
        <a class="bs bsm" href="<?= APP_URL ?>/plans.php"><?= e(__t('dash.subscribe')) ?></a>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php if ($showProjInvite): ?>
  <section class="invite" aria-labelledby="pj-h">
    <div style="flex:1 1 420px">
      <h2 id="pj-h"><?= e(__t('dash.proj_title')) ?> <span class="pos" style="font-weight:400">· <?= e(__t('plan.premium_name')) ?></span></h2>
      <p style="margin:4px 0 0"><?= e(__t('dash.proj_text')) ?></p>
    </div>
    <div class="row" style="gap:16px">
      <?php if ($premiumPrice !== null): ?>
        <p class="num" style="margin:0"><span class="dash-price"><?= e($premiumPrice) ?></span> <span class="muted"><?= e(__t('dash.per_month')) ?></span></p>
      <?php endif; ?>
      <a class="bp" href="<?= APP_URL ?>/plans.php"><?= e(__t('dash.subscribe')) ?></a>
    </div>
  </section>
<?php endif; ?>

<p class="small muted">
  <?php if ($rateDate): ?>
    <?= e(__t('dash.rate_note', ['date' => date_fmt($rateDate), 'brl' => money($rateBrl, 'BRL', 4)])) ?><?php if ($rateDisp !== null): ?> · 1 AED = <?= e(money($rateDisp, $displayCurrency, 4)) ?><?php endif; ?> ·
  <?php endif; ?>
  <a href="<?= APP_URL ?>/rates.php"><?= e(__t('dash.rates_link')) ?></a>
</p>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
