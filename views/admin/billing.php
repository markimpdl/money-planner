<?php
// =============================================================
// OrtoFin — Admin: planos e pagamentos (protótipo AdminPlanos)
// Variáveis: $features, $plan, $env, $keys, $webhook, $payments,
// $summary, $hasWebhookToken, $tokenLen, $pixMode, $whStatus, $failedEvents.
// =============================================================
require ROOT_PATH . '/views/layouts/admin_header.php';

$paidStatus = ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'];
$keyTail    = fn(string $k): string => $k === '' ? __t('admin.billing.key_missing') : __t('admin.billing.key_set', ['tail' => substr($k, -4)]);
?>

<header class="ph">
  <div>
    <h1><?= e(__t('admin.billing.title')) ?></h1>
    <p class="lead"><?= __t('admin.billing.lead', [
        'month'  => e(__t('month.long.' . (int)date('n'))),
        'amount' => '<strong class="num">' . e(money($summary['received'], 'BRL')) . '</strong>',
        'n'      => (int)$summary['attention'],
    ]) ?></p>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<div class="grid2">
  <section class="card pad" aria-labelledby="fg-h">
    <h2 id="fg-h"><?= e(__t('admin.billing.features')) ?></h2>
    <p class="sub"><?= e(__t('admin.billing.features_sub')) ?></p>
    <form method="post" action="<?= APP_URL ?>/admin/billing">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="features">
      <div class="scroll">
        <table class="tbl">
          <thead><tr>
            <th scope="col"><?= e(__t('admin.billing.feature')) ?></th>
            <th scope="col" class="r"><?= e(__t('plan.free_name')) ?></th>
            <th scope="col" class="r"><?= e(__t('plan.premium_name')) ?></th>
          </tr></thead>
          <tbody>
            <?php foreach ($features as $f):
                $name = __t('feature.' . $f['name']);
            ?>
              <tr>
                <td class="c-main"><?= e($name) ?><span class="sub"><?= e($f['name']) ?></span></td>
                <td class="r c-meta" data-k="<?= e(__t('plan.free_name')) ?>">
                  <input type="checkbox" class="chk-box" name="f[<?= (int)$f['id'] ?>][1]" value="1" aria-label="<?= e($name . ' — ' . __t('plan.free_name')) ?>" <?= (int)$f['free_on'] ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--accent)">
                </td>
                <td class="r c-meta" data-k="<?= e(__t('plan.premium_name')) ?>">
                  <input type="checkbox" name="f[<?= (int)$f['id'] ?>][<?= AdminReport::PREMIUM_PLAN_ID ?>]" value="1" aria-label="<?= e($name . ' — ' . __t('plan.premium_name')) ?>" <?= (int)$f['premium_on'] ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--accent)">
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="row mt16" style="align-items:flex-end;gap:12px">
        <div class="fld" style="max-width:220px">
          <label for="pr"><?= e(__t('admin.billing.price')) ?></label>
          <input id="pr" name="price" type="number" min="1" max="9999" step="0.01" value="<?= e(number_format((float)$plan['price'], 2, '.', '')) ?>">
        </div>
        <button class="bp" type="submit"><?= e(__t('btn.save')) ?></button>
      </div>
      <p class="hint"><?= e(__t('admin.billing.price_hint')) ?></p>
    </form>
  </section>

  <section class="card pad" aria-labelledby="as-h">
    <h2 id="as-h">Asaas</h2>
    <form method="post" action="<?= APP_URL ?>/admin/billing" data-confirm="<?= e(__t('admin.billing.env_confirm')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="environment">
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="lbl"><?= e(__t('admin.billing.environment')) ?></legend>
        <div class="env-pick">
          <?php foreach (['mock', 'sandbox', 'production'] as $opt):
              $disabled = $opt !== 'mock' && $keys[$opt] === '';
          ?>
            <span>
              <input type="radio" name="environment" id="env-<?= $opt ?>" value="<?= $opt ?>" <?= $env === $opt ? 'checked' : '' ?> <?= $disabled ? 'disabled' : '' ?>>
              <label for="env-<?= $opt ?>"><?= e(__t('admin.billing.env.' . $opt)) ?></label>
            </span>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <button class="bs bsm" type="submit"><?= e(__t('admin.billing.env_save')) ?></button>
    </form>
    <div class="mt16">
      <div class="kv"><span><?= e(__t('admin.billing.key_sandbox')) ?></span><span><?= e($keyTail($keys['sandbox'])) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.billing.key_production')) ?></span><span><?= e($keyTail($keys['production'])) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.billing.webhook')) ?></span>
        <span class="<?= !$hasWebhookToken ? 'neg' : ($webhook ? 'pos' : '') ?>">
          <?= e(!$hasWebhookToken
              ? __t('admin.billing.webhook_no_token')
              : ($webhook ? __t('admin.billing.webhook_last', ['when' => date_fmt($webhook['received_at'], true), 'event' => $webhook['event']]) : __t('admin.billing.webhook_none'))) ?>
        </span></div>
      <div class="kv"><span><?= e(__t('admin.billing.webhook_url')) ?></span><span class="small" style="word-break:break-all"><?= e(APP_URL . '/asaas_webhook') ?></span></div>
      <div class="kv"><span>Pix</span><span><?= e(__t('admin.billing.pix_rule')) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.billing.card')) ?></span><span><?= e(__t('admin.billing.card_rule')) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.billing.recurrence')) ?></span><span><?= e(__t('admin.billing.recurrence_rule')) ?></span></div>
    </div>
    <?php if ($env === 'mock'): ?><p class="notice mt16"><?= e(__t('admin.billing.mock_note')) ?></p><?php endif; ?>

    <form method="post" action="<?= APP_URL ?>/admin/billing" class="mt16">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="pix_mode">
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="lbl"><?= e(__t('admin.billing.pix_mode')) ?></legend>
        <?php foreach (['automatic', 'charge'] as $opt): ?>
          <label class="chk"><input type="radio" name="pix_mode" value="<?= $opt ?>" <?= $pixMode === $opt ? 'checked' : '' ?>> <?= e(__t('admin.billing.pix_mode.' . $opt)) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <p class="hint"><?= e(__t('admin.billing.pix_mode_hint')) ?></p>
      <button class="bs bsm" type="submit"><?= e(__t('btn.save')) ?></button>
    </form>

    <h3 class="mt16" style="font-size:15px;margin-bottom:6px"><?= e(__t('admin.billing.wh_title')) ?></h3>
    <?php if ($hasWebhookToken && ($tokenLen < 32 || $tokenLen > 255)): ?>
      <p class="neg small"><?= e(__t('admin.billing.wh_token_short')) ?></p>
    <?php endif; ?>
    <?php if ($whStatus && ($whStatus['env'] ?? '') === $env): ?>
      <p class="small <?= !empty($whStatus['missing']) || !empty($whStatus['interrupted']) || empty($whStatus['enabled']) ? 'neg' : 'pos' ?>">
        <?= e(!empty($whStatus['missing']) ? __t('admin.billing.wh_missing')
            : (!empty($whStatus['interrupted']) ? __t('admin.billing.wh_interrupted')
            : __t('admin.billing.wh_ok', ['queue' => strtolower((string)$whStatus['sendType'])]))) ?>
        <span class="muted"> · <?= e(__t('admin.billing.wh_checked_at', ['when' => date_fmt($whStatus['checked_at'], true)])) ?></span>
      </p>
    <?php endif; ?>
    <div class="row" style="gap:8px">
      <form method="post" action="<?= APP_URL ?>/admin/billing">
        <?= csrf_field() ?><input type="hidden" name="do" value="webhook_check">
        <button class="bs bsm" type="submit" <?= $env === 'mock' ? 'disabled' : '' ?>><?= e(__t('admin.billing.wh_check')) ?></button>
      </form>
      <form method="post" action="<?= APP_URL ?>/admin/billing">
        <?= csrf_field() ?><input type="hidden" name="do" value="webhook_setup">
        <button class="bp bsm" type="submit" <?= $env === 'mock' || !$hasWebhookToken ? 'disabled' : '' ?>><?= e(__t('admin.billing.wh_setup')) ?></button>
      </form>
    </div>
  </section>
