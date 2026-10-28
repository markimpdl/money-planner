<?php
// =============================================================
// OrtoFin — Campos do formulário de cripto
// Usado inline na lista (nova) e na página de edição.
// Espera: $holding (array|null), $cryptos (array).
// =============================================================
$selectedSymbol = $holding['crypto_symbol'] ?? 'BTC';
?>
<form method="post"
      action="<?= APP_URL ?>/btc.php?action=form<?= !empty($holding['id']) ? '&id=' . (int)$holding['id'] : '' ?>"
      class="form-grid">
  <?= csrf_field() ?>
  <div class="fld">
    <label for="crypto_symbol"><?= e(__t('crypto.col_coin')) ?></label>
    <select id="crypto_symbol" name="crypto_symbol" required>
      <?php foreach ($cryptos as $symbol => $meta): ?>
        <option value="<?= e($symbol) ?>" <?= $selectedSymbol === $symbol ? 'selected' : '' ?>><?= e($meta['name']) ?> (<?= e($symbol) ?>)</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="fld">
    <label for="amount_btc"><?= e(__t('crypto.col_qty')) ?></label>
    <input type="number" id="amount_btc" name="amount_btc" min="0.00000001" step="any" inputmode="decimal" required
           value="<?= e((string)($holding['amount_btc'] ?? '')) ?>" placeholder="0,00000000">
    <p class="hint"><?= e(__t('crypto.qty_hint')) ?></p>
  </div>
  <div class="fld">
    <label for="purchase_price_usd"><?= e(__t('crypto.price_label')) ?></label>
    <input type="number" id="purchase_price_usd" name="purchase_price_usd" min="0" step="0.01" inputmode="decimal" required
           value="<?= e((string)($holding['purchase_price_usd'] ?? '')) ?>" placeholder="0,00">
    <p class="hint"><?= e(__t('btc.buy_price_hint')) ?></p>
  </div>
  <div class="fld">
    <label for="purchase_date"><?= e(__t('btc.buy_date_label')) ?></label>
    <input type="date" id="purchase_date" name="purchase_date" required
           value="<?= e($holding['purchase_date'] ?? date('Y-m-d')) ?>">
    <p class="hint">&nbsp;</p>
  </div>
  <div class="fld full">
    <label for="notes"><?= e(__t('btc.col_notes')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
    <input type="text" id="notes" name="notes" maxlength="255"
           value="<?= e($holding['notes'] ?? '') ?>" placeholder="<?= e(__t('btc.notes_placeholder')) ?>">
  </div>
  <div class="form-acts full">
    <button type="submit" class="bp"><?= e(!empty($holding['id']) ? __t('btn.save') : __t('btn.create')) ?></button>
    <a class="bs" href="<?= APP_URL ?>/btc.php"><?= e(__t('btn.cancel')) ?></a>
  </div>
</form>
