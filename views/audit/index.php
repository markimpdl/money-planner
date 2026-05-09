<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
/**
 * Maps action codes to Bootstrap badge classes for the listing.
 */
$actionBadge = [
    'create' => 'bg-success-subtle text-success border border-success-subtle',
    'update' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
    'delete' => 'bg-danger-subtle text-danger border border-danger-subtle',
];
?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-clock-history me-2 text-primary"></i><?= __t('audit.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('audit.subtitle') ?></p>
  </div>
</div>

<!-- Filtros -->
<form method="get" action="<?= APP_URL ?>/audit.php" class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-sm-4 col-md-3">
        <label for="range" class="form-label small text-uppercase fw-semibold text-muted mb-1">
          <?= __t('audit.filter_range') ?>
        </label>
        <select id="range" name="range" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($availableRanges as $r): ?>
            <option value="<?= (int)$r ?>" <?= $selectedRange === (int)$r ? 'selected' : '' ?>>
              <?= __t('audit.range_' . (int)$r) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-4 col-md-3">
        <label for="action" class="form-label small text-uppercase fw-semibold text-muted mb-1">
          <?= __t('audit.filter_action') ?>
        </label>
        <select id="action" name="action" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($availableActions as $a): ?>
            <option value="<?= e($a) ?>" <?= $selectedAction === $a ? 'selected' : '' ?>>
              <?= __t('audit.action_' . $a) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-4 col-md-3">
        <label for="module" class="form-label small text-uppercase fw-semibold text-muted mb-1">
          <?= __t('audit.filter_module') ?>
        </label>
        <select id="module" name="module" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($availableModules as $m): ?>
            <option value="<?= e($m) ?>" <?= $selectedModule === $m ? 'selected' : '' ?>>
              <?= __t('audit.module_' . $m) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-4 col-md-3 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="show_undone" value="1"
                 id="show_undone" <?= $selectedShowUndone ? 'checked' : '' ?>
                 onchange="this.form.submit()">
          <label class="form-check-label small" for="show_undone">
            <?= __t('audit.filter_show_undone') ?>
          </label>
        </div>
      </div>
    </div>
  </div>
</form>

<?php if (empty($rows)): ?>
  <div class="alert alert-light border d-flex align-items-center gap-2">
    <i class="bi bi-inbox text-muted"></i>
    <span><?= __t('audit.empty') ?></span>
  </div>
<?php else: ?>
  <div class="card overflow-hidden">
    <table class="table table-hover align-middle mb-0 datatable">
      <thead class="table-light">
        <tr>
          <th style="min-width:140px"><?= __t('audit.col_when') ?></th>
          <th><?= __t('audit.col_module') ?></th>
          <th><?= __t('audit.col_action') ?></th>
          <th><?= __t('audit.col_label') ?></th>
          <th class="text-end"><?= __t('audit.col_details') ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <?php
            $badgeClass = $actionBadge[$row['action']] ?? 'bg-light text-dark';
            $isUndone   = !empty($row['undone_at']);
            $rowClass   = $isUndone ? 'text-muted' : '';
          ?>
          <tr class="<?= $rowClass ?>">
            <td class="small">
              <?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?>
            </td>
            <td>
              <span class="badge bg-light text-dark border">
                <?= __t('audit.module_' . $row['module']) ?>
              </span>
            </td>
            <td>
              <span class="badge <?= $badgeClass ?>">
                <?= __t('audit.action_' . $row['action']) ?>
              </span>
              <?php if ($isUndone): ?>
                <span class="badge bg-secondary ms-1" title="<?= e(date('d/m/Y H:i', strtotime($row['undone_at']))) ?>">
                  <i class="bi bi-arrow-counterclockwise me-1"></i><?= __t('audit.badge_undone') ?>
                </span>
              <?php endif; ?>
            </td>
            <td class="fw-semibold <?= $isUndone ? 'text-decoration-line-through' : '' ?>">
              <?= e((string)($row['entity_label'] ?? '')) ?>
            </td>
            <td class="text-end">
              <button type="button"
                      class="btn btn-sm btn-outline-secondary"
                      data-bs-toggle="modal"
                      data-bs-target="#auditDetailModal"
                      data-audit-id="<?= (int)$row['id'] ?>"
                      data-audit-label="<?= e((string)($row['entity_label'] ?? '')) ?>"
                      data-audit-action="<?= e((string)$row['action']) ?>"
                      title="<?= e(__t('audit.col_details')) ?>">
                <i class="bi bi-eye"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Modal compartilhada — conteúdo vem do detailHtmlMap via JS -->
  <div class="modal fade" id="auditDetailModal" tabindex="-1" aria-labelledby="auditDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="auditDetailModalLabel"><?= __t('audit.diff.title') ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="auditDetailMeta" class="text-muted small mb-3"></div>
          <div id="auditDetailBody"></div>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function () {
      const detailMap = <?= json_encode($detailHtmlMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
      const modalEl   = document.getElementById('auditDetailModal');
      if (!modalEl) return;

      modalEl.addEventListener('show.bs.modal', function (ev) {
          const trigger = ev.relatedTarget;
          if (!trigger) return;
          const id     = trigger.dataset.auditId;
          const label  = trigger.dataset.auditLabel || '';
          const action = trigger.dataset.auditAction || '';

          const meta = document.getElementById('auditDetailMeta');
          const body = document.getElementById('auditDetailBody');

          meta.textContent = label + ' · ' + action;
          body.innerHTML   = detailMap[id] || '';
      });
  })();
  </script>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
