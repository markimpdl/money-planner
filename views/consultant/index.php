<?php
// =============================================================
// OrtoFin — Orto (assistente)
// Variáveis: $history, $pendingProposal, $pendingOptions, $side,
// $firstName, $chips, $prefill (?q= do painel, sem enviar). Comportamento em assets/js/orto.js.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$lastAssistant = null;
foreach ($history as $i => $msg) {
    if ($msg['role'] !== 'user') {
        $lastAssistant = $i;
    }
}

$ortoCfg = [
    'urls' => [
        'send'    => APP_URL . '/consultant.php?action=send',
        'confirm' => APP_URL . '/consultant.php?action=confirm',
        'cancel'  => APP_URL . '/consultant.php?action=cancel',
        'token'   => APP_URL . '/consultant.php?action=token',
        'undo'    => APP_URL . '/undo.php',
    ],
    'pending' => $pendingProposal,
    'options' => $pendingOptions,
    't' => [
        'error'     => __t('consultant.network_error'),
        'apiError'  => __t('consultant.api_error'),
        'confirm'   => __t('consultant.action.confirm'),
        'cancel'    => __t('consultant.action.cancel'),
        'confirmed' => __t('orto.confirmed'),
        'cancelled' => __t('orto.cancelled'),
        'queued'    => __t('orto.queued'),
        'queuedSt'  => __t('orto.queued_status'),
        'queueSent' => __t('orto.queue_sent'),
        'undo'      => __t('undo.button'),
        'undoUntil' => __t('orto.undo_until'),
        'options'   => __t('orto.options_label'),
    ],
];
?>

<div class="orto-page">
  <section class="card orto-chat" aria-label="<?= e(__t('orto.chat_label')) ?>">
    <header class="orto-h">
      <a class="ib sq orto-back" href="<?= APP_URL ?>/dashboard.php" aria-label="<?= e(__t('orto.back')) ?>">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.5 4 6.5 10l6 6"/></svg>
      </a>
      <span class="orto-av" aria-hidden="true">
        <img class="lg-l" src="<?= asset('assets/brand/mark-light.png') ?>" alt="">
        <img class="lg-d" src="<?= asset('assets/brand/mark-dark.png') ?>" alt="">
      </span>
      <div class="orto-id">
        <h1><?= e(__t('consultant.title')) ?></h1>
        <p class="muted small"><?= e(__t('consultant.subtitle')) ?></p>
      </div>
      <div class="orto-mini">
        <p class="muted small"><?= e(__t('orto.surplus_short', ['month' => $side['month']])) ?></p>
        <p class="num strong<?= $side['sobra_neg'] ? ' neg' : '' ?>" data-orto-sobra><?= e($side['sobra']) ?></p>
      </div>
      <div class="orto-acts">
        <form method="post" action="<?= APP_URL ?>/consultant.php?action=clear">
          <?= csrf_field() ?>
          <button type="submit" class="ib" aria-label="<?= e(__t('consultant.clear')) ?>" title="<?= e(__t('consultant.clear')) ?>"><?= icon('refresh', 16) ?></button>
        </form>
        <?= theme_toggle() ?>
      </div>
    </header>

    <div class="orto-scroll" id="ortoScroll">
      <div class="orto-log" id="ortoLog" role="log" aria-live="polite">
        <?php if (empty($history)): ?>
          <div class="msg orto"><div class="md"><?= e(__t('consultant.welcome', ['name' => $firstName])) ?></div></div>
        <?php else: ?>
          <?php foreach ($history as $i => $msg): ?>
            <?php if ($msg['role'] === 'user'): ?>
              <div class="msg me"><?= e($msg['content']) ?></div>
            <?php else: ?>
              <div class="msg orto"<?= $i === $lastAssistant ? ' data-last' : '' ?>><div class="md" data-md><?= e($msg['content']) ?></div></div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
        <div class="msg orto hidden" id="ortoTyping" aria-label="<?= e(__t('orto.thinking')) ?>">
          <span class="orto-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        </div>
      </div>
    </div>

    <div class="orto-compose">
      <div class="orto-chips" role="group" aria-label="<?= e(__t('orto.chips_label')) ?>">
        <?php foreach ($chips as $chip): ?>
          <button type="button" class="chip" data-say="<?= e($chip) ?>"><?= e($chip) ?></button>
        <?php endforeach; ?>
      </div>
      <form id="ortoForm" class="orto-form" autocomplete="off">
        <label class="sr-only" for="ortoMsg"><?= e(__t('orto.msg_label')) ?></label>
        <input id="ortoMsg" type="text" class="inp" maxlength="1000" placeholder="<?= e(__t('consultant.placeholder')) ?>" value="<?= e($prefill) ?>">
        <button type="submit" class="bp orto-send" id="ortoSend" aria-label="<?= e(__t('consultant.send')) ?>">
          <span class="orto-send-t"><?= e(__t('consultant.send')) ?></span>
          <svg class="orto-send-i" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 16V4M5 9l5-5 5 5"/></svg>
        </button>
      </form>
      <p class="muted small orto-hint"><?= e(__t('consultant.scope_hint')) ?></p>
    </div>
  </section>

  <aside class="card pad orto-side" id="ortoSide" aria-label="<?= e(__t('orto.side_label')) ?>">
    <?php require ROOT_PATH . '/views/consultant/_side.php'; ?>
  </aside>
</div>

<script type="application/json" id="ortoCfg"><?= json_encode($ortoCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= asset('assets/js/consultant-md.js') ?>"></script>
<script src="<?= asset('assets/js/orto.js') ?>"></script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
