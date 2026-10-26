<?php
// =============================================================
// OrtoFin — Reservas: bloco de movimentações da reserva selecionada
// Incluído por views/reserves/index.php.
// Espera: $selected, $movements, $yieldData.
// =============================================================
$rid      = (int)$selected['id'];
$cur      = $selected['currency'];
$isActive = (bool)$selected['active'];
$balance  = (float)$selected['balance'];
$today    = date('Y-m-d');
?>
<section class="card pad" aria-labelledby="mv-h" id="movements">
  <div class="between">
    <h2 id="mv-h" style="margin:0"><?= e(__t('rsv.movements_of', ['name' => $selected['name']])) ?></h2>
    <?php if ($isActive): ?>
      <div class="row" role="group" aria-label="<?= e(__t('rsv.manage_label')) ?>">
        <button type="button" class="bp" data-rsv-panel="#mvDeposit" aria-expanded="false"><?= e(__t('rsv.btn_deposit')) ?></button>
        <button type="button" class="bs" data-rsv-panel="#mvWithdraw" aria-expanded="false"><?= e(__t('rsv.btn_withdraw')) ?></button>
        <button type="button" class="bs" data-rsv-panel="#mvPay" aria-expanded="false"><?= e(__t('rsv.btn_pay')) ?></button>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!$isActive): ?>
    <p class="notice mt16"><?= e(__t('rsv.inactive_note')) ?></p>
  <?php else: ?>
    <!-- Depositar -->
    <form method="post" action="<?= APP_URL ?>/reserves.php" class="rsv-panel hidden" id="mvDeposit" aria-label="<?= e(__t('rsv.deposit_title')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="deposit">
      <input type="hidden" name="id" value="<?= $rid ?>">
      <fieldset class="rsv-src">
        <legend class="lbl"><?= e(__t('movement.deposit.source_label')) ?></legend>
        <label class="chk"><input type="radio" name="deposit_source" value="extra" checked> <?= e(__t('rsv.deposit_extra')) ?></label>
        <label class="chk"><input type="radio" name="deposit_source" value="from_balance"> <?= e(__t('rsv.deposit_balance')) ?></label>
      </fieldset>
      <div class="form-grid">
        <div class="fld">
          <label for="dep_amount"><?= e(__t('lbl.amount')) ?> (<?= e($cur) ?>)</label>
          <input type="number" id="dep_amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required placeholder="0,00">
        </div>
        <div class="fld">
          <label for="dep_date"><?= e(__t('lbl.date')) ?></label>
          <input type="date" id="dep_date" name="movement_date" value="<?= $today ?>" required>
        </div>
        <div class="fld span2">
          <label for="dep_notes"><?= e(__t('lbl.notes')) ?></label>
          <input type="text" id="dep_notes" name="notes" maxlength="255" placeholder="<?= e(__t('rsv.notes_ph')) ?>">
        </div>
        <div class="form-acts full">
          <button type="submit" class="bp"><?= e(__t('rsv.btn_deposit')) ?></button>
          <button type="button" class="bs" data-rsv-close><?= e(__t('btn.cancel')) ?></button>
        </div>
      </div>
    </form>

    <!-- Sacar para o saldo -->
    <form method="post" action="<?= APP_URL ?>/reserves.php" class="rsv-panel hidden" id="mvWithdraw" aria-label="<?= e(__t('rsv.btn_withdraw')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="withdraw">
      <input type="hidden" name="id" value="<?= $rid ?>">
      <p class="notice"><?= e(__t('rsv.withdraw_note')) ?></p>
      <div class="form-grid mt16">
        <div class="fld">
          <label for="wd_amount"><?= e(__t('lbl.amount')) ?> (<?= e($cur) ?>)</label>
          <input type="number" id="wd_amount" name="amount" min="0.01" step="0.01" max="<?= e((string)$balance) ?>" inputmode="decimal" required placeholder="0,00">
          <p class="hint"><?= e(__t('rsv.available', ['amount' => money($balance, $cur)])) ?></p>
        </div>
        <div class="fld">
          <label for="wd_date"><?= e(__t('lbl.date')) ?></label>
          <input type="date" id="wd_date" name="movement_date" value="<?= $today ?>" required>
        </div>
        <div class="fld span2">
          <label for="wd_notes"><?= e(__t('lbl.notes')) ?></label>
          <input type="text" id="wd_notes" name="notes" maxlength="255" placeholder="<?= e(__t('rsv.notes_ph')) ?>">
        </div>
        <div class="form-acts full">
          <button type="submit" class="bp"><?= e(__t('rsv.btn_withdraw')) ?></button>
          <button type="button" class="bs" data-rsv-close><?= e(__t('btn.cancel')) ?></button>
        </div>
      </div>
    </form>

    <!-- Pagar com a reserva -->
    <form method="post" action="<?= APP_URL ?>/reserves.php" class="rsv-panel hidden" id="mvPay" aria-label="<?= e(__t('rsv.btn_pay')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="pay_reserve">
      <input type="hidden" name="id" value="<?= $rid ?>">
      <p class="notice"><?= e(__t('rsv.pay_note')) ?></p>
      <div class="form-grid mt16">
        <div class="fld span2">
          <label for="pay_desc"><?= e(__t('movement.pay.desc_label')) ?></label>
          <input type="text" id="pay_desc" name="description" maxlength="255" required placeholder="<?= e(__t('movement.pay.desc_placeholder')) ?>">
        </div>
        <div class="fld">
          <label for="pay_amount"><?= e(__t('lbl.amount')) ?> (<?= e($cur) ?>)</label>
          <input type="number" id="pay_amount" name="amount" min="0.01" step="0.01" max="<?= e((string)$balance) ?>" inputmode="decimal" required placeholder="0,00">
          <p class="hint"><?= e(__t('rsv.available', ['amount' => money($balance, $cur)])) ?></p>
        </div>
        <div class="fld">
          <label for="pay_date"><?= e(__t('lbl.date')) ?></label>
          <input type="date" id="pay_date" name="movement_date" value="<?= $today ?>" required>
        </div>
        <div class="fld full">
          <label for="pay_notes"><?= e(__t('lbl.notes')) ?></label>
          <input type="text" id="pay_notes" name="notes" maxlength="255" placeholder="<?= e(__t('rsv.notes_ph')) ?>">
        </div>
        <div class="form-acts full">
          <button type="submit" class="bp"><?= e(__t('rsv.btn_pay')) ?></button>
          <button type="button" class="bs" data-rsv-close><?= e(__t('btn.cancel')) ?></button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <?php if ($yieldData && !empty($selected['yield_enabled']) && $yieldData['monthly_rate'] > 0): ?>
    <div class="rsv-yield">
      <div class="kv"><span><?= e(__t('rsv.yield_title')) ?></span>
        <span><strong class="pos">+<?= e(money((float)$yieldData['estimated_yield'], $cur)) ?></strong>
          <span class="muted small"> · <?= e(__t('rsv.yield_line', ['rate' => num_fmt((float)$yieldData['annual_rate_pct'], 2), 'principal' => money((float)$yieldData['principal'], $cur)])) ?><?php if (!empty($selected['yield_start_date'])): ?> · <?= e(__t('yield.since', ['date' => date_fmt($selected['yield_start_date'])])) ?><?php endif; ?></span></span></div>
      <div class="kv"><span><?= e(__t('rsv.yield_projected')) ?></span><span><?= e(money((float)$yieldData['projected_total'], $cur)) ?></span></div>
      <p class="hint"><?= e(__t('yield.disclaimer')) ?></p>
    </div>
  <?php endif; ?>

  <?php if (empty($movements)): ?>
    <p class="empty"><?= e(__t('rsv.mov_empty')) ?></p>
  <?php else: ?>
    <div class="scroll mt16">
      <table class="tbl num">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('rsv.col_day')) ?></th>
            <th scope="col"><?= e(__t('rsv.col_movement')) ?></th>
            <th scope="col"><?= e(__t('rsv.col_effect')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($movements as $mov):
              $isIn = $mov['type'] === 'deposit';
              $title = match ($mov['type']) {
                  'deposit'             => __t('rsv.type.deposit'),
                  'withdraw_to_balance' => __t('rsv.type.withdraw'),
                  default               => __t('rsv.type.pay') . (!empty($mov['expense_description']) ? ': ' . $mov['expense_description'] : ''),
              };
              $effect = !empty($mov['income_id']) ? __t('rsv.fx_income') : (!empty($mov['expense_id']) ? __t('rsv.fx_expense') : '—');
              $amount = (float)$mov['amount'];
          ?>
            <tr>
              <td class="c-meta muted"><?= e(date_fmt($mov['movement_date'])) ?></td>
              <td class="c-main"><?= e($title) ?>
                <?php if (!empty($mov['notes'])): ?><span class="sub"><?= e($mov['notes']) ?></span><?php endif; ?></td>
              <td class="c-meta muted"><?= e($effect) ?></td>
              <td class="r c-amt<?= $isIn ? ' pos' : '' ?>"><?= $isIn ? '+' : '−' ?><?= e(money($amount, $cur)) ?></td>
              <td class="acts">
                <form method="post" action="<?= APP_URL ?>/reserves.php" data-confirm="<?= e(__t('confirm.cancel_movement')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="cancel_movement">
                  <input type="hidden" name="id" value="<?= $rid ?>">
                  <input type="hidden" name="movement_id" value="<?= (int)$mov['id'] ?>">
                  <button type="submit" class="ib sq" aria-label="<?= e(__t('rsv.btn_cancel_mov') . ': ' . $title) ?>" title="<?= e(__t('rsv.btn_cancel_mov')) ?>"><?= icon('x', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="muted small mt8"><?= e(__t('rsv.note_cancel')) ?></p>
  <?php endif; ?>

  <div class="rsv-manage">
    <span class="muted small"><?= e(__t('rsv.original')) ?>: <span class="num"><?= e(money((float)$selected['original_balance'], $cur)) ?></span>
      · <?= e($selected['from_balance'] ? __t('reserve.from_balance_yes') : __t('reserve.from_balance_no')) ?></span>
    <div class="row">
      <a class="bo bsm" href="<?= APP_URL ?>/reserves.php?action=form&id=<?= $rid ?>"><?= icon('edit', 14) ?><?= e(__t('btn.edit')) ?></a>
      <?php if ($isActive): ?>
        <form method="post" action="<?= APP_URL ?>/reserves.php" data-confirm="<?= e(__t('confirm.deactivate', ['name' => $selected['name']])) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="deactivate">
          <input type="hidden" name="id" value="<?= $rid ?>">
          <button type="submit" class="bo bsm"><?= e(__t('btn.deactivate')) ?></button>
        </form>
      <?php else: ?>
        <form method="post" action="<?= APP_URL ?>/reserves.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reactivate">
          <input type="hidden" name="id" value="<?= $rid ?>">
          <button type="submit" class="bo bsm"><?= e(__t('btn.reactivate')) ?></button>
        </form>
      <?php endif; ?>
      <form method="post" action="<?= APP_URL ?>/reserves.php" data-confirm="<?= e(__t('confirm.delete_reserve', ['name' => $selected['name']])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $rid ?>">
        <button type="submit" class="bo bsm bdanger"><?= icon('trash', 14) ?><?= e(__t('btn.delete')) ?></button>
      </form>
    </div>
  </div>
</section>
<script>
(function () {
  var box = document.getElementById('movements');
  if (!box) return;
  var btns = box.querySelectorAll('[data-rsv-panel]');
  function closeAll() {
    box.querySelectorAll('.rsv-panel').forEach(function (p) { p.classList.add('hidden'); });
    btns.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
  }
  btns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var panel = box.querySelector(btn.getAttribute('data-rsv-panel'));
      var open = panel.classList.contains('hidden');
      closeAll();
      if (open) {
        panel.classList.remove('hidden');
        btn.setAttribute('aria-expanded', 'true');
        var first = panel.querySelector('input:not([type=hidden]):not([type=radio])');
        if (first) first.focus();
      }
    });
  });
  box.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-rsv-close]')) closeAll();
  });
})();
</script>
