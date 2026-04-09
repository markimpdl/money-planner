<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/reserves.php" class="text-decoration-none"><?= __t('reserve.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $reserve ? __t('reserve.edit') : __t('reserve.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $reserve ? __t('reserve.edit') : __t('reserve.new') ?></h4>
</div>

<div class="row justify-content-center">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-body p-4">

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST"
              action="<?= APP_URL ?>/reserves.php?action=form<?= $reserve ? '&id=' . $reserve['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Nome -->
          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">
              <?= __t('lbl.name') ?> <span class="text-danger">*</span>
            </label>
            <input type="text" id="name" name="name" class="form-control"
                   value="<?= e($reserve['name'] ?? '') ?>"
                   placeholder="Ex: Fundo de emergência, Poupança viagem..."
                   maxlength="100" required autofocus>
          </div>

          <!-- Tipo -->
          <div class="mb-3">
            <label for="reserve_type" class="form-label fw-semibold">
              <?= __t('lbl.type') ?> <span class="text-danger">*</span>
            </label>
            <select id="reserve_type" name="reserve_type" class="form-select" required>
              <?php foreach ($types as $key => $i18nKey): ?>
                <option value="<?= $key ?>"
                  <?= ($reserve['reserve_type'] ?? 'other') === $key ? 'selected' : '' ?>>
                  <?= __t($i18nKey) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Saldo inicial e Moeda (apenas na criação) -->
          <?php if (!$reserve): ?>
          <div class="row g-3 mb-3">
            <div class="col-sm-7">
              <label for="balance" class="form-label fw-semibold">
                <?= __t('reserve.balance_label') ?> <span class="text-danger">*</span>
              </label>
              <input type="number" id="balance" name="balance" class="form-control"
                     value="<?= e($reserve['balance'] ?? '0.00') ?>"
                     placeholder="0.00" min="0" step="0.01" required>
              <div class="form-text"><?= __t('reserve.balance_hint') ?></div>
            </div>
            <div class="col-sm-5">
              <label for="currency" class="form-label fw-semibold">
                <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
              </label>
              <select id="currency" name="currency" class="form-select" required>
                <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                  <option value="<?= $cur ?>"
                    <?= ($reserve['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                    <?= $cur ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Origem do saldo inicial -->
          <div class="mb-4">
            <label class="form-label fw-semibold"><?= __t('reserve.from_balance_title') ?></label>
            <div class="d-flex gap-4">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="from_balance"
                       id="from_balance_no" value="0"
                       <?= !($reserve['from_balance'] ?? false) ? 'checked' : '' ?>>
                <label class="form-check-label" for="from_balance_no">
                  <?= __t('reserve.from_balance_no') ?> <span class="text-muted small"><?= __t('reserve.from_balance_no_hint') ?></span>
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="from_balance"
                       id="from_balance_yes" value="1"
                       <?= ($reserve['from_balance'] ?? false) ? 'checked' : '' ?>>
                <label class="form-check-label" for="from_balance_yes">
                  <?= __t('reserve.from_balance_yes') ?> <span class="text-muted small"><?= __t('reserve.from_balance_yes_hint') ?></span>
                </label>
              </div>
            </div>
            <div class="form-text"><?= __t('reserve.from_balance_hint') ?></div>
          </div>
          <?php else: ?>
          <!-- Edição: moeda editável, saldo via movimentações -->
          <div class="mb-3">
            <label for="currency" class="form-label fw-semibold">
              <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
            </label>
            <select id="currency" name="currency" class="form-select" required>
              <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                <option value="<?= $cur ?>"
                  <?= ($reserve['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                  <?= $cur ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="alert alert-info py-2 small mb-4">
            <i class="bi bi-info-circle me-1"></i>
            <?= str_replace(
                ':link',
                '<a href="' . APP_URL . '/reserves.php?action=movements&id=' . $reserve['id'] . '">' . __t('reserve.edit_balance_link') . '</a>',
                __t('reserve.edit_balance_info')
            ) ?>
          </div>
          <?php endif; ?>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= $reserve ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/reserves.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
