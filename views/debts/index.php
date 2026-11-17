<?php
// =============================================================
// OrtoFin — Dívidas: lista
// Variáveis: $debts (com 'summary' e 'is_open'), $totals, $counts,
// $filter, $hasAny.
// =============================================================
$pageCss = ['debts'];
require ROOT_PATH . '/views/layouts/header.php';

$sumLine = function (array $byCur): string {
    if (empty($byCur)) {
        return money(0, 'BRL');
    }
    $parts = [];
    foreach ($byCur as $cur => $v) {
        $parts[] = money((float)$v, $cur);
    }
    return implode(' + ', $parts);
};
$tabs = ['all' => __t('debt.filter.all'), 'payable' => __t('debt.filter.payable'), 'receivable' => __t('debt.filter.receivable')];
?>

<header class="ph">
  <div>
    <h1><?= e(__t('debt.title')) ?></h1>
    <p class="lead"><?= e($counts['overdue'] > 0
        ? __t('debt.lead_overdue', ['n' => $counts['overdue']])
        : __t('debt.lead')) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bp" href="<?= APP_URL ?>/debts?action=form"><?= e(__t('debt.new')) ?></a>
  </div>
</header>

<?php if ($hasAny): ?>
<section class="card kpis debt-kpis" aria-label="<?= e(__t('debt.kpi_label')) ?>">
  <div>
    <p class="k"><?= e(__t('debt.k_payable')) ?></p>
    <p class="v num"><?= e($sumLine($totals['payable'])) ?></p>
    <p class="d"><?= e(__t('debt.k_open_n', ['n' => $counts['payable']])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('debt.k_receivable')) ?></p>
    <p class="v num pos"><?= e($sumLine($totals['receivable'])) ?></p>
    <p class="d"><?= e(__t('debt.k_open_n', ['n' => $counts['receivable']])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('debt.k_overdue')) ?></p>
    <p class="v<?= $counts['overdue'] > 0 ? ' neg' : '' ?>"><?= (int)$counts['overdue'] ?></p>
    <p class="d"><?= e(__t('debt.k_overdue_d')) ?></p>
  </div>
</section>
<?php endif; ?>

<section class="card list" aria-label="<?= e(__t('debt.list_label')) ?>">
  <?php if (!$hasAny): ?>
    <div class="empty">
      <p><?= e(__t('debt.empty')) ?></p>
      <p class="muted small"><?= e(__t('debt.empty_hint')) ?></p>
      <p><a class="bp" href="<?= APP_URL ?>/debts?action=form"><?= e(__t('debt.empty_cta')) ?></a></p>
    </div>
  <?php else: ?>
    <nav class="tabs debt-tabs" aria-label="<?= e(__t('debt.filter_label')) ?>">
      <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= APP_URL ?>/debts<?= $key === 'all' ? '' : '?dir=' . $key ?>"<?= $filter === $key ? ' aria-current="page" class="on"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if (empty($debts)): ?>
      <p class="empty"><?= e(__t('debt.empty_filter')) ?></p>
    <?php else: ?>
      <div class="scroll">
        <table class="tbl">
          <thead>
            <tr>
              <th scope="col"><?= e(__t('debt.col_who')) ?></th>
              <th scope="col"><?= e(__t('debt.col_situation')) ?></th>
              <th scope="col"><?= e(__t('debt.col_next')) ?></th>
              <th scope="col" class="r"><?= e(__t('debt.col_remaining')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($debts as $d):
                $s   = $d['summary'];
                $cur = $d['currency'];
                $url = APP_URL . '/debts?action=show&id=' . (int)$d['id'];
            ?>
              <tr<?= $d['is_open'] ? '' : ' class="debt-done"' ?>>
                <td class="c-main">
                  <a href="<?= $url ?>"><?= e($d['counterparty']) ?></a>
                  <span class="sub"><?= e(__t('debt.dir.' . $d['direction'])) ?><?= !empty($d['description']) ? ' · ' . e($d['description']) : '' ?></span>
                </td>
                <td class="c-meta" data-k="<?= e(__t('debt.col_situation')) ?>">
                  <span class="tag debt-st st-<?= e($s['status']) ?>"><?= e(__t('debt.status.' . $s['status'])) ?></span>
                  <span class="sub num"><?= e(__t('debt.paid_of', ['paid' => $s['paid_count'], 'total' => $s['installments']])) ?></span>
                </td>
                <td class="c-meta" data-k="<?= e(__t('debt.col_next')) ?>">
                  <?php if ($s['next']): ?>
                    <?= e(date_fmt($s['next']['due'])) ?> · <span class="num"><?= e(money($s['next']['remaining'], $cur)) ?></span>
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td class="r c-amt<?= $d['direction'] === 'receivable' ? ' pos' : '' ?>"><?= e(money($s['remaining'], $cur)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <p class="muted small mt8"><?= e(__t('debt.note_isolated')) ?></p>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
