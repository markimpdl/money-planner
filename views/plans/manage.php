<?php
// =============================================================
// OrtoFin — Assinatura Premium: situação, cobranças e cancelamento
// Variáveis: $user, $plan, $current, $latest, $payments, $justPaid, $openPay.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$sub       = $current ?? $latest;
$isPremium = (int)$user['plan_id'] === WebhookProcessor::PREMIUM_PLAN_ID;
$until     = $user['plan_expires_at'] ? date_fmt($user['plan_expires_at']) : null;
$statusKey = [
    'RECEIVED' => 'paid', 'CONFIRMED' => 'paid', 'RECEIVED_IN_CASH' => 'paid',
    'PENDING' => 'pending', 'OVERDUE' => 'overdue', 'REFUNDED' => 'refunded', 'DELETED' => 'deleted',
];
?>

<?php if ($justPaid && $isPremium): ?>
  <section class="card pad" aria-labelledby="ok-h">
    <h1 id="ok-h" class="disp" style="font-size:clamp(40px,5vw,64px)"><?= e(__t('checkout.ok_title')) ?></h1>
    <p class="mt16" style="font-size:17px"><?= e(__t('checkout.ok_text', [
        'email' => $user['email'],
        'next'  => $sub && $sub['next_due_date'] ? date_fmt($sub['next_due_date']) : '—',
    ])) ?></p>
    <p class="mt24"><a class="bp blg" href="<?= APP_URL ?>/dashboard"><?= e(__t('checkout.open_dashboard')) ?></a></p>
  </section>
<?php endif; ?>

