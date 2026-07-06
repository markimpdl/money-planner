<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-1">
        <li class="breadcrumb-item">
          <a href="<?= APP_URL ?>/reserves.php" class="text-decoration-none"><?= __t('reserve.title') ?></a>
        </li>
        <li class="breadcrumb-item active"><?= e($reserve['name']) ?></li>
      </ol>
    </nav>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-piggy-bank me-2 text-primary"></i><?= e($reserve['name']) ?>
    </h4>
  </div>
  <?php if ($reserve['active']): ?>
  <div class="d-flex gap-2 flex-wrap">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalDeposit">
      <i class="bi bi-plus-circle me-1"></i> <?= __t('movement.btn_deposit') ?>
    </button>
    <button class="btn btn-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#modalWithdraw">
      <i class="bi bi-arrow-right-circle me-1"></i> <?= __t('movement.btn_withdraw') ?>
    </button>
    <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalPay">
      <i class="bi bi-cash-coin me-1"></i> <?= __t('movement.btn_pay') ?>
    </button>
  </div>
  <?php endif; ?>
</div>

<!-- Cartões de resumo do saldo real -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-md-3">
    <div class="card border-primary h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('reserve.col_current') ?></div>
        <div class="fw-bold fs-5 text-primary">
          <?= number_format((float)$reserve['balance'], 2, ',', '.') ?>
          <span class="fs-6 fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('reserve.col_original') ?></div>
        <div class="fw-bold fs-5">
          <?= number_format((float)$reserve['original_balance'], 2, ',', '.') ?>
          <span class="fs-6 fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('lbl.variation') ?></div>
        <?php
          $variation = (float)$reserve['balance'] - (float)$reserve['original_balance'];
          $varClass  = $variation >= 0 ? 'text-success' : 'text-danger';
          $varIcon   = $variation >= 0 ? 'bi-arrow-up-short' : 'bi-arrow-down-short';
        ?>
        <div class="fw-bold fs-5 <?= $varClass ?>">
          <i class="bi <?= $varIcon ?>"></i>
          <?= number_format(abs($variation), 2, ',', '.') ?>
          <span class="fs-6 fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-md-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small mb-1"><?= __t('lbl.origin') ?></div>
        <div class="fw-semibold">
          <?php if ($reserve['from_balance']): ?>
            <span class="badge bg-info-subtle text-info border border-info-subtle"><?= __t('reserve.from_balance_yes') ?></span>
          <?php else: ?>
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><?= __t('reserve.from_balance_no') ?></span>
          <?php endif; ?>
        </div>
        <div class="small text-muted mt-1">
          <?= $reserve['active']
              ? '<span class="text-success">' . __t('status.active_f') . '</span>'
              : '<span class="text-secondary">' . __t('status.inactive_f') . '</span>' ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($reserve['yield_enabled']) && $yieldData['monthly_rate'] > 0): ?>
<!-- ================================================================
     YIELD PROJECTION BLOCK
     ================================================================ -->
<div class="card border-0 shadow-sm mb-4 border-start border-4 border-warning">
  <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
    <span class="fw-semibold">
      <i class="bi bi-graph-up-arrow text-warning me-2"></i><?= __t('yield.summary_title') ?>
    </span>
    <span class="badge bg-warning-subtle text-warning border border-warning-subtle small">
      <?php
        $typeBadgeKey = match ($reserve['yield_type']) {
            'cdi'       => 'yield.type_badge.cdi',
            'selic'     => 'yield.type_badge.selic',
            'ipca_plus' => 'yield.type_badge.ipca_plus',
            default     => 'yield.type_badge.fixed',
        };
      ?>
      <?= __t($typeBadgeKey) ?>
      &nbsp;·&nbsp;
      <?= number_format($yieldData['annual_rate_pct'], 2) ?>% <?= __t('yield.per_year') ?>
    </span>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-sm-4">
        <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('yield.principal_label') ?></div>
        <div class="fw-bold fs-5">
          <?= number_format($yieldData['principal'], 2, ',', '.') ?>
          <span class="text-muted small fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('yield.estimated_label') ?></div>
        <div class="fw-bold fs-5 text-success">
          + <?= number_format($yieldData['estimated_yield'], 2, ',', '.') ?>
          <span class="text-muted small fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="text-muted small text-uppercase fw-semibold mb-1"><?= __t('yield.projected_label') ?></div>
        <div class="fw-bold fs-5 text-warning">
          <?= number_format($yieldData['projected_total'], 2, ',', '.') ?>
          <span class="text-muted small fw-normal"><?= $reserve['currency'] ?></span>
        </div>
      </div>
    </div>
    <?php if (!empty($reserve['yield_start_date'])): ?>
      <div class="small text-muted">
        <i class="bi bi-calendar3 me-1"></i>
        <?= __t('yield.since', ['date' => date('d/m/Y', strtotime($reserve['yield_start_date']))]) ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="card-footer bg-warning bg-opacity-10 py-2">
    <small class="text-warning-emphasis">
      <i class="bi bi-exclamation-triangle me-1"></i>
      <?= __t('yield.disclaimer') ?>
    </small>
  </div>
