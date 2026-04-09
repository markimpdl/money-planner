<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/budgets.php" class="text-decoration-none"><?= __t('budget.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $budget ? __t('budget.edit') : __t('budget.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $budget ? __t('budget.edit') : __t('budget.new') ?></h4>
</div>

<div class="row justify-content-center">
  <div class="col-lg-5">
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
              action="<?= APP_URL ?>/budgets.php?action=form<?= $budget ? '&id=' . $budget['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Categoria -->
          <div class="mb-3">
            <label class="form-label fw-semibold">
              <?= __t('budget.category_label') ?> <span class="text-danger">*</span>
            </label>

            <?php if ($budget && isset($budget['id'])): ?>
              <!-- Editando: categoria não pode ser alterada (chave de negócio) -->
              <input type="hidden" name="category" value="<?= e($budget['category']) ?>">
              <div class="form-control bg-light text-muted">
                <?= __t($categories[$budget['category']] ?? $budget['category']) ?>
                <span class="small ms-1 text-secondary">(<?= __t('budget.category_fixed') ?>)</span>
              </div>
            <?php elseif (empty($unusedCategories)): ?>
              <div class="alert alert-warning mb-0">
                <?= __t('budget.all_used') ?>
              </div>
            <?php else: ?>
              <select name="category" class="form-select" required>
                <option value=""><?= __t('lbl.none') ?></option>
                <?php foreach ($unusedCategories as $catKey): ?>
                  <option value="<?= $catKey ?>"
                    <?= ($budget['category'] ?? '') === $catKey ? 'selected' : '' ?>>
                    <?= __t($categories[$catKey]) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>

          <?php if (!empty($unusedCategories) || ($budget && isset($budget['id']))): ?>

          <!-- Valor + Moeda -->
          <div class="row g-3 mb-4">
            <div class="col-sm-7">
              <label for="amount" class="form-label fw-semibold">
                <?= __t('budget.amount_label') ?> <span class="text-danger">*</span>
              </label>
              <input type="number" id="amount" name="amount" class="form-control"
                     value="<?= e($budget['amount'] ?? '') ?>"
                     placeholder="0.00" min="0.01" step="0.01" required autofocus>
            </div>
            <div class="col-sm-5">
              <label for="currency" class="form-label fw-semibold">
                <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
              </label>
              <select id="currency" name="currency" class="form-select" required>
                <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                  <option value="<?= $cur ?>"
                    <?= ($budget['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                    <?= $cur ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= ($budget && isset($budget['id'])) ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/budgets.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

          <?php else: ?>
            <a href="<?= APP_URL ?>/budgets.php" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          <?php endif; ?>

        </form>
      </div>
    </div>

    <!-- Nota informativa -->
    <div class="card mt-3 border-0 bg-light">
      <div class="card-body py-2 px-3 small text-muted">
        <i class="bi bi-lightbulb me-1"></i>
        <?= __t('budget.form_hint') ?>
      </div>
    </div>

  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
