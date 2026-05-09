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
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <?php $badgeClass = $actionBadge[$row['action']] ?? 'bg-light text-dark'; ?>
          <tr>
            <td class="text-muted small">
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
            </td>
            <td class="fw-semibold">
              <?= e((string)($row['entity_label'] ?? '')) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
