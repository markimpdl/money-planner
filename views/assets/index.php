<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-building me-2 text-primary"></i><?= __t('asset.title') ?></h4>
    <p class="text-muted mb-0 small"><?= __t('asset.subtitle') ?></p>
  </div>
  <a href="<?= APP_URL ?>/assets.php?action=form" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> <?= __t('asset.new') ?>
  </a>
</div>

<!-- Cards de resumo -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-primary">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-circle bg-primary bg-opacity-10 p-3 flex-shrink-0">
          <i class="bi bi-building text-primary fs-4"></i>
        </div>
        <div>
          <div class="text-muted small"><?= __t('lbl.total_aed') ?></div>
          <div class="fw-bold fs-5"><?= number_format($totalAed, 2, ',', '.') ?> AED</div>
        </div>
      </div>
    </div>
  </div>
  <?php if ($rate): ?>
  <div class="col-md-4">
    <div class="card bg-light">
      <div class="card-body py-2 px-3">
        <div class="small text-muted"><?= __t('lbl.rate_used') ?></div>
        <div class="small">
          USD: <strong><?= number_format((float)$rate['usd_to_aed'], 4) ?></strong>
          &nbsp;|&nbsp;
          BRL: <strong><?= number_format((float)$rate['brl_to_aed'], 4) ?></strong>
          &nbsp;|&nbsp;
          INR: <strong><?= number_format((float)($rate['inr_to_aed'] ?? 0), 4) ?></strong>
          &nbsp;|&nbsp;
          EUR: <strong><?= number_format((float)($rate['eur_to_aed'] ?? 0), 4) ?></strong>
          &nbsp;|&nbsp;
          GBP: <strong><?= number_format((float)($rate['gbp_to_aed'] ?? 0), 4) ?></strong>
        </div>
        <div class="small text-muted"><?= date('d/m/Y', strtotime($rate['rate_date'])) ?></div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (empty($assets)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('asset.empty') ?>
      <a href="<?= APP_URL ?>/assets.php?action=form"><?= __t('empty.first') ?></a>
    </span>
  </div>
<?php else: ?>
  <div class="card overflow-hidden">
    <table class="table table-hover align-middle mb-0 datatable">
          <thead class="table-light">
            <tr>
              <th><?= __t('lbl.id') ?></th>
              <th><?= __t('lbl.name') ?></th>
              <th><?= __t('lbl.type') ?></th>
              <th><?= __t('asset.col_value') ?></th>
              <th><?= __t('lbl.equiv_aed') ?></th>
              <th><?= __t('asset.col_description') ?></th>
              <th><?= __t('lbl.status') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($assets as $ast): ?>
              <?php
                $equivAed = $rateService->toAed((float)$ast['value'], $ast['currency'], $rate ?? []);
              ?>
              <tr class="<?= !$ast['active'] ? 'text-muted' : '' ?>">
                <td class="text-muted small"><?= $ast['id'] ?></td>
                <td class="fw-semibold"><?= e($ast['name']) ?></td>
                <td>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    <?= __t($types[$ast['asset_type']] ?? $ast['asset_type']) ?>
                  </span>
                </td>
                <td class="fw-semibold">
                  <?= number_format((float)$ast['value'], 2, ',', '.') ?>
                  <span class="text-muted small"><?= $ast['currency'] ?></span>
                </td>
                <td class="small text-muted">
                  <?= ($ast['currency'] !== 'AED' && $rate)
                      ? number_format($equivAed, 2, ',', '.') . ' AED'
                      : '—' ?>
                </td>
                <td class="small text-muted">
                  <?= $ast['description'] ? e(mb_strimwidth($ast['description'], 0, 60, '...')) : '—' ?>
                </td>
                <td>
                  <?php if ($ast['active']): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= __t('status.active') ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><?= __t('status.inactive') ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/assets.php?action=form&id=<?= $ast['id'] ?>"
                     class="btn btn-sm btn-outline-secondary me-1">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <?php if ($ast['active']): ?>
                    <form method="POST" action="<?= APP_URL ?>/assets.php" class="d-inline"
                          onsubmit="return confirm('<?= addslashes(__t('confirm.deactivate', ['name' => $ast['name']])) ?>')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?= $ast['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-warning me-1" title="<?= __t('btn.deactivate') ?>">
                        <i class="bi bi-slash-circle"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" action="<?= APP_URL ?>/assets.php" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reactivate">
                      <input type="hidden" name="id" value="<?= $ast['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-success me-1" title="<?= __t('btn.reactivate') ?>">
                        <i class="bi bi-check-circle"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="<?= APP_URL ?>/assets.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('confirm.delete_asset', ['name' => $ast['name']])) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $ast['id'] ?>">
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
