<?php
// =============================================================
// OrtoFin — Histórico
// Variáveis: $entries, $availableRanges, $availableActions,
// $availableModules, $availableSources, $selectedRange,
// $selectedAction, $selectedModule, $selectedSource,
// $selectedShowUndone, $filterQuery, $undoDays.
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$sourceLabels = [
    'all'        => __t('hist.tab_all'),
    'consultant' => __t('hist.tab_orto'),
    'manual'     => __t('hist.tab_manual'),
];
?>

<header class="ph">
  <div>
    <h1><?= e(__t('hist.title')) ?></h1>
    <p class="lead"><?= __t('hist.lead', [
        'n'    => '<strong class="num">' . count($entries) . '</strong>',
        'days' => (int)$selectedRange,
    ]) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
  </div>
</header>

<section class="card list" aria-label="<?= e(__t('hist.list_label')) ?>">
  <nav class="tabs hist-tabs" aria-label="<?= e(__t('lbl.origin')) ?>">
    <?php foreach ($availableSources as $src): ?>
      <a href="<?= APP_URL ?>/audit.php?<?= e(http_build_query($filterQuery + ['source' => $src])) ?>"
         class="<?= $selectedSource === $src ? 'on' : '' ?>"
         <?= $selectedSource === $src ? 'aria-current="page"' : '' ?>><?= e($sourceLabels[$src]) ?></a>
    <?php endforeach; ?>
  </nav>

  <form method="get" action="<?= APP_URL ?>/audit.php" class="row hist-filters">
    <input type="hidden" name="source" value="<?= e($selectedSource) ?>">
    <label class="sr-only" for="f-range"><?= e(__t('audit.filter_range')) ?></label>
    <select id="f-range" name="range" class="inp" data-autosubmit>
      <?php foreach ($availableRanges as $r): ?>
        <option value="<?= (int)$r ?>" <?= $selectedRange === (int)$r ? 'selected' : '' ?>><?= e(__t('audit.range_' . (int)$r)) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="sr-only" for="f-action"><?= e(__t('audit.filter_action')) ?></label>
    <select id="f-action" name="action" class="inp" data-autosubmit>
      <?php foreach ($availableActions as $a): ?>
        <option value="<?= e($a) ?>" <?= $selectedAction === $a ? 'selected' : '' ?>><?= e(__t('audit.action_' . $a)) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="sr-only" for="f-module"><?= e(__t('audit.filter_module')) ?></label>
    <select id="f-module" name="module" class="inp" data-autosubmit>
      <?php foreach ($availableModules as $m): ?>
        <option value="<?= e($m) ?>" <?= $selectedModule === $m ? 'selected' : '' ?>><?= e(__t('audit.module_' . $m)) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="chk hist-undone">
      <span class="sw"><input type="checkbox" name="show_undone" value="1" <?= $selectedShowUndone ? 'checked' : '' ?> data-autosubmit><span></span></span>
      <?= e(__t('audit.filter_show_undone')) ?>
    </label>
    <noscript><button class="bs bsm" type="submit"><?= e(__t('btn.filter')) ?></button></noscript>
  </form>

  <?php if (empty($entries)): ?>
    <p class="empty"><?= e(__t('audit.empty')) ?></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl num hist">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('audit.col_when')) ?></th>
            <th scope="col"><?= e(__t('lbl.origin')) ?></th>
            <th scope="col"><?= e(__t('hist.col_what')) ?></th>
            <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($entries as $row): ?>
            <tr class="<?= $row['undone'] ? 'is-undone' : '' ?>">
              <td class="c-meta muted nowrap" title="<?= e($row['when_full']) ?>"><?= e($row['when']) ?></td>
              <td class="c-meta" data-k="<?= e(__t('lbl.origin')) ?>"><?= e($row['origin']) ?></td>
              <td class="c-main">
                <?= e($row['what']) ?>
                <?php if ($row['item'] !== ''): ?><span class="sub hist-item"><?= e($row['item']) ?></span><?php endif; ?>
                <?php if (!empty($row['diff']['rows'])): ?>
                  <details class="hist-diff">
                    <summary><?= e(__t('audit.col_details')) ?></summary>
                    <table class="dtbl">
                      <thead>
                        <tr>
                          <th scope="col"><?= e(__t('audit.diff.field')) ?></th>
                          <?php if ($row['diff']['cols'] === 3): ?>
                            <th scope="col"><?= e(__t('audit.diff.before')) ?></th>
                            <th scope="col"><?= e(__t('audit.diff.after')) ?></th>
                          <?php else: ?>
                            <th scope="col"><?= e(__t('audit.diff.value')) ?></th>
                          <?php endif; ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($row['diff']['rows'] as $d): ?>
                          <tr>
                            <td class="muted"><?= e($d['label']) ?></td>
                            <?php if ($row['diff']['cols'] === 3): ?>
                              <td class="muted"><del><?= e($d['before']) ?></del></td>
                              <td><?= e($d['after']) ?></td>
                            <?php else: ?>
                              <td><?= e($d['value']) ?></td>
                            <?php endif; ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </details>
                <?php endif; ?>
              </td>
              <td class="r c-amt nowrap"><?= e($row['value']) ?></td>
              <td class="acts">
                <?php if ($row['can_undo']): ?>
                  <form method="post" action="<?= APP_URL ?>/audit.php" data-confirm="<?= e($row['confirm']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="undo">
                    <input type="hidden" name="audit_id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="range" value="<?= (int)$selectedRange ?>">
                    <input type="hidden" name="action" value="<?= e($selectedAction) ?>">
                    <input type="hidden" name="module" value="<?= e($selectedModule) ?>">
                    <input type="hidden" name="source" value="<?= e($selectedSource) ?>">
                    <?php if ($selectedShowUndone): ?><input type="hidden" name="show_undone" value="1"><?php endif; ?>
                    <button type="submit" class="bs bsm"><?= e(__t('undo.button')) ?></button>
                  </form>
                <?php elseif ($row['undone']): ?>
                  <span class="muted small"><?= e($row['undone_txt']) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <p class="hint"><?= e(__t('hist.undo_hint', ['days' => $undoDays])) ?></p>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
