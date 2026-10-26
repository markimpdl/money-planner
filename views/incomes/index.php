<?php
// =============================================================
// OrtoFin — Receitas
// Variáveis: $incomes, $people, $showAuto, $viewAll, $selectedYear,
// $selectedMonth, $availableYears, $monthIncomeAed, $headerMonth,
// $headerYear, $toAed (callable).
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$baseParams    = $viewAll ? ['view' => 'all'] : ['m' => $selectedMonth, 'y' => $selectedYear];
$urlToggleAuto = APP_URL . '/incomes.php?' . http_build_query(array_merge($baseParams, $showAuto ? [] : ['show_auto' => 1]));
$urlViewAll    = APP_URL . '/incomes.php?' . http_build_query(array_merge(['view' => 'all'], $showAuto ? ['show_auto' => 1] : []));
$urlByMonth    = APP_URL . '/incomes.php' . ($showAuto ? '?show_auto=1' : '');
$openForm      = isset($_GET['new']);
?>

<header class="ph">
  <div>
    <h1><?= e(__t('income.title')) ?></h1>
    <p class="lead"><?= __t('income.lead', [
        'month'  => e(__t('month.long.' . $headerMonth)),
        'amount' => '<strong class="num">' . e(money($monthIncomeAed, 'AED')) . '</strong>',
    ]) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <button type="button" class="bp" data-toggle="#newIncome" aria-expanded="<?= $openForm ? 'true' : 'false' ?>"><?= e(__t('income.new')) ?></button>
  </div>
</header>

<section class="card pad<?= $openForm ? '' : ' hidden' ?>" id="newIncome" aria-label="<?= e(__t('income.new')) ?>">
  <?php if (empty($people)): ?>
    <p class="notice" style="margin-bottom:16px"><?= e(__t('income.no_people')) ?>
      <a href="<?= APP_URL ?>/people.php?action=form"><?= e(__t('income.no_people_link')) ?></a> <?= e(__t('income.no_people_suffix')) ?></p>
  <?php endif; ?>
  <?php $income = null; require ROOT_PATH . '/views/incomes/_fields.php'; ?>
</section>

<section class="card list" aria-label="<?= e(__t('income.list_label')) ?>">
  <div class="between" style="margin-bottom:8px">
    <form method="get" action="<?= APP_URL ?>/incomes.php" class="row">
      <?php if ($showAuto): ?><input type="hidden" name="show_auto" value="1"><?php endif; ?>
      <?php if ($viewAll): ?>
        <span class="muted"><?= e(__t('lbl.showing_all')) ?></span>
        <a class="bs bsm" href="<?= $urlByMonth ?>"><?= e(__t('lbl.filter_by_month')) ?></a>
      <?php else: ?>
        <label class="sr-only" for="fm"><?= e(__t('lbl.month')) ?></label>
        <select id="fm" name="m" class="inp" style="width:auto;height:32px" data-autosubmit>
          <?php for ($mm = 1; $mm <= 12; $mm++): ?>
            <option value="<?= $mm ?>" <?= $mm === $selectedMonth ? 'selected' : '' ?>><?= e(__t('month.long.' . $mm)) ?></option>
          <?php endfor; ?>
        </select>
        <label class="sr-only" for="fy"><?= e(__t('lbl.year')) ?></label>
        <select id="fy" name="y" class="inp" style="width:auto;height:32px" data-autosubmit>
          <?php foreach ($availableYears as $yy): ?>
            <option value="<?= $yy ?>" <?= $yy === $selectedYear ? 'selected' : '' ?>><?= $yy ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="bs bsm" type="submit"><?= e(__t('btn.filter')) ?></button></noscript>
        <a class="bs bsm" href="<?= $urlViewAll ?>"><?= e(__t('lbl.view_all')) ?></a>
      <?php endif; ?>
    </form>
    <a class="chk" href="<?= $urlToggleAuto ?>" role="switch" aria-checked="<?= $showAuto ? 'true' : 'false' ?>" style="color:var(--ink);text-decoration:none">
      <span class="sw" aria-hidden="true"><input type="checkbox" tabindex="-1" <?= $showAuto ? 'checked' : '' ?> onclick="return false"><span></span></span>
      <?= e(__t('income.show_from_reserves')) ?>
    </a>
  </div>

  <?php if (empty($incomes)): ?>
    <p class="empty"><?= e(__t('income.empty')) ?>
      <button type="button" class="blink" data-toggle="#newIncome"><?= e(__t('empty.first_f')) ?></button></p>
  <?php else: ?>
    <p class="muted small" style="margin-bottom:8px"><?= e(__t('income.count', ['n' => count($incomes)])) ?></p>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('lbl.description')) ?></th>
            <th scope="col"><?= e(__t('income.col_type')) ?></th>
            <th scope="col"><?= e(__t('income.col_period')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.in_aed')) ?></th>
            <th scope="col"><?= e(__t('lbl.origin')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($incomes as $inc):
              $isAuto = !empty($inc['auto_generated']);
              $isRec  = $inc['entry_type'] === 'recurring';
              $period = $isRec
                  ? __t('income.period_recurring', ['day' => (int)date('j', strtotime($inc['start_date'])), 'since' => date_fmt($inc['start_date'])])
                    . ($inc['end_date'] ? ' · ' . __t('lbl.until', ['date' => date_fmt($inc['end_date'])]) : '')
                  : date_fmt($inc['start_date']);
              $origin = $isAuto ? __t('origin.reserve') : (($inc['source'] ?? 'manual') === 'consultant' ? __t('origin.orto') : __t('origin.manual'));
          ?>
            <tr>
              <td class="c-main"><?= e($inc['description']) ?>
                <span class="sub"><?= e($inc['person_name'] ?: __t('lbl.family')) ?></span></td>
              <td class="c-meta"><?= e($isRec ? __t('income.type_recurring') : __t('income.type_unique')) ?></td>
              <td class="c-meta muted"><?= e($period) ?></td>
              <td class="r c-amt"><?= e(money((float)$inc['amount'], $inc['currency'])) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('lbl.in_aed')) ?>"><?= e(money($toAed((float)$inc['amount'], $inc['currency']), 'AED')) ?></td>
              <td class="c-meta" data-k="<?= e(__t('lbl.origin')) ?>"><?= e($origin) ?>
                <?php if ($isAuto): ?><span class="sub"><?= e(__t('income.locked_hint')) ?></span><?php endif; ?></td>
              <td class="acts">
                <?php if (!$isAuto): ?>
                  <a class="ib sq" href="<?= APP_URL ?>/incomes.php?action=form&id=<?= (int)$inc['id'] ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $inc['description']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                <?php endif; ?>
                <form method="post" action="<?= APP_URL ?>/incomes.php"
                      data-confirm="<?= e(__t($isAuto ? 'confirm.delete_auto' : 'confirm.delete', ['name' => $inc['description']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$inc['id'] ?>">
                  <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $inc['description']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
