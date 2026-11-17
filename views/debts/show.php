<?php
// =============================================================
// OrtoFin — Dívida: situação, pagamentos e cronograma
// Variáveis: $debt, $summary, $ledger (mais recente primeiro).
// =============================================================
$pageCss = ['debts'];
require ROOT_PATH . '/views/layouts/header.php';

$did     = (int)$debt['id'];
$cur     = $debt['currency'];
$isPay   = $debt['direction'] === 'payable';
$s       = $summary;
$isOpen  = in_array($s['status'], ['on_track', 'overdue'], true);
$verb    = $isPay ? 'pay' : 'receive';
$base    = APP_URL . '/debts';
$pct     = (int)round($s['progress'] * 100);
?>

<header class="ph">
  <div>
    <p class="small"><a href="<?= $base ?>"><?= e(__t('debt.title')) ?></a> · <?= e(__t('debt.dir.' . $debt['direction'])) ?></p>
    <h1><?= e($debt['counterparty']) ?></h1>
    <p class="lead"><?= e(__t('debt.lead_' . $s['status'] . '_' . $verb, [
        'remaining' => money($s['remaining'], $cur),
        'overdue'   => money($s['overdue'], $cur),
        'n'         => $s['overdue_count'],
    ])) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bs" href="<?= $base ?>?action=statement&id=<?= $did ?>"><?= icon('doc', 16) ?><?= e(__t('debt.btn_statement')) ?></a>
    <?php if ($isOpen): ?>
      <button type="button" class="bp" data-debt-toggle="#payForm" aria-expanded="false"><?= e(__t('debt.btn_' . $verb)) ?></button>
    <?php endif; ?>
  </div>
</header>

<section class="card kpis debt-kpis" aria-label="<?= e(__t('debt.kpi_label')) ?>">
  <div>
    <p class="k"><?= e(__t('debt.k_total')) ?></p>
    <p class="v num"><?= e(money($s['total'], $cur)) ?></p>
    <p class="d num"><?= e(__t('debt.k_total_d', ['principal' => money((float)$debt['principal'], $cur), 'interest' => money((float)$debt['total_interest'], $cur)])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t($isPay ? 'debt.k_paid' : 'debt.k_received')) ?></p>
    <p class="v num pos"><?= e(money($s['paid'], $cur)) ?></p>
    <p class="d"><span class="bar debt-bar" aria-hidden="true"><i style="width:<?= $pct ?>%"></i></span><?= e(__t('debt.k_progress', ['pct' => $pct])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('debt.col_remaining')) ?></p>
    <p class="v num"><?= e(money($s['remaining'], $cur)) ?></p>
    <p class="d"><?= e(__t('debt.paid_of', ['paid' => $s['paid_count'], 'total' => $s['installments']])) ?></p>
  </div>
  <div>
    <p class="k"><?= e(__t('debt.col_situation')) ?></p>
    <p class="v"><span class="debt-st st-<?= e($s['status']) ?>"><?= e(__t('debt.status.' . $s['status'])) ?></span></p>
    <p class="d num"><?php if ($s['next']): ?><?= e(__t('debt.next_line', ['date' => date_fmt($s['next']['due']), 'amount' => money($s['next']['remaining'], $cur)])) ?><?php elseif ($s['overpaid'] > 0): ?><?= e(__t('debt.overpaid', ['amount' => money($s['overpaid'], $cur)])) ?><?php else: ?>—<?php endif; ?></p>
  </div>
</section>

