<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card card shadow">
    <div class="card-body p-4 p-sm-5">

      <div class="text-center mb-4">
        <div class="auth-logo mb-3">
          <i class="bi bi-wallet2"></i>
        </div>
        <h1 class="h4 fw-bold"><?= APP_NAME ?></h1>
        <p class="text-muted small"><?= __t('auth.subtitle') ?></p>
      </div>

      <form method="POST" action="<?= APP_URL ?>/login.php" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold"><?= __t('auth.email') ?></label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= old('email') ?>" autocomplete="email" required autofocus>
          </div>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label d-flex justify-content-between">
            <span class="fw-semibold"><?= __t('auth.password') ?></span>
            <a href="<?= APP_URL ?>/forgot_password.php" class="small text-decoration-none">
              <?= __t('auth.forgot_password') ?>
            </a>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" id="password" name="password" class="form-control"
                   autocomplete="current-password" required>
          </div>
        </div>

        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember_me" id="remember_me" value="1">
            <label class="form-check-label text-muted small" for="remember_me">
              <?= __t('auth.remember_me') ?>
            </label>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="bi bi-box-arrow-in-right me-2"></i><?= __t('auth.login') ?>
          </button>
        </div>
      </form>

      <hr class="my-4">
      <p class="text-center small mb-0">
        <?= __t('auth.no_account') ?>
        <a href="<?= APP_URL ?>/register.php" class="fw-semibold text-decoration-none">
          <?= __t('auth.register') ?>
        </a>
      </p>

    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
