<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card card shadow">
    <div class="card-body p-4 p-sm-5">

      <div class="text-center mb-4">
        <div class="auth-logo mb-3">
          <i class="bi bi-shield-lock"></i>
        </div>
        <h1 class="h4 fw-bold"><?= __t('auth.reset_your_password') ?></h1>
        <p class="text-muted small"><?= __t('auth.password_hint') ?></p>
      </div>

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
            action="<?= APP_URL ?>/reset_password.php?token=<?= urlencode($token) ?>"
            novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="password" class="form-label fw-semibold"><?= __t('auth.new_password') ?></label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" id="password" name="password" class="form-control"
                   autocomplete="new-password" required minlength="8" autofocus>
          </div>
          <div class="form-text"><?= __t('auth.password_hint') ?></div>
        </div>

        <div class="mb-4">
          <label for="password_confirm" class="form-label fw-semibold">
            <?= __t('auth.confirm_new_password') ?>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" id="password_confirm" name="password_confirm"
                   class="form-control" autocomplete="new-password" required minlength="8">
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="bi bi-check2-circle me-2"></i><?= __t('auth.save_password') ?>
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