<header class="ph">
  <div>
    <h1><?= e(__t('subscription.title')) ?></h1>
    <p class="lead">
      <?php if (!$isPremium): ?>
        <?= e(__t('subscription.lead_free')) ?>
      <?php elseif (!$sub): ?>
        <?= e(__t('subscription.lead_granted')) ?>
      <?php elseif ($sub['status'] === 'canceled'): ?>
        <?= e(__t('subscription.lead_canceled', ['date' => $until ?? '—'])) ?>
      <?php elseif ($sub['status'] === 'overdue'): ?>
        <?= e(__t('subscription.lead_overdue', ['date' => $until ?? '—'])) ?>
      <?php else: ?>
        <?= __t('subscription.lead_active', [
            'price' => '<strong class="num">' . e(money((float)$sub['value'], $sub['currency'])) . '</strong>',
            'date'  => e($sub['next_due_date'] ? date_fmt($sub['next_due_date']) : '—'),
        ]) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<?php if (!empty($openPay)): ?>
  <section class="card pad" aria-labelledby="open-h" style="border-color:<?= $openPay['status'] === 'OVERDUE' ? 'var(--bad)' : 'var(--accent)' ?>">
    <h2 id="open-h"><?= e(__t($openPay['status'] === 'OVERDUE' ? 'subscription.open_overdue' : 'subscription.open_title', [
        'price' => money((float)$openPay['value'], 'BRL'),
        'date'  => date_fmt($openPay['due_date']),
    ])) ?></h2>
    <?php if (!empty($openPay['automatic'])): ?>
      <p><?= e(__t($openPay['status'] === 'OVERDUE' ? 'subscription.pix_auto_failed' : 'subscription.pix_auto_scheduled', ['date' => date_fmt($openPay['due_date'])])) ?></p>
    <?php elseif ($openPay['billing_type'] === 'PIX' && !empty($openPay['pix_payload'])): ?>
      <div class="row" style="align-items:flex-start;gap:20px">
        <?php if (!empty($openPay['pix_qr_image'])): ?>
          <img src="data:image/png;base64,<?= e($openPay['pix_qr_image']) ?>" alt="<?= e(__t('checkout.pix_qr_alt')) ?>" width="160" height="160" style="background:#fff">
        <?php endif; ?>
        <div style="flex:1 1 260px;min-width:0">
          <label class="lbl" for="openPix"><?= e(__t('checkout.pix_copy_label')) ?></label>
          <div class="row" style="flex-wrap:nowrap">
            <input class="inp" id="openPix" type="text" readonly value="<?= e($openPay['pix_payload']) ?>" style="font-size:13px">
            <button type="button" class="bs" data-copy="#openPix" data-copied="<?= e(__t('btn.copied')) ?>"><?= e(__t('btn.copy')) ?></button>
          </div>
          <p class="hint"><?= e(__t('checkout.pix_auto')) ?></p>
        </div>
      </div>
    <?php elseif (!empty($openPay['invoice_url'])): ?>
      <p><a class="bp" href="<?= e($openPay['invoice_url']) ?>" target="_blank" rel="noopener"><?= e(__t('subscription.open_invoice')) ?></a></p>
      <p class="hint"><?= e(__t('subscription.open_invoice_hint')) ?></p>
    <?php else: ?>
      <p class="muted"><?= e(__t('subscription.open_email')) ?></p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<div class="grid2">
  <section class="card pad" aria-labelledby="sub-h">
    <h2 id="sub-h"><?= e(__t('subscription.details')) ?></h2>
    <div class="kv"><span><?= e(__t('subscription.plan')) ?></span><span><?= e($isPremium ? __t('plan.premium_name') : __t('plan.free_name')) ?></span></div>
    <?php if ($sub): ?>
      <div class="kv"><span><?= e(__t('subscription.status')) ?></span><span class="<?= in_array($sub['status'], ['overdue', 'failed'], true) ? 'neg' : '' ?>"><?= e(__t('subscription.status.' . $sub['status'])) ?></span></div>
      <div class="kv"><span><?= e(__t('subscription.method')) ?></span><span>
        <?= e($sub['billing_type'] === 'PIX' ? 'Pix' : __t('checkout.card')) ?>
        <?php if ($sub['card_last4']): ?> · <?= e(($sub['card_brand'] ?? '') . ' •••• ' . $sub['card_last4']) ?><?php endif; ?>
      </span></div>
      <div class="kv"><span><?= e(__t('subscription.price')) ?></span><span><?= e(money((float)$sub['value'], $sub['currency'])) ?> / <?= e(__t('checkout.month')) ?></span></div>
    <?php endif; ?>
    <?php if ($until): ?>
      <div class="kv"><span><?= e(__t('subscription.valid_until')) ?></span><span><?= e($until) ?></span></div>
    <?php endif; ?>

    <?php if ($current && in_array($current['status'], ['active', 'overdue'], true)): ?>
      <form method="post" action="<?= APP_URL ?>/plans" class="mt16" data-confirm="<?= e(__t('subscription.cancel_confirm', ['date' => $until ?? '—'])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="bs bdanger"><?= e(__t('subscription.cancel')) ?></button>
      </form>
      <p class="hint"><?= e(__t('subscription.cancel_hint')) ?></p>
    <?php elseif ($sub && $sub['status'] === 'canceled'): ?>
      <p class="hint mt16"><?= e(__t('subscription.resubscribe_hint')) ?></p>
    <?php endif; ?>
  </section>

  <section class="card pad" aria-labelledby="inc-h">
    <h2 id="inc-h"><?= e(__t('subscription.included')) ?></h2>
    <div class="kv"><span><?= e(__t('feature.crypto_module')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.advanced_projections')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.statement_pdf')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.family_members')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.member_reports')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.debt_tracking')) ?></span><span><?= icon('check', 16) ?></span></div>
    <div class="kv"><span><?= e(__t('feature.ai_consultor')) ?></span><span><?= icon('check', 16) ?></span></div>
  </section>
</div>

<section class="card list" aria-labelledby="pay-h">
  <h2 id="pay-h"><?= e(__t('subscription.payments')) ?></h2>
  <?php if (empty($payments)): ?>
    <p class="empty"><?= e(__t('subscription.no_payments')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num">
        <thead><tr>
          <th scope="col"><?= e(__t('subscription.col_due')) ?></th>
          <th scope="col"><?= e(__t('subscription.method')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
          <th scope="col"><?= e(__t('subscription.status')) ?></th>
        </tr></thead>
        <tbody>
          <?php foreach ($payments as $p):
              $k = $statusKey[$p['status']] ?? 'other';
              $cls = $k === 'paid' ? 'pos' : (in_array($k, ['overdue', 'refunded'], true) || $p['failure_reason'] ? 'neg' : 'muted');
          ?>
            <tr>
              <td class="c-main"><?= e(date_fmt($p['due_date'])) ?></td>
              <td class="c-meta"><?= e($p['billing_type'] === 'PIX' ? 'Pix' : __t('checkout.card')) ?></td>
              <td class="r c-amt"><?= e(money((float)$p['value'], 'BRL')) ?></td>
              <td class="c-meta strong <?= $cls ?>">
                <?= e($p['failure_reason'] ? __t('payment.failure.' . $p['failure_reason']) : __t('payment.status.' . $k)) ?>
                <?php if ($p['paid_at']): ?><span class="sub"><?= e(date_fmt($p['paid_at'])) ?></span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