</div>

<section class="card list" aria-labelledby="fe-h">
  <h2 id="fe-h"><?= e(__t('admin.billing.failed_events')) ?></h2>
  <?php if (empty($failedEvents)): ?>
    <p class="empty"><?= e(__t('admin.billing.failed_none')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <tbody>
          <?php foreach ($failedEvents as $ev): ?>
            <tr>
              <td class="c-main"><?= e($ev['event']) ?><span class="sub"><?= e((string)$ev['error']) ?></span></td>
              <td class="c-meta muted"><?= e(date_fmt($ev['received_at'], true)) ?> · <?= (int)$ev['attempts'] ?>×</td>
              <td class="acts">
                <form method="post" action="<?= APP_URL ?>/admin/billing">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="reprocess">
                  <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                  <button class="bs bsm" type="submit"><?= e(__t('admin.billing.reprocess')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="card list" aria-labelledby="cb-h">
  <h2 id="cb-h"><?= e(__t('admin.billing.recent')) ?></h2>
  <?php if (empty($payments)): ?>
    <p class="empty"><?= e(__t('subscription.no_payments')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num">
        <thead><tr>
          <th scope="col"><?= e(__t('admin.billing.col_date')) ?></th>
          <th scope="col"><?= e(__t('admin.accounts.col_account')) ?></th>
          <th scope="col"><?= e(__t('subscription.method')) ?></th>
          <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
          <th scope="col"><?= e(__t('subscription.status')) ?></th>
        </tr></thead>
        <tbody>
          <?php foreach ($payments as $p):
              $paid = in_array($p['status'], $paidStatus, true);
              $bad  = $p['failure_reason'] || in_array($p['status'], ['OVERDUE', 'REFUNDED'], true);
              $how  = $p['billing_type'] === 'PIX' ? 'Pix'
                    : (($p['country'] ?? 'BR') !== 'BR' ? __t('admin.billing.card_intl') : __t('admin.billing.card'));
              $statusTxt = $p['failure_reason'] ? __t('payment.failure.' . $p['failure_reason'])
                    : ($paid ? __t('payment.status.paid')
                    : __t('payment.status.' . (['PENDING' => 'pending', 'OVERDUE' => 'overdue', 'REFUNDED' => 'refunded', 'DELETED' => 'deleted'][$p['status']] ?? 'other')));
          ?>
            <tr>
              <td class="c-meta muted"><?= e(date_fmt($p['created_at'], true)) ?></td>
              <td class="c-main"><a href="<?= APP_URL ?>/admin/accounts?id=<?= (int)$p['user_id'] ?>" style="color:var(--ink)"><?= e($p['name']) ?></a>
                <?php if (($p['environment'] ?? '') === 'mock'): ?><span class="sub"><?= e(__t('admin.billing.env.mock')) ?></span><?php endif; ?></td>
              <td class="c-meta"><?= e($how) ?></td>
              <td class="r c-amt"><?= e(money((float)$p['value'], 'BRL')) ?></td>
              <td class="c-meta strong <?= $paid ? 'pos' : ($bad ? 'neg' : 'muted') ?>"><?= e($statusTxt) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
