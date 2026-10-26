<?php
// =============================================================
// OrtoFin — Despesas
// Variáveis: $expenses (com day, occ, amount_aed, origin), $people,
// $categories, $showAuto, $viewAll, $nature, $tabCounts, $selectionAed,
// $selectedYear, $selectedMonth, $availableYears, $headerMonth,
// $monthExpenseAed, $monthFixedAed, $monthVariableAed.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$baseParams    = $viewAll ? ['view' => 'all'] : ['m' => $selectedMonth, 'y' => $selectedYear];
$natParams     = $nature !== 'all' ? ['nat' => $nature] : [];
$autoParams    = $showAuto ? ['show_auto' => 1] : [];
$urlToggleAuto = APP_URL . '/expenses.php?' . http_build_query(array_merge($baseParams, $natParams, $showAuto ? [] : ['show_auto' => 1]));
$urlViewAll    = APP_URL . '/expenses.php?' . http_build_query(array_merge(['view' => 'all'], $natParams, $autoParams));
$urlByMonth    = APP_URL . '/expenses.php?' . http_build_query(array_merge($natParams, $autoParams));
$tabUrl        = fn(string $k): string => APP_URL . '/expenses.php?' . http_build_query(array_merge($baseParams, $k !== 'all' ? ['nat' => $k] : [], $autoParams));
$openForm      = isset($_GET['new']);

$recurrenceText = function (array $exp): string {
    if ($exp['entry_type'] !== 'recurring') {
        return __t('expense.type_unique');
    }
    $interval = (int)($exp['recurrence_interval'] ?? 1);
    $unit     = $exp['recurrence_unit'] ?? 'month';
    if ($interval <= 1) {
        return $unit === 'week' ? __t('expense.recurrence_weekly') : __t('expense.recurrence_monthly');
    }
    return $unit === 'week'
        ? __t('expense.recurrence_every_weeks', ['n' => $interval])
        : __t('expense.recurrence_every_months', ['n' => $interval]);
};
?>

<header class="ph">
  <div>
    <h1><?= e(__t('expense.title')) ?></h1>
    <p class="lead"><?= __t('expn.lead', [
        'month'    => e(__t('month.long.' . $headerMonth)),
        'amount'   => '<strong class="num">' . e(money($monthExpenseAed, 'AED')) . '</strong>',
        'fixed'    => '<span class="num">' . e(money($monthFixedAed, 'AED')) . '</span>',
        'variable' => '<span class="num">' . e(money($monthVariableAed, 'AED')) . '</span>',
    ]) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bs" href="<?= APP_URL ?>/consultant.php"><?= e(__t('nav.quick_orto')) ?></a>
    <button type="button" class="bp" data-toggle="#newExpense" aria-expanded="<?= $openForm ? 'true' : 'false' ?>"><?= e(__t('expense.new')) ?></button>
  </div>
</header>

<section class="card pad<?= $openForm ? '' : ' hidden' ?>" id="newExpense" aria-label="<?= e(__t('expense.new')) ?>">
  <?php $expense = null; require ROOT_PATH . '/views/expenses/_fields.php'; ?>
</section>

