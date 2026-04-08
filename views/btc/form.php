<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/btc.php" class="text-decoration-none">BTC</a>
      </li>
      <li class="breadcrumb-item active"><?= $holding ? __t('btc.edit') : __t('btc.form_new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold">
    <i class="bi bi-currency-bitcoin text-warning me-1"></i>
    <?= $holding ? __t('btc.edit') : __t('btc.form_new') ?>
  </h4>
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
              action="<?= APP_URL ?>/btc.php?action=form<?= $holding ? '&id=' . $holding['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Quantidade BTC -->
          <div class="mb-3">
            <label for="amount_btc" class="form-label fw-semibold">
              <?= __t('btc.amount_label') ?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="bi bi-currency-bitcoin text-warning"></i>
              </span>
              <input type="number" id="amount_btc" name="amount_btc" class="form-control"
                     value="<?= e($holding['amount_btc'] ?? '') ?>"
                     placeholder="0.00000000"
                     min="0.00000001" step="0.00000001" required autofocus>
            </div>
            <div class="form-text"><?= __t('btc.amount_hint') ?></div>
          </div>

          <!-- Preço de compra em USD -->
          <div class="mb-3">
            <label for="purchase_price_usd" class="form-label fw-semibold">
              <?= __t('btc.buy_price_label') ?> <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input type="number" id="purchase_price_usd" name="purchase_price_usd"
                     class="form-control"
                     value="<?= e($holding['purchase_price_usd'] ?? '') ?>"
                     placeholder="0.00" min="0" step="0.01" required>
            </div>
            <div class="form-text"><?= __t('btc.buy_price_hint') ?></div>
          </div>

          <!-- Data de compra -->
          <div class="mb-3">
            <label for="purchase_date" class="form-label fw-semibold">
              <?= __t('btc.buy_date_label') ?> <span class="text-danger">*</span>
            </label>
            <input type="date" id="purchase_date" name="purchase_date" class="form-control"
                   value="<?= e($holding['purchase_date'] ?? date('Y-m-d')) ?>"
                   required>
          </div>

          <!-- Notas -->
          <div class="mb-4">
            <label for="notes" class="form-label fw-semibold">
              <?= __t('btc.col_notes') ?> <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span>
            </label>
            <input type="text" id="notes" name="notes" class="form-control"
                   value="<?= e($holding['notes'] ?? '') ?>"
                   placeholder="<?= __t('btc.notes_placeholder') ?>"
                   maxlength="255">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-warning text-dark">
              <i class="bi bi-check-lg me-1"></i>
              <?= $holding ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/btc.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
