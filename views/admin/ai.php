<?php
// =============================================================
// OrtoFin — Admin: IA e Orto (protótipo AdminIA)
// Variáveis: $primary, $fallbacks, $temp, $maxTokens, $actions, $limits,
// $instructions, $metrics, $lastSave, $hasKey, $testMsg, $testResult.
// Configurações ficam em app_settings (llm.*); sem elas, vale o .env.
// =============================================================
require ROOT_PATH . '/views/layouts/admin_header.php';

$tempVal = is_numeric($temp) ? (float)$temp : 0.2;
$actionLabels = [
    'create'    => ['admin.ai.act_create', 'admin.ai.act_create_d'],
    'assets'    => ['admin.ai.act_assets', 'admin.ai.act_assets_d'],
    'delete'    => ['admin.ai.act_delete', 'admin.ai.act_delete_d'],
    'balance'   => ['admin.ai.act_balance', 'admin.ai.act_balance_d'],
    'prefilter' => ['admin.ai.act_prefilter', 'admin.ai.act_prefilter_d'],
];
$fbRows = array_merge($fallbacks, ['']); // linha vazia para adicionar
?>

<header class="ph">
  <div>
    <h1><?= e(__t('admin.ai.title')) ?></h1>
    <p class="lead"><?= e(__t('admin.ai.lead')) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <?php if ($lastSave): ?><span class="small muted"><?= e(__t('admin.ai.last_save', ['when' => date_fmt($lastSave['updated_at'], true), 'who' => $lastSave['name'] ?? '—'])) ?></span><?php endif; ?>
    <button class="bp" type="submit" form="aiForm"><?= e(__t('admin.ai.save')) ?></button>
  </div>
</header>

<?php if (!$hasKey): ?>
  <p class="notice"><?= e(__t('admin.ai.no_key')) ?></p>
<?php endif; ?>

<section class="card kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))" aria-label="<?= e(__t('admin.ai.last24')) ?>">
  <div><p class="k"><?= e(__t('admin.ai.m_calls')) ?></p><p class="v"><?= e(num_fmt($metrics['calls'], 0)) ?></p></div>
  <div><p class="k"><?= e(__t('admin.ai.m_errors')) ?></p><p class="v"><?= e(num_fmt($metrics['error_pct'], 1)) ?>%</p></div>
  <div><p class="k"><?= e(__t('admin.ai.m_fallback')) ?></p><p class="v"><?= e(num_fmt($metrics['fallback_pct'], 1)) ?>%</p></div>
  <div><p class="k"><?= e(__t('admin.ai.m_latency')) ?></p><p class="v"><?= $metrics['p50_ms'] !== null ? e(num_fmt($metrics['p50_ms'] / 1000, 1)) . ' s' : '—' ?></p></div>
</section>