<?php if ($isOpen): ?>
<section class="card pad hidden" id="payForm" aria-labelledby="pay-h">
  <h2 id="pay-h" style="margin-top:0"><?= e(__t('debt.pay_title_' . $verb)) ?></h2>
  <form method="post" action="<?= $base ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="pay">
    <input type="hidden" name="id" value="<?= $did ?>">
    <div class="form-grid" style="align-items:start">
      <div class="fld">
        <label for="pay_amount"><?= e(__t('lbl.amount')) ?> (<?= e($cur) ?>)</label>
        <input type="number" id="pay_amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required
               value="<?= e($s['next'] ? number_format($s['next']['remaining'], 2, '.', '') : '') ?>">
        <p class="hint"><?= e(__t('debt.pay_hint')) ?></p>
      </div>
      <div class="fld">
        <label for="pay_date"><?= e(__t('lbl.date')) ?></label>
        <input type="date" id="pay_date" name="paid_on" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="fld span2">
        <label for="pay_receipt"><?= e(__t('debt.lbl_receipt')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
        <input type="file" id="pay_receipt" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
        <p class="hint"><?= e(__t('debt.receipt_hint')) ?></p>
      </div>
      <div class="fld full">
        <label for="pay_notes"><?= e(__t('lbl.notes')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
        <input type="text" id="pay_notes" name="notes" maxlength="255" placeholder="<?= e(__t('debt.pay_notes_ph')) ?>">
      </div>
      <div class="form-acts full">
        <button type="submit" class="bp"><?= e(__t('debt.btn_save_' . $verb)) ?></button>
        <button type="button" class="bs" data-debt-toggle="#payForm"><?= e(__t('btn.cancel')) ?></button>
      </div>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="card list" aria-labelledby="hist-h">
  <h2 id="hist-h" class="list-h"><?= e(__t($isPay ? 'debt.history_pay' : 'debt.history_receive')) ?></h2>
  <?php if (empty($ledger)): ?>
    <p class="empty"><?= e(__t('debt.history_empty')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('lbl.date')) ?></th>
            <th scope="col"><?= e(__t('lbl.notes')) ?></th>
            <th scope="col"><?= e(__t('debt.col_receipt')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
            <th scope="col" class="r"><?= e(__t('debt.col_balance_after')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ledger as $p): $pid = (int)$p['id']; ?>
            <tr>
              <td class="c-main"><?= e(date_fmt($p['paid_on'])) ?></td>
              <td class="c-meta" data-k="<?= e(__t('lbl.notes')) ?>"><?= !empty($p['notes']) ? e($p['notes']) : '<span class="muted">—</span>' ?></td>
              <td class="c-meta" data-k="<?= e(__t('debt.col_receipt')) ?>">
                <?php if (!empty($p['receipt_path'])): ?>
                  <a href="<?= $base ?>?action=receipt&pid=<?= $pid ?>" target="_blank" rel="noopener"><?= icon('doc', 14) ?> <?= e(__t('debt.view_receipt')) ?></a>
                <?php else: ?><span class="muted">—</span><?php endif; ?>
              </td>
              <td class="r c-amt pos"><?= e(money((float)$p['amount'], $cur)) ?></td>
              <td class="r c-meta" data-k="<?= e(__t('debt.col_balance_after')) ?>"><?= e(money(max(0, (float)$p['balance_after']), $cur)) ?></td>
              <td class="acts">
                <form method="post" action="<?= $base ?>" data-confirm="<?= e(__t('debt.confirm_delete_payment')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_payment">
                  <input type="hidden" name="id" value="<?= $did ?>">
                  <input type="hidden" name="payment_id" value="<?= $pid ?>">
                  <button type="submit" class="ib sq" aria-label="<?= e(__t('debt.btn_delete_payment')) ?>" title="<?= e(__t('debt.btn_delete_payment')) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<details class="card pad debt-sched">
  <summary><?= e(__t('debt.schedule_title', ['n' => $s['installments']])) ?></summary>
  <div class="scroll mt16">
    <table class="tbl num">
      <thead>
        <tr>
          <th scope="col"><?= e(__t('debt.col_installment')) ?></th>
          <th scope="col"><?= e(__t('debt.col_due')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
          <th scope="col"><?= e(__t('debt.col_situation')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $today = date('Y-m-d'); foreach ($s['schedule'] as $row):
            $covered = $row['n'] <= $s['paid_count'];
            $late    = !$covered && $row['due'] < $today;
        ?>
          <tr>
            <td class="c-main"><?= (int)$row['n'] ?>/<?= (int)$s['installments'] ?></td>
            <td class="c-meta"><?= e(date_fmt($row['due'])) ?></td>
            <td class="r c-amt"><?= e(money($row['amount'], $cur)) ?></td>
            <td class="c-meta"><span class="tag<?= $covered ? ' acc' : ($late ? ' bad' : '') ?>"><?= e(__t($covered ? 'debt.inst.paid_' . $verb : ($late ? 'debt.inst.late' : 'debt.inst.open'))) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</details>

<?php if (!empty($debt['notes']) || !empty($debt['description'])): ?>
<section class="card pad">
  <?php if (!empty($debt['description'])): ?><p class="strong" style="margin:0"><?= e($debt['description']) ?></p><?php endif; ?>
  <?php if (!empty($debt['notes'])): ?><p class="muted" style="white-space:pre-line;margin-bottom:0"><?= e($debt['notes']) ?></p><?php endif; ?>
</section>
<?php endif; ?>

<div class="debt-manage">
  <a class="bo bsm" href="<?= $base ?>?action=form&id=<?= $did ?>"><?= icon('edit', 14) ?><?= e(__t('btn.edit')) ?></a>
  <?php if ($s['status'] !== 'settled'): ?>
    <form method="post" action="<?= $base ?>"<?= $isOpen ? ' data-confirm="' . e(__t('debt.confirm_close')) . '"' : '' ?>>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $isOpen ? 'close' : 'reopen' ?>">
      <input type="hidden" name="id" value="<?= $did ?>">
      <button type="submit" class="bo bsm"><?= e(__t($isOpen ? 'debt.btn_close' : 'debt.btn_reopen')) ?></button>
    </form>
  <?php endif; ?>
  <form method="post" action="<?= $base ?>" data-confirm="<?= e(__t('debt.confirm_delete', ['name' => $debt['counterparty']])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $did ?>">
    <button type="submit" class="bo bsm bdanger"><?= icon('trash', 14) ?><?= e(__t('btn.delete')) ?></button>
  </form>
</div>

<script>
(function () {
  document.querySelectorAll('[data-debt-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var panel = document.querySelector(btn.getAttribute('data-debt-toggle'));
      var open = panel.classList.toggle('hidden') === false;
      document.querySelectorAll('[data-debt-toggle][aria-expanded]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
      if (open) { var i = panel.querySelector('input[type=number]'); if (i) i.focus(); }
    });
  });
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
