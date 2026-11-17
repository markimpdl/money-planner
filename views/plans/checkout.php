<?php
// =============================================================
// OrtoFin — Checkout Premium (protótipo Checkout)
// Variáveis: $user, $plan, $errors, $residence (BR|abroad), $country,
// $countries, $method, $lastCpf, $renewDay, $pixAuto, $priceDisp,
// $dispCur, $isMock, $publicNote.
// Cartão: checkout transparente — os campos vão por POST ao nosso
// servidor e seguem direto ao Asaas, sem gravar nada do cartão.
// =============================================================
$pageCss = ['checkout'];
require ROOT_PATH . '/views/layouts/public_header.php';

$price   = money((float)$plan['price'], $plan['currency'] ?? 'BRL');
$err     = fn(string $k): string => isset($errors[$k]) ? '<p class="err" id="err-' . $k . '">' . e($errors[$k]) . '</p>' : '';
$invalid = fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
$oldName  = $_SESSION['old']['name']  ?? $user['name'];
$oldEmail = $_SESSION['old']['email'] ?? $user['email'];
$oldCpf   = $_SESSION['old']['cpf']   ?? $lastCpf;
$isBr     = $residence === 'BR';
$show     = fn(string $res): string => ' data-res-show="' . $res . '"' . ($residence === $res ? '' : ' hidden');
?>
<div class="co-cols">
  <aside class="co-side" aria-label="<?= e(__t('checkout.summary')) ?>">
    <h1 class="disp">OrtoFin Premium</h1>
    <p class="lede"><?= e(__t('checkout.lede')) ?></p>
    <div class="co-price">
      <div class="between" style="align-items:baseline">
        <span><?= e(__t('checkout.monthly')) ?></span>
        <span class="big"><?= e($price) ?></span>
      </div>
      <p class="small mt8"<?= $show('BR') ?>><?= e(__t('checkout.renews', ['day' => $renewDay])) ?></p>
      <p class="small mt8"<?= $show('abroad') ?>>
        <?php if ($priceDisp !== null): ?>
          <?= __t('checkout.abroad_note', ['approx' => '<strong>' . e(money($priceDisp, $dispCur)) . '</strong>']) ?>
        <?php else: ?>
          <?= e(__t('checkout.abroad_note_norate')) ?>
        <?php endif; ?>
      </p>
    </div>
    <div class="co-perks">
      <span><?= e(__t('checkout.perk1')) ?></span>
      <span><?= e(__t('checkout.perk2')) ?></span>
      <span><?= e(__t('checkout.perk3')) ?></span>
    </div>
  </aside>

  <section class="co-main" aria-labelledby="data-h">
    <form method="post" action="<?= APP_URL ?>/plans" id="checkoutForm" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="subscribe">

      <h2 id="data-h"><?= e(__t('checkout.your_data')) ?></h2>
      <div class="grid2">
        <div class="fld<?= isset($errors['name']) ? ' has-err' : '' ?>" style="grid-column:1 / -1">
          <label for="name"><?= e(__t('checkout.full_name')) ?></label>
          <input id="name" name="name" type="text" autocomplete="name" maxlength="100" required value="<?= e($oldName) ?>"<?= $invalid('name') ?>>
          <?= $err('name') ?>
        </div>
        <div class="fld<?= isset($errors['email']) ? ' has-err' : '' ?>">
          <label for="email"><?= e(__t('auth.email')) ?></label>
          <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($oldEmail) ?>"<?= $invalid('email') ?>>
          <?= $err('email') ?>
        </div>
        <div class="fld<?= isset($errors['cpf']) ? ' has-err' : '' ?>"<?= $show('BR') ?>>
          <label for="cpf">CPF</label>
          <input id="cpf" name="cpf" type="text" inputmode="numeric" autocomplete="off" placeholder="000.000.000-00" maxlength="14" required value="<?= e($oldCpf) ?>"<?= $invalid('cpf') ?: ' aria-describedby="cpf-h"' ?>>
          <p class="hint" id="cpf-h"><?= e(__t('checkout.cpf_hint')) ?></p>
          <?= $err('cpf') ?>
        </div>
      </div>

      <fieldset style="border:0;padding:0;margin:24px 0 0">
        <legend style="margin-bottom:8px;padding:0"><?= e(__t('checkout.where_live')) ?></legend>
        <div class="co-pick">
          <?php foreach (['BR' => __t('checkout.country.BR'), 'abroad' => __t('checkout.country.abroad')] as $code => $label): ?>
            <div>
              <input type="radio" name="residence" id="c-<?= $code ?>" value="<?= $code ?>" <?= $residence === $code ? 'checked' : '' ?>>
              <label for="c-<?= $code ?>"><?= e($label) ?></label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="fld mt16<?= isset($errors['country']) ? ' has-err' : '' ?>"<?= $show('abroad') ?>>
          <label for="country"><?= e(__t('checkout.which_country')) ?></label>
          <select id="country" name="country" autocomplete="country"<?= $invalid('country') ?>>
            <option value=""><?= e(__t('checkout.pick_country')) ?></option>
            <?php foreach ($countries as $code => $label): ?>
              <option value="<?= e($code) ?>" <?= $country === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('country') ?>
        </div>
      </fieldset>

      <h2 class="second" id="pagar"><?= e(__t('checkout.how_pay')) ?></h2>
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="sr-only"><?= e(__t('checkout.how_pay')) ?></legend>
        <div class="co-tabs">
          <span<?= $show('BR') ?>>
            <input type="radio" name="billing_type" id="m-pix" value="PIX" <?= $method === 'PIX' ? 'checked' : '' ?> <?= $isBr ? '' : 'disabled' ?>>
            <label for="m-pix"><?= e($pixAuto ? __t('checkout.pix_auto_label') : 'Pix') ?></label>
          </span>
          <span>
            <input type="radio" name="billing_type" id="m-card" value="CREDIT_CARD" <?= $method === 'CREDIT_CARD' ? 'checked' : '' ?>>
            <label for="m-card"><?= e(__t('checkout.card')) ?></label>
          </span>
        </div>
        <p class="hint"<?= $show('abroad') ?>><?= e(__t('checkout.abroad_card_only')) ?></p>
        <?= $err('billing_type') ?>
      </fieldset>

      <div class="co-panel" data-method-panel="PIX"<?= $method === 'PIX' ? '' : ' hidden' ?>>
        <div class="pix-box">
          <div class="pix-qr pre" aria-hidden="true"><?= icon('pix', 48) ?></div>
          <div style="flex:1 1 260px;min-width:0">
            <p class="strong"><?= e(__t($pixAuto ? 'checkout.pix_auto_title' : 'checkout.pix_how_title')) ?></p>
            <p class="small muted mt8"><?= e(__t($pixAuto ? 'checkout.pix_auto_text' : 'checkout.pix_how_text')) ?></p>
            <button type="submit" class="co-pay mt24"><?= e(__t('checkout.pix_generate', ['price' => $price])) ?></button>
          </div>
        </div>
      </div>

      <div class="co-panel" data-method-panel="CREDIT_CARD"<?= $method === 'CREDIT_CARD' ? '' : ' hidden' ?>>
        <div class="form-grid cc">
          <div class="fld full<?= isset($errors['cc_number']) ? ' has-err' : '' ?>">
            <label for="cc-num"><?= e(__t('checkout.cc_number')) ?></label>
            <input id="cc-num" name="cc_number" type="text" inputmode="numeric" autocomplete="cc-number" placeholder="0000 0000 0000 0000" maxlength="23"<?= $invalid('cc_number') ?>>
            <?= $err('cc_number') ?>
          </div>
          <div class="fld full<?= isset($errors['cc_name']) ? ' has-err' : '' ?>">
            <label for="cc-name"><?= e(__t('checkout.cc_name')) ?></label>
            <input id="cc-name" name="cc_name" type="text" autocomplete="cc-name" maxlength="100" value="<?= e(mb_strtoupper($oldName)) ?>"<?= $invalid('cc_name') ?>>
            <?= $err('cc_name') ?>
          </div>
          <div class="fld span2<?= isset($errors['cc_exp']) ? ' has-err' : '' ?>">
            <label for="cc-exp"><?= e(__t('checkout.cc_exp')) ?></label>
            <input id="cc-exp" name="cc_exp" type="text" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="7"<?= $invalid('cc_exp') ?>>
            <?= $err('cc_exp') ?>
          </div>
          <div class="fld span2<?= isset($errors['cc_cvv']) ? ' has-err' : '' ?>">
            <label for="cc-cvv"><?= e(__t('checkout.cc_cvv')) ?></label>
            <input id="cc-cvv" name="cc_cvv" type="text" inputmode="numeric" autocomplete="cc-csc" placeholder="<?= e(__t('checkout.cc_cvv_ph')) ?>" maxlength="4"<?= $invalid('cc_cvv') ?>>
            <?= $err('cc_cvv') ?>
          </div>
          <div class="fld<?= isset($errors['cc_cep']) ? ' has-err' : '' ?>">
            <label for="cc-cep"><span<?= $show('BR') ?>>CEP</span><span<?= $show('abroad') ?>><?= e(__t('checkout.cc_postal_abroad')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></span></label>
            <input id="cc-cep" name="cc_cep" type="text" autocomplete="postal-code" placeholder="<?= $isBr ? '00000-000' : '' ?>" maxlength="10" aria-describedby="cep-h"<?= $invalid('cc_cep') ?>>
            <p class="hint" id="cep-h"><span<?= $show('BR') ?>><?= e(__t('checkout.cc_cep_hint')) ?></span><span<?= $show('abroad') ?>><?= e(__t('checkout.cc_postal_hint_abroad')) ?></span></p>
            <?= $err('cc_cep') ?>
          </div>
          <div class="fld<?= isset($errors['cc_addr_number']) ? ' has-err' : '' ?>">
            <label for="cc-addr"><?= e(__t('checkout.cc_addr_number')) ?> <span class="muted"<?= $show('abroad') ?>><?= e(__t('lbl.optional')) ?></span></label>
            <input id="cc-addr" name="cc_addr_number" type="text" autocomplete="off" maxlength="10"<?= $invalid('cc_addr_number') ?>>
            <?= $err('cc_addr_number') ?>
          </div>
          <div class="fld span2<?= isset($errors['cc_phone']) ? ' has-err' : '' ?>">
            <label for="cc-tel"><?= e(__t('checkout.cc_phone')) ?></label>
            <input id="cc-tel" name="cc_phone" type="tel" autocomplete="tel" value="<?= e($user['phone'] ?: ($isBr ? '+55 ' : '+')) ?>"<?= $invalid('cc_phone') ?>>
            <?= $err('cc_phone') ?>
          </div>
          <div class="full mt8">
            <button class="co-pay" type="submit"><?= e(__t('checkout.cc_submit', ['price' => $price])) ?></button>
          </div>
          <p class="full small muted"><?= e(__t('checkout.cc_privacy')) ?></p>
          <?php if ($isMock): ?>
            <p class="full small notice"><?= e(__t('checkout.mock_card_hint', ['suffix' => MockAsaasGateway::REFUSED_SUFFIX])) ?></p>
          <?php endif; ?>
        </div>
      </div>
    </form>
    <p class="small muted mt24"><a href="<?= APP_URL ?>/dashboard"><?= e(__t('checkout.back_app')) ?></a></p>
  </section>
</div>

<script>
(function () {
  var form = document.getElementById('checkoutForm');
  function val(name) { var el = form.querySelector('input[name=' + name + ']:checked'); return el ? el.value : ''; }
  function sync() {
    var res = val('residence');
    var pix = document.getElementById('m-pix');
    var card = document.getElementById('m-card');
    // Fora do Brasil só cartão: Pix exige conta em banco brasileiro.
    pix.disabled = res !== 'BR';
    if (pix.disabled && pix.checked) card.checked = true;
    document.querySelectorAll('[data-res-show]').forEach(function (el) {
      el.hidden = el.getAttribute('data-res-show') !== res;
    });
    document.getElementById('cpf').disabled = res !== 'BR';
    document.getElementById('country').disabled = res === 'BR';
    var cep = document.getElementById('cc-cep');
    if (cep) cep.placeholder = res === 'BR' ? '00000-000' : '';
    var method = val('billing_type');
    document.querySelectorAll('[data-method-panel]').forEach(function (p) {
      var on = p.getAttribute('data-method-panel') === method;
      p.hidden = !on;
      p.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
    });
    var tel = document.getElementById('cc-tel');
    if (tel && /^\+(55)?\s?$/.test(tel.value.trim())) tel.value = res === 'BR' ? '+55 ' : '+';
  }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'residence' || e.target.name === 'billing_type') sync();
  });
  // Máscaras leves (o servidor aceita só dígitos de qualquer jeito).
  function mask(id, fn) { var el = document.getElementById(id); if (el) el.addEventListener('input', function () { el.value = fn(el.value.replace(/\D/g, '')); }); }
  mask('cpf', function (d) { d = d.slice(0, 11); return d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'); });
  mask('cc-num', function (d) { return d.slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 '); });
  mask('cc-exp', function (d) { d = d.slice(0, 4); return d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d; });
  var cepEl = document.getElementById('cc-cep');
  if (cepEl) cepEl.addEventListener('input', function () {
    if (val('residence') !== 'BR') return; // código postal estrangeiro tem letras
    var d = cepEl.value.replace(/\D/g, '').slice(0, 8);
    cepEl.value = d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
  });
  form.addEventListener('submit', function () {
    form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });
  });
  sync();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
