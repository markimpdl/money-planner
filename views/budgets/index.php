<?php
// =============================================================
// OrtoFin — Orçamentos do mês
// Variáveis: $summary, $overList, $variableTotal, $budgetSum, $month,
// $categories, $unusedCategories, $budget (null).
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$openForm = isset($_GET['new']);
if (empty($summary)) {
    $lead = e(__t('bdg.lead_empty'));
} elseif (empty($overList)) {
    $lead = e(__t('bdg.lead_all_ok'));
} else {
    $parts = array_map(
        fn($r) => e(__t('bdg.lead_item', ['cat' => $r['label'], 'amount' => money($r['diff'], 'AED')])),
        $overList
    );
    $lead = e(__t('bdg.lead_over_prefix')) . implode(e(__t('bdg.lead_and')), $parts) . e(__t('bdg.lead_over_suffix'));
    if (count($overList) < count($summary)) {
        $lead .= ' ' . e(__t('bdg.lead_rest_ok'));
    }
}
?>

<header class="ph">
  <div>
    <h1><?= e(__t('bdg.heading', ['month' => __t('month.long.' . $month)])) ?></h1>
    <p class="lead"><?= $lead ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <?php if (!empty($unusedCategories)): ?>
      <button type="button" class="bp" data-toggle="#newBudget" aria-expanded="<?= $openForm ? 'true' : 'false' ?>"><?= e(__t('budget.new')) ?></button>
    <?php endif; ?>
  </div>
</header>

<section class="card pad<?= $openForm ? '' : ' hidden' ?>" id="newBudget" aria-label="<?= e(__t('budget.new')) ?>">
  <?php require ROOT_PATH . '/views/budgets/_fields.php'; ?>
</section>

<section class="card bdg" aria-label="<?= e(__t('bdg.list_label')) ?>">
  <?php if (empty($summary)): ?>
    <p class="empty"><?= e(__t('budget.empty')) ?>
      <button type="button" class="blink" data-toggle="#newBudget"><?= e(__t('empty.first')) ?></button></p>
  <?php else: ?>
    <?php foreach ($summary as $row): ?>
      <div class="brow">
        <div>
          <p class="strong" style="font-size:15px"><?= e($row['label']) ?></p>
          <p class="small muted"><?= e(__t('bdg.entries', ['n' => $row['count']])) ?></p>
        </div>
        <div>
          <div class="bar" aria-hidden="true" style="height:8px"><i class="<?= $row['over'] ? 'bad' : '' ?>" style="width:<?= (int)$row['bar'] ?>%"></i></div>
          <p class="num small muted" style="margin-top:6px"><?= e(__t('bdg.usage', [
              'spent' => money($row['actual_aed'], 'AED'),
              'limit' => money($row['budget_aed'], 'AED'),
              'pct'   => $row['pct'],
          ])) ?><?php if ($row['currency'] !== 'AED'): ?> · <?= e(__t('bdg.defined_in', ['amount' => money((float)$row['amount'], $row['currency'])])) ?><?php endif; ?></p>
        </div>
        <div class="bend">
          <p class="num strong<?= $row['over'] ? ' neg' : '' ?>"><?= e(__t($row['over'] ? 'bdg.over_by' : 'bdg.left', ['amount' => money($row['diff'], 'AED')])) ?></p>
          <span class="bacts">
            <a class="ib sq" href="<?= APP_URL ?>/budgets.php?action=form&id=<?= (int)$row['id'] ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $row['label']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
            <form method="post" action="<?= APP_URL ?>/budgets.php" data-confirm="<?= e(__t('confirm.delete', ['name' => $row['label']])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $row['label']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
            </form>
          </span>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<div class="grid2">
  <section class="card pad">
    <h2 style="margin-bottom:6px"><?= e(__t('bdg.what_counts')) ?></h2>
    <p><?= e(__t('bdg.what_counts_text')) ?></p>
    <p class="small muted mt8"><?= e(__t('budget.projection_note')) ?></p>
  </section>
  <section class="card pad">
    <h2 style="margin-bottom:6px"><?= e(__t('bdg.variable_total')) ?></h2>
    <p class="num" style="font-size:20px;font-weight:600"><?= e(money($variableTotal, 'AED')) ?>
      <?php if ($budgetSum > 0): ?><span class="muted" style="font-size:14px;font-weight:400"><?= e(__t('bdg.of_planned', ['amount' => money($budgetSum, 'AED')])) ?></span><?php endif; ?></p>
  </section>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