</div>
<?php endif; ?>

<!-- Histórico de movimentações -->
<div class="card">
  <div class="card-header py-2">
    <span class="fw-semibold"><?= __t('movement.history') ?></span>
  </div>
  <?php if (empty($movements)): ?>
    <div class="card-body text-muted small"><?= __t('movement.empty') ?></div>
  <?php else: ?>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th><?= __t('movement.col_date') ?></th>
              <th><?= __t('movement.col_type') ?></th>
              <th><?= __t('movement.col_amount') ?></th>
              <th><?= __t('movement.col_link') ?></th>
              <th><?= __t('movement.col_notes') ?></th>
              <th class="text-end"><?= __t('movement.col_actions') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movements as $mov): ?>
              <?php
                $typeLabel = __t($movTypes[$mov['type']] ?? $mov['type']);
                switch ($mov['type']) {
                    case 'deposit':
                        $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                        $icon       = 'bi-plus-circle';
                        $sign       = '+';
                        $signClass  = 'text-success';
                        break;
                    case 'withdraw_to_balance':
                        $badgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                        $icon       = 'bi-arrow-right-circle';
                        $sign       = '−';
                        $signClass  = 'text-warning';
                        break;
                    case 'pay_with_reserve':
                    default:
                        $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                        $icon       = 'bi-cash-coin';
                        $sign       = '−';
                        $signClass  = 'text-danger';
                        break;
                }
              ?>
              <tr>
                <td class="small text-muted">
                  <?= date('d/m/Y', strtotime($mov['movement_date'])) ?>
                </td>
                <td>
                  <span class="badge <?= $badgeClass ?>">
                    <i class="bi <?= $icon ?> me-1"></i><?= $typeLabel ?>
                  </span>
                </td>
                <td class="fw-semibold <?= $signClass ?>">
                  <?= $sign ?> <?= number_format((float)$mov['amount'], 2, ',', '.') ?>
                  <span class="text-muted small fw-normal"><?= $reserve['currency'] ?></span>
                </td>
                <td class="small">
                  <?php if ($mov['income_description']): ?>
                    <span class="text-success">
                      <i class="bi bi-arrow-down-circle me-1"></i><?= e($mov['income_description']) ?>
                    </span>
                  <?php endif; ?>
                  <?php if ($mov['expense_description']): ?>
                    <?php if ($mov['income_description']): ?><br><?php endif; ?>
                    <span class="text-danger">
                      <i class="bi bi-arrow-up-circle me-1"></i><?= e($mov['expense_description']) ?>
                    </span>
                  <?php endif; ?>
                  <?php if (!$mov['income_description'] && !$mov['expense_description']): ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="small text-muted"><?= $mov['notes'] ? e($mov['notes']) : '—' ?></td>
                <td class="text-end">
                  <form method="POST" action="<?= APP_URL ?>/reserves.php" class="d-inline"
                        onsubmit="return confirm('<?= addslashes(__t('confirm.cancel_movement')) ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_movement">
                    <input type="hidden" name="id" value="<?= $reserve['id'] ?>">
                    <input type="hidden" name="movement_id" value="<?= (int)$mov['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __t('movement.btn_cancel') ?>">
                      <i class="bi bi-x-circle me-1"></i><?= __t('movement.btn_cancel') ?>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal: Depósito -->