<form method="post" action="<?= APP_URL ?>/admin/ai.php" id="aiForm" class="stack">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="save">
  <div class="grid2">
    <section class="card pad" aria-labelledby="md-h">
      <h2 id="md-h"><?= e(__t('admin.ai.models')) ?></h2>
      <div class="fld">
        <label for="model"><?= e(__t('admin.ai.primary')) ?></label>
        <input id="model" name="model" type="text" required value="<?= e($primary) ?>" spellcheck="false" autocomplete="off">
      </div>
      <p class="lbl mt16"><?= e(__t('admin.ai.fallbacks')) ?></p>
      <?php foreach ($fbRows as $i => $fb): ?>
        <div class="fb-row">
          <label class="sr-only" for="fb<?= $i ?>"><?= e(__t('admin.ai.fallback_n', ['n' => $i + 1])) ?></label>
          <span class="small muted"><?= $i + 1 ?>.</span>
          <input class="inp" id="fb<?= $i ?>" name="fallbacks[]" type="text" value="<?= e($fb) ?>" spellcheck="false" autocomplete="off"
                 placeholder="<?= $fb === '' ? e(__t('admin.ai.fallback_add')) : '' ?>">
          <?php if ($fb !== ''): ?>
            <span class="row" style="flex:none;gap:6px">
              <button type="submit" class="bs bsm" name="move" value="up:<?= $i ?>" <?= $i === 0 ? 'disabled' : '' ?>><?= e(__t('admin.ai.up')) ?></button>
              <button type="submit" class="bs bsm" name="move" value="down:<?= $i ?>" <?= $i === count($fallbacks) - 1 ? 'disabled' : '' ?>><?= e(__t('admin.ai.down')) ?></button>
            </span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <p class="hint"><?= e(__t('admin.ai.fallback_hint')) ?></p>
      <div class="grid2 mt16">
        <div class="fld">
          <label for="tp"><?= e(__t('admin.ai.temperature')) ?>: <output id="tpOut" for="tp"><?= e(num_fmt($tempVal, 1)) ?></output></label>
          <input id="tp" name="temperature" type="range" min="0" max="1" step="0.1" value="<?= e((string)$tempVal) ?>"
                 style="width:100%;height:40px;padding:0;border:0;accent-color:var(--accent)"
                 oninput="document.getElementById('tpOut').value=this.value.replace('.', ',')">
        </div>
        <div class="fld">
          <label for="mt"><?= e(__t('admin.ai.max_tokens')) ?></label>
          <input id="mt" name="max_tokens" type="number" min="200" max="8000" step="100" value="<?= (int)$maxTokens ?>">
        </div>
      </div>
      <p class="hint"><?= e(__t('admin.ai.temp_hint')) ?></p>
    </section>

    <section class="card pad" aria-labelledby="ac-h">
      <h2 id="ac-h"><?= e(__t('admin.ai.actions')) ?></h2>
      <?php foreach ($actionLabels as $key => [$title, $desc]): ?>
        <div class="between" style="padding:10px 0;border-top:1px solid var(--line);flex-wrap:nowrap">
          <div>
            <p class="strong" id="act-<?= $key ?>"><?= e(__t($title)) ?></p>
            <p class="small muted"><?= e(__t($desc)) ?></p>
          </div>
          <span class="sw"><input type="checkbox" role="switch" name="action_<?= $key ?>" value="1" aria-labelledby="act-<?= $key ?>" <?= $actions[$key] ? 'checked' : '' ?>><span></span></span>
        </div>
      <?php endforeach; ?>
      <div class="grid2 mt16">
        <div class="fld">
          <label for="lf"><?= e(__t('admin.ai.limit_free')) ?></label>
          <input id="lf" name="limit_free" type="number" min="0" max="10000" value="<?= (int)$limits['free'] ?>">
        </div>
        <div class="fld">
          <label for="lp"><?= e(__t('admin.ai.limit_premium')) ?></label>
          <input id="lp" name="limit_premium" type="number" min="0" max="10000" value="<?= (int)$limits['premium'] ?>">
        </div>
      </div>
      <p class="hint"><?= e(__t('admin.ai.limit_hint')) ?></p>
    </section>
  </div>

  <section class="card pad" aria-labelledby="sp-h">
    <h2 id="sp-h"><?= e(__t('admin.ai.instructions')) ?></h2>
    <label class="sr-only" for="sys"><?= e(__t('admin.ai.instructions')) ?></label>
    <textarea class="inp" id="sys" name="instructions" rows="5" maxlength="2000" placeholder="<?= e(__t('admin.ai.instructions_ph')) ?>"><?= e($instructions) ?></textarea>
    <p class="hint"><?= e(__t('admin.ai.instructions_hint')) ?></p>
  </section>
</form>

<section class="card pad" aria-labelledby="ts-h">
  <h2 id="ts-h"><?= e(__t('admin.ai.test')) ?></h2>
  <form method="post" action="<?= APP_URL ?>/admin/ai.php" class="row">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="test">
    <label class="sr-only" for="tm"><?= e(__t('admin.ai.test_label')) ?></label>
    <input class="inp" id="tm" name="message" type="text" maxlength="500" style="flex:1 1 280px" value="<?= e($testMsg !== '' ? $testMsg : __t('admin.ai.test_example')) ?>">
    <button class="bp" type="submit"><?= e(__t('admin.ai.test_btn')) ?></button>
  </form>
  <p class="hint"><?= e(__t('admin.ai.test_hint')) ?></p>
  <?php if ($testResult !== null): ?>
    <pre class="mono-out"><code><?= e($testResult['json'] !== null
        ? json_encode($testResult['json'] + ['model' => $testResult['model'], 'latency_ms' => $testResult['latency_ms']], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : __t('admin.ai.test_failed')) ?></code></pre>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
