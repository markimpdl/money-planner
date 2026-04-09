<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/assets.php" class="text-decoration-none"><?= __t('asset.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $asset ? __t('asset.edit') : __t('asset.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $asset ? __t('asset.edit') : __t('asset.form_new') ?></h4>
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
              action="<?= APP_URL ?>/assets.php?action=form<?= $asset ? '&id=' . $asset['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Nome -->
          <div class="mb-3">
            <label for="name" class="form-label fw-semibold">
              <?= __t('lbl.name') ?> <span class="text-danger">*</span>
            </label>
            <input type="text" id="name" name="name" class="form-control"
                   value="<?= e($asset['name'] ?? '') ?>"
                   placeholder="<?= __t('asset.name_placeholder') ?>"
                   maxlength="100" required autofocus>
          </div>

          <!-- Tipo -->
          <div class="mb-3">
            <label for="asset_type" class="form-label fw-semibold">
              <?= __t('lbl.type') ?> <span class="text-danger">*</span>
            </label>
            <select id="asset_type" name="asset_type" class="form-select" required>
              <?php foreach ($types as $key => $i18nKey): ?>
                <option value="<?= $key ?>"
                  <?= ($asset['asset_type'] ?? 'outro') === $key ? 'selected' : '' ?>>
                  <?= __t($i18nKey) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Valor e Moeda -->
          <div class="row g-3 mb-3">
            <div class="col-sm-7">
              <label for="value" class="form-label fw-semibold">
                <?= __t('asset.value_label') ?> <span class="text-danger">*</span>
              </label>
              <input type="number" id="value" name="value" class="form-control"
                     value="<?= e($asset['value'] ?? '') ?>"
                     placeholder="0.00" min="0" step="0.01" required>
              <div class="form-text"><?= __t('asset.value_hint') ?></div>
            </div>
            <div class="col-sm-5">
              <label for="currency" class="form-label fw-semibold">
                <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
              </label>
              <select id="currency" name="currency" class="form-select" required>
                <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                  <option value="<?= $cur ?>"
                    <?= ($asset['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                    <?= $cur ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Descrição (opcional) -->
          <div class="mb-4">
            <label for="description" class="form-label fw-semibold">
              <?= __t('asset.col_description') ?> <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span>
            </label>
            <textarea id="description" name="description" class="form-control" rows="3"
                      placeholder="<?= __t('asset.desc_placeholder') ?>"><?= e($asset['description'] ?? '') ?></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= $asset ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/assets.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
