<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-people me-2 text-primary"></i><?= __t('people.title') ?></h4>
    <p class="text-muted mb-0 small"><?= __t('people.subtitle') ?></p>
  </div>
  <a href="<?= APP_URL ?>/people.php?action=form" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> <?= __t('people.new') ?>
  </a>
</div>

<?php if (empty($people)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('people.empty') ?>
      <a href="<?= APP_URL ?>/people.php?action=form"><?= __t('empty.first_f') ?></a>
    </span>
  </div>
<?php else: ?>
  <div class="card overflow-hidden">
    <table class="table table-hover align-middle mb-0 datatable">
          <thead class="table-light">
            <tr>
              <th><?= __t('lbl.id') ?></th>
              <th><?= __t('lbl.name') ?></th>
              <th><?= __t('lbl.status') ?></th>
              <th><?= __t('lbl.created') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($people as $p): ?>
              <tr class="<?= !$p['active'] ? 'text-muted' : '' ?>">
                <td class="text-muted small"><?= $p['id'] ?></td>
                <td class="fw-semibold"><?= e($p['name']) ?></td>
                <td>
                  <?php if ($p['active']): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= __t('status.active') ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><?= __t('status.inactive') ?></span>
                  <?php endif; ?>
                </td>
                <td class="small text-muted"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/people.php?action=form&id=<?= $p['id'] ?>"
                     class="btn btn-sm btn-outline-primary me-1">
                    <i class="bi bi-pencil"></i> <?= __t('btn.edit') ?>
                  </a>
                  <?php if ($p['active']): ?>
                    <form method="POST" action="<?= APP_URL ?>/people.php" class="d-inline"
                          onsubmit="return confirm('<?= addslashes(__t('confirm.deactivate', ['name' => $p['name']])) ?>')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?= $p['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-warning me-1" title="<?= __t('btn.deactivate') ?>">
                        <i class="bi bi-slash-circle"></i> <?= __t('btn.deactivate') ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" action="<?= APP_URL ?>/people.php" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reactivate">
                      <input type="hidden" name="id" value="<?= $p['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-success me-1" title="<?= __t('btn.reactivate') ?>">
                        <i class="bi bi-check-circle"></i> <?= __t('btn.reactivate') ?>
                      </button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="<?= APP_URL ?>/people.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('confirm.delete_person', ['name' => $p['name']])) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __t('btn.delete') ?>">
                      <i class="bi bi-trash"></i>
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
