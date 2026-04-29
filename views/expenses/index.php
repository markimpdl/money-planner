<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-arrow-down-circle me-2 text-danger"></i><?= __t('expense.title') ?></h4>
    <p class="text-muted mb-0 small"><?= __t('expense.subtitle') ?></p>
  </div>
  <div class="d-flex gap-2 align-items-center flex-wrap">
    <?php
      $baseParams       = $viewAll
          ? ['view' => 'all']
          : ['m' => $selectedMonth, 'y' => $selectedYear];
      $autoExtra        = $showAuto ? ['show_auto' => 1] : [];
      $urlToggleAuto    = APP_URL . '/expenses.php?' . http_build_query(array_merge(
          $baseParams,
          $showAuto ? [] : ['show_auto' => 1]
      ));
      $urlViewAll       = APP_URL . '/expenses.php?' . http_build_query(array_merge(
          ['view' => 'all'], $autoExtra
      ));
      $urlBackToCurrent = APP_URL . '/expenses.php' . ($showAuto ? '?show_auto=1' : '');
    ?>
    <?php if ($viewAll): ?>
      <span class="badge bg-info-subtle text-info border border-info-subtle py-2 px-3">
        <i class="bi bi-eye me-1"></i><?= __t('lbl.showing_all') ?>
      </span>
      <a href="<?= $urlBackToCurrent ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-calendar-month me-1"></i><?= __t('lbl.filter_by_month') ?>
      </a>
    <?php else: ?>
      <form method="get" action="<?= APP_URL ?>/expenses.php" class="d-flex gap-1 align-items-center">
        <?php if ($showAuto): ?><input type="hidden" name="show_auto" value="1"><?php endif; ?>
        <select name="m" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('lbl.month')) ?>">
          <?php for ($mm = 1; $mm <= 12; $mm++): ?>
            <option value="<?= $mm ?>" <?= $mm === $selectedMonth ? 'selected' : '' ?>>
              <?= __t('month.short.' . $mm) ?>
            </option>
          <?php endfor; ?>
        </select>
        <select name="y" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="<?= e(__t('lbl.year')) ?>">
          <?php foreach ($availableYears as $yy): ?>
            <option value="<?= $yy ?>" <?= $yy === $selectedYear ? 'selected' : '' ?>><?= $yy ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="<?= $urlViewAll ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-list-ul me-1"></i><?= __t('lbl.view_all') ?>
      </a>
    <?php endif; ?>

    <a href="<?= $urlToggleAuto ?>" class="btn btn-outline-secondary btn-sm">
      <?php if ($showAuto): ?>
        <i class="bi bi-eye-slash me-1"></i><?= __t('lbl.hide_auto') ?>
      <?php else: ?>
        <i class="bi bi-eye me-1"></i><?= __t('lbl.show_auto') ?>
      <?php endif; ?>
    </a>

    <a href="<?= APP_URL ?>/expenses.php?action=form" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> <?= __t('expense.new') ?>
    </a>
  </div>
</div>

<?php if (empty($expenses)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('expense.empty') ?>
      <a href="<?= APP_URL ?>/expenses.php?action=form"><?= __t('empty.first_f') ?></a>
    </span>
  </div>
<?php else: ?>
  <div class="card overflow-hidden">
    <table class="table table-hover align-middle mb-0 datatable">
          <thead class="table-light">
            <tr>
              <th><?= __t('lbl.id') ?></th>
              <th><?= __t('lbl.description') ?></th>
              <th><?= __t('expense.col_category') ?></th>
              <th><?= __t('expense.col_nature') ?></th>
              <th><?= __t('expense.col_type') ?></th>
              <th><?= __t('lbl.amount') ?></th>
              <th><?= __t('expense.col_start') ?></th>
              <th><?= __t('expense.col_end') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($expenses as $exp): ?>
              <tr class="<?= $exp['auto_generated'] ? 'text-muted' : '' ?>">
                <td class="text-muted small"><?= $exp['id'] ?></td>
                <td class="fw-semibold">
                  <?= e($exp['description']) ?>
                  <?php if ($exp['auto_generated']): ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-1 fw-normal small">
                      <i class="bi bi-robot me-1"></i><?= __t('lbl.auto_badge') ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge bg-light text-dark border">
                    <?= __t($categories[$exp['category']] ?? $exp['category']) ?>
                  </span>
                </td>
                <td>
                  <?php if (($exp['expense_nature'] ?? 'variable') === 'fixed'): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                      <i class="bi bi-lock"></i> <?= __t('expense.nature_fixed') ?>
                    </span>
                  <?php else: ?>
                    <span class="badge bg-info-subtle text-info border border-info-subtle">
                      <i class="bi bi-arrows-collapse-vertical"></i> <?= __t('expense.nature_variable') ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($exp['entry_type'] === 'recurring'): ?>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                      <i class="bi bi-arrow-repeat"></i> <?= __t('expense.type_recurring') ?>
                    </span>
                    <?php
                      $interval = (int)($exp['recurrence_interval'] ?? 1);
                      $unit     = $exp['recurrence_unit'] ?? 'month';
                      if ($interval === 1) {
                          $recurrenceText = $unit === 'month'
                              ? __t('expense.recurrence_monthly')
                              : __t('expense.recurrence_weekly');
                      } else {
                          $recurrenceText = $unit === 'month'
                              ? __t('expense.recurrence_every_months', ['n' => $interval])
                              : __t('expense.recurrence_every_weeks',  ['n' => $interval]);
                      }
                    ?>
                    <div class="text-muted small mt-1"><?= $recurrenceText ?></div>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                      <i class="bi bi-1-circle"></i> <?= __t('expense.type_unique') ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td class="fw-semibold">
                  <?= number_format((float)$exp['amount'], 2, ',', '.') ?>
                  <span class="text-muted small"><?= $exp['currency'] ?></span>
                </td>
                <td class="small"><?= date('d/m/Y', strtotime($exp['start_date'])) ?></td>
                <td class="small text-muted">
                  <?= $exp['end_date'] ? date('d/m/Y', strtotime($exp['end_date'])) : '—' ?>
                </td>
                <td class="text-end">
                  <?php if (!$exp['auto_generated']): ?>
                    <a href="<?= APP_URL ?>/expenses.php?action=form&id=<?= $exp['id'] ?>"
                       class="btn btn-sm btn-outline-primary me-1">
                      <i class="bi bi-pencil"></i> <?= __t('btn.edit') ?>
                    </a>
                  <?php endif; ?>
                  <?php
                    $confirmKey = $exp['auto_generated'] ? 'confirm.delete_auto' : 'confirm.delete';
                  ?>
                  <form method="POST" action="<?= APP_URL ?>/expenses.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t($confirmKey, ['name' => $exp['description']])) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $exp['id'] ?>">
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
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
