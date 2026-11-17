<?php
// =============================================================
// OrtoFin — Pix aguardando pagamento (protótipos Checkout / PixMobile)
// Variáveis: $pix (linha de payments), $current, $isMock.
// A página consulta /plans.php?action=status e segue sozinha quando
// o webhook do Asaas ativa o Premium.
// =============================================================
$pageCss    = ['checkout'];
$publicNote = __t('checkout.processed_by');
require ROOT_PATH . '/views/layouts/public_header.php';

$expiresTs = $pix['pix_expires_at'] ? strtotime($pix['pix_expires_at']) : null;
?>
<section style="max-width:720px;margin:24px auto 0" aria-labelledby="pix-h">
  <h1 id="pix-h" class="disp" style="font-size:clamp(32px,4vw,48px)"><?= e(__t('checkout.pix_waiting', ['price' => money((float)$pix['value'], 'BRL')])) ?></h1>
  <p class="mt16" style="font-size:17px" id="pixExpiry" data-expires="<?= $expiresTs ? $expiresTs * 1000 : '' ?>">
    <?= e(__t('checkout.pix_auto')) ?>
  </p>
  <?php if (Payment::isPlaceholder($pix)): ?>
    <p class="notice mt16"><?= e(__t('checkout.pix_auto_consent')) ?></p>
  <?php endif; ?>

  <div class="pix-box mt24">
    <div class="pix-qr">
      <?php if (!empty($pix['pix_qr_image'])): ?>
        <img src="data:image/png;base64,<?= e($pix['pix_qr_image']) ?>" alt="<?= e(__t('checkout.pix_qr_alt')) ?>">
      <?php else: ?>
        <span><?= e(__t($isMock ? 'checkout.pix_qr_mock' : 'checkout.pix_qr_missing')) ?></span>
      <?php endif; ?>
    </div>
    <div style="flex:1 1 260px;min-width:0">
      <label class="lbl" for="pixCode"><?= e(__t('checkout.pix_copy_label')) ?></label>
      <div class="pix-copy">
        <input id="pixCode" type="text" readonly value="<?= e((string)$pix['pix_payload']) ?>">
        <button type="button" class="bs" style="height:44px" data-copy="#pixCode" data-copied="<?= e(__t('btn.copied')) ?>"><?= e(__t('btn.copy')) ?></button>
      </div>
      <ol class="small mt16" style="padding-left:18px;margin-bottom:0">
        <li><?= e(__t('checkout.pix_step1')) ?></li>
        <li><?= e(__t('checkout.pix_step2')) ?></li>
        <li><?= e(__t('checkout.pix_step3')) ?></li>
      </ol>
      <?php if ($isMock): ?>
        <form method="post" action="<?= APP_URL ?>/plans">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="simulate_pix">
          <button type="submit" class="mock-btn"><?= e(__t('checkout.pix_simulate')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="row mt24" style="gap:16px">
    <a href="<?= APP_URL ?>/dashboard"><?= e(__t('checkout.back_app')) ?></a>
    <form method="post" action="<?= APP_URL ?>/plans" data-confirm="<?= e(__t('checkout.pix_change_confirm')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cancel">
      <button type="submit" class="blink"><?= e(__t('checkout.pix_change')) ?></button>
    </form>
  </div>
</section>

<script>
(function () {
  var p = document.getElementById('pixExpiry');
  var exp = parseInt(p.getAttribute('data-expires'), 10);
  var tpl = <?= json_encode(__t('checkout.pix_expires_in')) ?>;
  var expired = <?= json_encode(__t('checkout.pix_expired')) ?>;
  var auto = p.textContent.trim();
  function tick() {
    if (!exp) return;
    var s = Math.max(0, Math.round((exp - Date.now()) / 1000));
    if (s === 0) { p.textContent = expired; return; }
    var mm = String(Math.floor(s / 60)), ss = String(s % 60).padStart(2, '0');
    p.textContent = tpl.replace(':time', mm + ':' + ss) + ' ' + auto;
  }
  tick(); setInterval(tick, 1000);

  function poll() {
    fetch(<?= json_encode(APP_URL . '/plans?action=status') ?>, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.paid) location.href = <?= json_encode(APP_URL . '/plans?paid=1') ?>; })
      .catch(function () {});
  }
  setInterval(poll, 5000);
})();
</script>

<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
