<?php
// =============================================================
// OrtoFin — Extrato de uma dívida (imprimir / salvar em PDF)
// Variáveis: $debt, $summary, $ledger (cronológico), $owner.
// =============================================================
$pageCss = ['debts'];
require ROOT_PATH . '/views/layouts/header.php';

$did   = (int)$debt['id'];
$cur   = $debt['currency'];
$isPay = $debt['direction'] === 'payable';
$s     = $summary;
$verb  = $isPay ? 'pay' : 'receive';
$today = date('Y-m-d');
?>

<header class="ph no-print">
  <div>
    <p class="small"><a href="<?= APP_URL ?>/debts?action=show&id=<?= $did ?>"><?= e($debt['counterparty']) ?></a></p>
    <h1><?= e(__t('debt.statement.title')) ?></h1>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <button type="button" class="bp" onclick="window.print()"><?= icon('download', 16) ?><?= e(__t('debt.statement.print')) ?></button>
  </div>
</header>

<article class="card pad debt-stmt">
  <header class="debt-stmt-h">
    <div>
      <p class="k"><?= e(__t('debt.statement.title')) ?> · <?= e(__t('debt.dir.' . $debt['direction'])) ?></p>
      <h2><?= e($debt['counterparty']) ?></h2>
      <?php if (!empty($debt['description'])): ?><p class="muted"><?= e($debt['description']) ?></p><?php endif; ?>
    </div>
    <div class="r small muted">
      <p><?= e(__t('debt.statement.issued', ['date' => date_fmt($today)])) ?></p>
      <p><?= e(__t($isPay ? 'debt.statement.debtor' : 'debt.statement.creditor', ['name' => $owner['name'] ?? ''])) ?></p>
    </div>
  </header>

  <dl class="debt-stmt-sum num">
    <div><dt><?= e(__t('debt.lbl_principal')) ?></dt><dd><?= e(money((float)$debt['principal'], $cur)) ?></dd></div>
    <div><dt><?= e(__t('debt.lbl_interest')) ?></dt><dd><?= e(money((float)$debt['total_interest'], $cur)) ?></dd></div>
    <div><dt><?= e(__t('debt.k_total')) ?></dt><dd><?= e(money($s['total'], $cur)) ?></dd></div>
    <div><dt><?= e(__t('debt.statement.plan')) ?></dt><dd><?= e(__t('debt.statement.plan_v', ['n' => $s['installments'], 'each' => money($s['installment'], $cur), 'date' => date_fmt($debt['first_due_date'])])) ?></dd></div>
    <div><dt><?= e(__t($isPay ? 'debt.k_paid' : 'debt.k_received')) ?></dt><dd><?= e(money($s['paid'], $cur)) ?></dd></div>
    <div><dt><?= e(__t('debt.col_remaining')) ?></dt><dd class="strong"><?= e(money($s['remaining'], $cur)) ?></dd></div>
    <div><dt><?= e(__t('debt.col_situation')) ?></dt><dd><span class="debt-st st-<?= e($s['status']) ?>"><?= e(__t('debt.status.' . $s['status'])) ?></span><?php if ($s['status'] === 'overdue'): ?> · <?= e(__t('debt.statement.overdue_v', ['n' => $s['overdue_count'], 'amount' => money($s['overdue'], $cur)])) ?><?php endif; ?></dd></div>
    <div><dt><?= e(__t('debt.statement.next')) ?></dt><dd><?= $s['next'] ? e(__t('debt.statement.next_v', ['date' => date_fmt($s['next']['due']), 'amount' => money($s['next']['remaining'], $cur)])) : '—' ?></dd></div>
  </dl>

  <h3><?= e(__t($isPay ? 'debt.history_pay' : 'debt.history_receive')) ?></h3>
  <?php if (empty($ledger)): ?>
    <p class="muted"><?= e(__t('debt.history_empty')) ?></p>
  <?php else: ?>
    <div class="debt-stmt-wrap"><table class="num debt-stmt-tbl">
      <thead>
        <tr>
          <th scope="col"><?= e(__t('lbl.date')) ?></th>
          <th scope="col"><?= e(__t('lbl.notes')) ?></th>
          <th scope="col"><?= e(__t('debt.col_receipt')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
          <th scope="col" class="r"><?= e(__t('debt.col_balance_after')) ?></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>—</td>
          <td><?= e(__t('debt.statement.opening')) ?></td>
          <td>—</td>
          <td class="r">—</td>
          <td class="r"><?= e(money($s['total'], $cur)) ?></td>
        </tr>
        <?php foreach ($ledger as $p): ?>
          <tr>
            <td><?= e(date_fmt($p['paid_on'])) ?></td>
            <td><?= e($p['notes'] ?? '') ?></td>
            <td><?= !empty($p['receipt_path']) ? e(__t('debt.statement.receipt_yes')) : '—' ?></td>
            <td class="r">−<?= e(money((float)$p['amount'], $cur)) ?></td>
            <td class="r"><?= e(money(max(0, (float)$p['balance_after']), $cur)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>

  <h3><?= e(__t('debt.schedule_title', ['n' => $s['installments']])) ?></h3>
  <div class="debt-stmt-wrap"><table class="num debt-stmt-tbl">
    <thead>
      <tr>
        <th scope="col"><?= e(__t('debt.col_installment')) ?></th>
        <th scope="col"><?= e(__t('debt.col_due')) ?></th>
        <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
        <th scope="col"><?= e(__t('debt.col_situation')) ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($s['schedule'] as $row):
          $covered = $row['n'] <= $s['paid_count'];
          $late    = !$covered && $row['due'] < $today;
      ?>
        <tr>
          <td><?= (int)$row['n'] ?>/<?= (int)$s['installments'] ?></td>
          <td><?= e(date_fmt($row['due'])) ?></td>
          <td class="r"><?= e(money($row['amount'], $cur)) ?></td>
          <td><?= e(__t($covered ? 'debt.inst.paid_' . $verb : ($late ? 'debt.inst.late' : 'debt.inst.open'))) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>

  <p class="muted small mt16"><?= e(__t('debt.statement.footer')) ?></p>
</article>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
