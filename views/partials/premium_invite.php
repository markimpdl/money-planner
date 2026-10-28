<?php
// =============================================================
// OrtoFin — Convite Premium (cartão grande, Cripto e Projeções)
// Espera: $inviteTitle, $inviteText, $premiumPlan (array|null:
// price, currency, billing_cycle).
// =============================================================
?>
<section class="card pad prem-card" aria-labelledby="inv-h">
  <p class="prem" style="margin:0"><?= e(__t('plan.premium_name')) ?></p>
  <h2 id="inv-h" class="inv-h"><?= e($inviteTitle) ?></h2>
  <p class="inv-text"><?= e($inviteText) ?></p>
  <div class="row inv-buy">
    <?php if (!empty($premiumPlan)): ?>
      <p class="num" style="margin:0">
        <span class="inv-price"><?= e(money((float)$premiumPlan['price'], (string)$premiumPlan['currency'])) ?></span>
        <span class="muted"><?= e(__t(($premiumPlan['billing_cycle'] ?? 'monthly') === 'yearly' ? 'premium.per_year' : 'premium.per_month')) ?></span>
      </p>
    <?php endif; ?>
    <a class="bp" href="<?= APP_URL ?>/plans.php"><?= e(__t('premium.cta')) ?></a>
  </div>
  <p class="muted small" style="margin-top:14px"><?= e(__t('premium.pay_methods')) ?></p>
</section>