<div class="modal fade" id="modalDeposit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= APP_URL ?>/reserves.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="deposit">
        <input type="hidden" name="id" value="<?= $reserve['id'] ?>">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-plus-circle text-success me-2"></i><?= __t('movement.deposit.title') ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('movement.deposit.source_label') ?></label>
            <div class="d-flex flex-column gap-2">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="deposit_source"
                       id="srcExtra" value="extra" checked>
                <label class="form-check-label" for="srcExtra">
                  <?= __t('movement.deposit.source_extra') ?>
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="deposit_source"
                       id="srcBalance" value="from_balance">
                <label class="form-check-label" for="srcBalance">
                  <?= __t('movement.deposit.source_balance') ?>
                </label>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.amount') ?> (<?= $reserve['currency'] ?>) <span class="text-danger">*</span></label>
            <input type="number" name="amount" class="form-control"
                   placeholder="0.00" min="0.01" step="0.01" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.date') ?> <span class="text-danger">*</span></label>
            <input type="date" name="movement_date" class="form-control"
                   value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.notes') ?> <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span></label>
            <input type="text" name="notes" class="form-control" maxlength="255"
                   placeholder="Ex: Rendimento, transferência...">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= __t('btn.cancel') ?></button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-check-lg me-1"></i> <?= __t('movement.deposit.confirm') ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Retirada para saldo -->
<div class="modal fade" id="modalWithdraw" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= APP_URL ?>/reserves.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="withdraw">
        <input type="hidden" name="id" value="<?= $reserve['id'] ?>">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-arrow-right-circle text-warning me-2"></i><?= __t('movement.withdraw.title') ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning py-2 small">
            <?= __t('movement.withdraw.warning') ?>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.amount') ?> (<?= $reserve['currency'] ?>) <span class="text-danger">*</span></label>
            <input type="number" name="amount" class="form-control"
                   placeholder="0.00" min="0.01" step="0.01"
                   max="<?= $reserve['balance'] ?>" required>
            <div class="form-text"><?= __t('movement.available', ['amount' => number_format((float)$reserve['balance'], 2, ',', '.'), 'currency' => $reserve['currency']]) ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.date') ?> <span class="text-danger">*</span></label>
            <input type="date" name="movement_date" class="form-control"
                   value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.notes') ?> <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span></label>
            <input type="text" name="notes" class="form-control" maxlength="255">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= __t('btn.cancel') ?></button>
          <button type="submit" class="btn btn-warning text-dark">
            <i class="bi bi-check-lg me-1"></i> <?= __t('movement.withdraw.confirm') ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Pagar com reserva -->
<div class="modal fade" id="modalPay" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= APP_URL ?>/reserves.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="pay_reserve">
        <input type="hidden" name="id" value="<?= $reserve['id'] ?>">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-cash-coin text-danger me-2"></i><?= __t('movement.pay.title') ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-danger py-2 small">
            <i class="bi bi-info-circle me-1"></i><?= __t('movement.pay.warning') ?>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('movement.pay.desc_label') ?> <span class="text-danger">*</span></label>
            <input type="text" name="description" class="form-control" maxlength="255"
                   placeholder="<?= __t('movement.pay.desc_placeholder') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.amount') ?> (<?= $reserve['currency'] ?>) <span class="text-danger">*</span></label>
            <input type="number" name="amount" class="form-control"
                   placeholder="0.00" min="0.01" step="0.01"
                   max="<?= $reserve['balance'] ?>" required>
            <div class="form-text"><?= __t('movement.available', ['amount' => number_format((float)$reserve['balance'], 2, ',', '.'), 'currency' => $reserve['currency']]) ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.date') ?> <span class="text-danger">*</span></label>
            <input type="date" name="movement_date" class="form-control"
                   value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold"><?= __t('lbl.notes') ?> <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span></label>
            <input type="text" name="notes" class="form-control" maxlength="255">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= __t('btn.cancel') ?></button>
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-check-lg me-1"></i> <?= __t('movement.pay.confirm') ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