<section class="card list" aria-label="<?= e(__t('expn.list_label')) ?>">
  <div class="between" style="margin-bottom:12px">
    <form method="get" action="<?= APP_URL ?>/expenses.php" class="row">
      <?php if ($showAuto): ?><input type="hidden" name="show_auto" value="1"><?php endif; ?>
      <?php if ($nature !== 'all'): ?><input type="hidden" name="nat" value="<?= e($nature) ?>"><?php endif; ?>
      <?php if ($viewAll): ?>
        <span class="muted"><?= e(__t('lbl.showing_all')) ?></span>
        <a class="bs bsm" href="<?= e($urlByMonth) ?>"><?= e(__t('lbl.filter_by_month')) ?></a>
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
        <a class="bs bsm" href="<?= e($urlViewAll) ?>"><?= e(__t('lbl.view_all')) ?></a>
      <?php endif; ?>
    </form>
    <a class="chk" href="<?= e($urlToggleAuto) ?>" role="switch" aria-checked="<?= $showAuto ? 'true' : 'false' ?>" style="color:var(--ink);text-decoration:none">
      <span class="sw" aria-hidden="true"><input type="checkbox" tabindex="-1" <?= $showAuto ? 'checked' : '' ?> onclick="return false"><span></span></span>
      <?= e(__t('expn.show_from_reserves')) ?>
    </a>
  </div>

  <nav class="tabs" aria-label="<?= e(__t('expense.nature_label')) ?>" style="margin-bottom:8px">
    <?php foreach (['all' => 'expn.tab_all', 'fixed' => 'expn.tab_fixed', 'variable' => 'expn.tab_variable'] as $k => $labelKey): ?>
      <a href="<?= e($tabUrl($k)) ?>" class="<?= $nature === $k ? 'on' : '' ?>"<?= $nature === $k ? ' aria-current="page"' : '' ?>><?= e(__t($labelKey)) ?> (<?= (int)$tabCounts[$k] ?>)</a>
    <?php endforeach; ?>
  </nav>

  <?php if (empty($expenses)): ?>
    <p class="empty"><?= e(__t('expense.empty')) ?>
      <button type="button" class="blink" data-toggle="#newExpense"><?= e(__t('empty.first_f')) ?></button></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t($viewAll ? 'lbl.start_date' : 'stm.col_day')) ?></th>
            <th scope="col"><?= e(__t('lbl.description')) ?></th>
            <th scope="col"><?= e(__t('expense.col_category')) ?></th>
            <th scope="col"><?= e(__t('expense.col_nature')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.in_aed')) ?></th>
            <th scope="col"><?= e(__t('lbl.origin')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($expenses as $exp):
              $isAuto  = !empty($exp['auto_generated']);
              $isFixed = ($exp['expense_nature'] ?? 'variable') === 'fixed';
              $natTxt  = ($isFixed ? __t('expense.nature_fixed') : __t('expense.nature_variable')) . ', ' . mb_strtolower($recurrenceText($exp));
              $period  = $exp['entry_type'] === 'recurring' && $exp['end_date'] ? __t('lbl.until', ['date' => date_fmt($exp['end_date'])]) : '';
              $catKey  = $categories[$exp['category']] ?? 'expense.cat.uncategorized';
          ?>
            <tr>
              <td class="c-meta muted"><?= e($viewAll ? date_fmt($exp['day']) : date('d/m', strtotime($exp['day']))) ?></td>
              <td class="c-main"><?= e($exp['description']) ?>
                <span class="sub"><?= e($exp['person_name'] ?: __t('lbl.family')) ?></span></td>
              <td class="c-meta"><?= e(__t($catKey)) ?></td>
              <td class="c-meta"><?= e($natTxt) ?><?php if ($period): ?><span class="sub"><?= e($period) ?></span><?php endif; ?></td>
              <td class="r c-amt"><?= e(money((float)$exp['amount'], $exp['currency'])) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('lbl.in_aed')) ?>"><?= e(num_fmt((float)$exp['amount_aed'])) ?><?php if ((int)$exp['occ'] > 1): ?><span class="sub"><?= e(__t('stm.times', ['n' => (int)$exp['occ']])) ?></span><?php endif; ?></td>
              <td class="c-meta muted" data-k="<?= e(__t('lbl.origin')) ?>"><?= e(__t('origin.' . $exp['origin'])) ?>
                <?php if ($isAuto): ?><span class="sub"><?= e(__t('expn.locked_hint')) ?></span><?php endif; ?></td>
              <td class="acts">
                <?php if (!$isAuto): ?>
                  <a class="ib sq" href="<?= APP_URL ?>/expenses.php?action=form&id=<?= (int)$exp['id'] ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $exp['description']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                <?php endif; ?>
                <form method="post" action="<?= APP_URL ?>/expenses.php"
                      data-confirm="<?= e(__t($isAuto ? 'confirm.delete_auto' : 'confirm.delete', ['name' => $exp['description']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$exp['id'] ?>">
                  <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $exp['description']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if (!$viewAll): ?>
        <tfoot>
          <tr>
            <td class="c-main" colspan="5"><?= e(__t('expn.selection_total')) ?></td>
            <td class="r c-amt"><?= e(num_fmt($selectionAed)) ?></td>
            <td class="c-hide" colspan="2"></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
