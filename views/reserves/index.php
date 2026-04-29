<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-piggy-bank me-2 text-primary"></i><?= __t('reserve.title') ?></h4>
    <p class="text-muted mb-0 small"><?= __t('reserve.subtitle') ?></p>
  </div>
  <a href="<?= APP_URL ?>/reserves.php?action=form" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> <?= __t('reserve.new') ?>
  </a>
</div>

<!-- Card total em AED -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-primary">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="rounded-circle bg-primary bg-opacity-10 p-3 flex-shrink-0">
          <i class="bi bi-piggy-bank text-primary fs-4"></i>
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
          USD → AED: <strong><?= number_format((float)$rate['usd_to_aed'], 4) ?></strong>
          &nbsp;|&nbsp;
          BRL → AED: <strong><?= number_format((float)$rate['brl_to_aed'], 4) ?></strong>
        </div>
        <div class="small text-muted"><?= date('d/m/Y', strtotime($rate['rate_date'])) ?></div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (empty($reserves)): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <span><?= __t('reserve.empty') ?>
      <a href="<?= APP_URL ?>/reserves.php?action=form"><?= __t('empty.first_f') ?></a>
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
              <th><?= __t('reserve.col_original') ?></th>
              <th><?= __t('reserve.col_current') ?></th>
              <th><?= __t('lbl.equiv_aed') ?></th>
              <th><?= __t('reserve.col_origin') ?></th>
              <th><?= __t('yield.col_yield') ?></th>
              <th><?= __t('lbl.status') ?></th>
              <th class="text-end"><?= __t('lbl.actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reserves as $res): ?>
              <?php
                $equivAed  = $rateService->toAed((float)$res['balance'], $res['currency'], $rate ?? []);
                $variation = (float)$res['balance'] - (float)$res['original_balance'];
              ?>
              <tr class="<?= !$res['active'] ? 'text-muted' : '' ?>">
                <td class="text-muted small"><?= $res['id'] ?></td>
                <td class="fw-semibold"><?= e($res['name']) ?></td>
                <td>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    <?= __t($types[$res['reserve_type']] ?? $res['reserve_type']) ?>
                  </span>
                </td>
                <td class="small text-muted">
                  <?= number_format((float)$res['original_balance'], 2, ',', '.') ?>
                  <span class="text-muted"><?= $res['currency'] ?></span>
                </td>
                <td>
                  <div class="fw-semibold">
                    <?= number_format((float)$res['balance'], 2, ',', '.') ?>
                    <span class="text-muted small"><?= $res['currency'] ?></span>
                  </div>
                  <?php if ($variation != 0): ?>
                    <div class="small <?= $variation > 0 ? 'text-success' : 'text-danger' ?>">
                      <?= $variation > 0 ? '+' : '' ?><?= number_format($variation, 2, ',', '.') ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="small text-muted">
                  <?= ($res['currency'] !== 'AED' && $rate)
                      ? number_format($equivAed, 2, ',', '.') . ' AED'
                      : '—' ?>
                </td>
                <td>
                  <?php if ($res['from_balance']): ?>
                    <span class="badge bg-info-subtle text-info border border-info-subtle small"><?= __t('reserve.origin_balance') ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle small"><?= __t('reserve.origin_extra') ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($res['yield_enabled'])): ?>
                    <?php
                      $yieldBadge = match ($res['yield_type']) {
                          'cdi'       => 'CDI',
                          'selic'     => 'SELIC',
                          'ipca_plus' => 'IPCA+',
                          default     => __t('yield.type_badge.fixed'),
                      };
                    ?>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle small"
                          title="<?= __t('yield.badge_tooltip') ?>">
                      <i class="bi bi-graph-up-arrow me-1"></i><?= $yieldBadge ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($res['active']): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= __t('status.active_f') ?></span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><?= __t('status.inactive_f') ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/reserves.php?action=movements&id=<?= $res['id'] ?>"
                     class="btn btn-sm btn-outline-primary me-1"
                     title="<?= __t('reserve.movements_btn') ?>">
                    <i class="bi bi-list-ul"></i> <?= __t('reserve.movements_btn') ?>
                  </a>
                  <a href="<?= APP_URL ?>/reserves.php?action=form&id=<?= $res['id'] ?>"
                     class="btn btn-sm btn-outline-secondary me-1">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <?php if ($res['active']): ?>
                    <form method="POST" action="<?= APP_URL ?>/reserves.php" class="d-inline"
                          onsubmit="return confirm('<?= addslashes(__t('confirm.deactivate', ['name' => $res['name']])) ?>')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?= $res['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-warning me-1" title="<?= __t('btn.deactivate') ?>">
                        <i class="bi bi-slash-circle"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" action="<?= APP_URL ?>/reserves.php" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reactivate">
                      <input type="hidden" name="id" value="<?= $res['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-success me-1" title="<?= __t('btn.reactivate') ?>">
                        <i class="bi bi-check-circle"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="<?= APP_URL ?>/reserves.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('confirm.delete_reserve', ['name' => $res['name']])) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $res['id'] ?>">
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
