<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-clipboard-data me-2 text-primary"></i><?= __t('budget.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('budget.subtitle') ?></p>
  </div>
  <?php if (!empty($unusedCategories ?? array_diff(array_keys($categories), array_column($budgets, 'category')))): ?>
    <a href="<?= APP_URL ?>/budgets.php?action=form" class="btn btn-primary">
      <i class="bi bi-plus-lg me-1"></i> <?= __t('budget.new') ?>
    </a>
  <?php endif; ?>
</div>

<!-- Nota explicativa -->
<div class="alert alert-info border-0 d-flex align-items-start gap-2 mb-3">
  <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
  <div class="small"><?= __t('budget.projection_note') ?></div>
</div>

<?php if (empty($summary)): ?>
  <div class="alert alert-light border d-flex align-items-center gap-2">
    <i class="bi bi-clipboard-x text-muted"></i>
    <span>
      <?= __t('budget.empty') ?>
      <a href="<?= APP_URL ?>/budgets.php?action=form"><?= __t('empty.first') ?></a>
    </span>
  </div>
<?php else: ?>
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th><?= __t('budget.col_category') ?></th>
              <th><?= __t('budget.col_amount') ?></th>
              <th><?= __t('lbl.equiv_aed') ?></th>
              <th><?= __t('budget.col_actual') ?></th>
              <th style="min-width:160px"><?= __t('budget.col_usage') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($summary as $row): ?>
              <?php
                $barColor = $row['pct'] >= 100 ? 'bg-danger'
                          : ($row['pct'] >= 80  ? 'bg-warning'
                          : 'bg-success');
              ?>
              <tr>
                <td>
                  <span class="badge bg-light text-dark border">
                    <?= __t($categories[$row['category']] ?? $row['category']) ?>
                  </span>
                </td>
                <td class="fw-semibold">
                  <?= number_format((float)$row['amount'], 2, ',', '.') ?>
                  <span class="text-muted small"><?= $row['currency'] ?></span>
                </td>
                <td class="text-muted small">
                  <?= number_format($row['budget_aed'], 2, ',', '.') ?> AED
                </td>
                <td class="fw-semibold <?= $row['actual_aed'] > $row['budget_aed'] ? 'text-danger' : '' ?>">
                  <?= number_format($row['actual_aed'], 2, ',', '.') ?>
                  <span class="text-muted small">AED</span>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height:8px">
                      <div class="progress-bar <?= $barColor ?>"
                           role="progressbar"
                           style="width:<?= $row['pct'] ?>%"
                           aria-valuenow="<?= $row['pct'] ?>"
                           aria-valuemin="0" aria-valuemax="100">
                      </div>
                    </div>
                    <span class="small fw-semibold <?= $row['pct'] >= 100 ? 'text-danger' : 'text-muted' ?>"
                          style="min-width:38px">
                      <?= $row['pct'] ?>%
                    </span>
                  </div>
                </td>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/budgets.php?action=form&id=<?= $row['id'] ?>"
                     class="btn btn-sm btn-outline-primary me-1">
                    <i class="bi bi-pencil"></i> <?= __t('btn.edit') ?>
                  </a>
                  <form method="POST" action="<?= APP_URL ?>/budgets.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('confirm.delete', ['name' => __t($categories[$row['category']] ?? $row['category'])])) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-trash"></i> <?= __t('btn.delete') ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php
    $unusedInPage = array_diff(array_keys($categories), array_column($summary, 'category'));
    if (!empty($unusedInPage)):
  ?>
    <div class="mt-3">
      <a href="<?= APP_URL ?>/budgets.php?action=form" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> <?= __t('budget.add_another') ?>
      </a>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
