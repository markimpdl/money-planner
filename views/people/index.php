<?php
// =============================================================
// OrtoFin — Pessoas
// Variáveis: $people (ativas, com month_in, month_out, month_count,
// total_count), $inactive (idem), $monthLabel, $canAdd, $canReport.
// =============================================================
$pageCss = ['people'];
require ROOT_PATH . '/views/layouts/header.php';

$initial = static fn(string $name): string => mb_strtoupper(mb_substr(trim($name), 0, 1));
?>

<header class="ph">
  <div>
    <h1><?= e(__t('ppl.title')) ?></h1>
    <p class="lead"><?= e(__t('ppl.lead')) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <?php if ($canAdd): ?>
      <a class="bp" href="<?= APP_URL ?>/people?action=form"><?= e(__t('ppl.new')) ?></a>
    <?php else: ?>
      <a class="bs" href="<?= APP_URL ?>/plans"><?= e(__t('ppl.new')) ?> <span class="prem" style="margin-left:6px"><?= e(__t('plan.premium_name')) ?></span></a>
    <?php endif; ?>
  </div>
</header>

<?php if (empty($people) && empty($inactive)): ?>
  <section class="card pad">
    <p class="empty"><?= e(__t('ppl.empty')) ?>
      <?php if ($canAdd): ?><a href="<?= APP_URL ?>/people?action=form"><?= e(__t('ppl.empty_cta')) ?></a>
      <?php else: ?><a href="<?= APP_URL ?>/plans"><?= e(__t('ppl.add_premium')) ?></a><?php endif; ?></p>
  </section>
<?php else: ?>

  <?php if (empty($people)): ?>
    <section class="card pad"><p class="empty"><?= e(__t('ppl.empty_active')) ?></p></section>
  <?php else: ?>
    <div class="grid2" role="list" aria-label="<?= e(__t('ppl.list_label')) ?>">
      <?php foreach ($people as $p): $pid = (int)$p['id']; ?>
        <section class="card ppl-card" role="listitem" aria-labelledby="ppl-<?= $pid ?>">
          <span class="ppl-av" aria-hidden="true"><?= e($initial($p['name'])) ?></span>
          <div class="ppl-body">
            <div class="between ppl-head">
              <h2 id="ppl-<?= $pid ?>"><?= e($p['name']) ?></h2>
              <div class="row ppl-acts">
                <a class="ib sq" href="<?= APP_URL ?>/people?action=form&id=<?= $pid ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $p['name']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                <form method="post" action="<?= APP_URL ?>/people" data-confirm="<?= e(__t('confirm.deactivate', ['name' => $p['name']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="deactivate">
                  <input type="hidden" name="id" value="<?= $pid ?>">
                  <button type="submit" class="bs bsm"><?= e(__t('btn.deactivate')) ?></button>
                </form>
                <form method="post" action="<?= APP_URL ?>/people" data-confirm="<?= e(__t('confirm.delete_person', ['name' => $p['name']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $pid ?>">
                  <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $p['name']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </div>
            </div>
            <p class="ppl-sub"><?= e(__t('ppl.month_of', ['month' => $monthLabel])) ?></p>
            <dl class="ppl-stats num">
              <div><dt><?= e(__t('ppl.in')) ?></dt><dd><?= e(money($p['month_in'], 'AED')) ?></dd></div>
              <div><dt><?= e(__t('ppl.out')) ?></dt><dd><?= e(money($p['month_out'], 'AED')) ?></dd></div>
              <div><dt><?= e(__t('ppl.entries')) ?></dt><dd><?= (int)$p['month_count'] ?></dd></div>
            </dl>
            <p class="small" style="margin:8px 0 0">
              <?php if ($canReport): ?><a href="<?= APP_URL ?>/people?action=report&id=<?= $pid ?>"><?= e(__t('ppl.report_link')) ?></a>
              <?php else: ?><a href="<?= APP_URL ?>/plans"><?= e(__t('ppl.report_link')) ?></a> <span class="prem"><?= e(__t('plan.premium_name')) ?></span><?php endif; ?>
            </p>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
    <p class="muted small"><?= e(__t('ppl.month_note', ['month' => $monthLabel])) ?></p>
  <?php endif; ?>

  <?php if (!empty($inactive)): ?>
    <section class="card list" aria-labelledby="ppl-in-h">
      <h2 id="ppl-in-h"><?= e(__t('ppl.inactive')) ?></h2>
      <?php foreach ($inactive as $p): $pid = (int)$p['id']; ?>
        <div class="ppl-row">
          <span><?= e($p['name']) ?> <span class="muted">· <?= e(__t('ppl.inactive_row', ['n' => (int)$p['total_count']])) ?></span></span>
          <div class="row">
            <form method="post" action="<?= APP_URL ?>/people">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="reactivate">
              <input type="hidden" name="id" value="<?= $pid ?>">
              <button type="submit" class="bs"><?= e(__t('btn.reactivate')) ?></button>
            </form>
            <a class="ib sq" href="<?= APP_URL ?>/people?action=form&id=<?= $pid ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $p['name']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
            <form method="post" action="<?= APP_URL ?>/people" data-confirm="<?= e(__t('confirm.delete_person', ['name' => $p['name']])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $pid ?>">
              <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $p['name']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
