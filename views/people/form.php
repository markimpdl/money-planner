<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/people.php" class="text-decoration-none"><?= __t('people.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $person ? __t('people.edit') : __t('people.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $person ? __t('people.edit') : __t('people.new') ?></h4>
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
              action="<?= APP_URL ?>/people.php?action=form<?= $person ? '&id=' . $person['id'] : '' ?>">
          <?= csrf_field() ?>

          <div class="mb-4">
            <label for="name" class="form-label fw-semibold">
              <?= __t('lbl.name') ?> <span class="text-danger">*</span>
            </label>
            <input type="text" id="name" name="name" class="form-control form-control-lg"
                   value="<?= e($person['name'] ?? '') ?>"
                   placeholder="<?= __t('people.name_placeholder') ?>" maxlength="100" required autofocus>
            <div class="form-text"><?= __t('people.name_hint') ?></div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= $person ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/people.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
