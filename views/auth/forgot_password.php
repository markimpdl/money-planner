<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card card shadow">
    <div class="card-body p-4 p-sm-5">

      <div class="text-center mb-4">
        <div class="auth-logo mb-3">
          <i class="bi bi-key"></i>
        </div>
        <h1 class="h4 fw-bold"><?= __t('auth.forgot_password') ?></h1>
        <p class="text-muted small"><?= __t('auth.forgot_hint') ?></p>
      </div>

      <form method="POST" action="<?= APP_URL ?>/forgot_password.php" novalidate>
        <?= csrf_field() ?>

        <div class="mb-4">
          <label for="email" class="form-label fw-semibold"><?= __t('auth.email') ?></label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control"
                   autocomplete="email" required autofocus>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="bi bi-send me-2"></i><?= __t('auth.send_reset_link') ?>
          </button>
        </div>
      </form>

      <hr class="my-4">
      <p class="text-center small mb-0">
        <?= __t('auth.remember_password') ?>
        <a href="<?= APP_URL ?>/login.php" class="fw-semibold text-decoration-none">
          <?= __t('auth.login') ?>
        </a>
      </p>

    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
