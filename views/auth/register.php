<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card auth-card-wide card shadow">
    <div class="card-body p-4 p-sm-5">

      <div class="text-center mb-4">
        <div class="auth-logo mb-3">
          <i class="bi bi-person-plus"></i>
        </div>
        <h1 class="h4 fw-bold"><?= __t('auth.register') ?></h1>
        <p class="text-muted small"><?= APP_NAME ?></p>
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

      <form method="POST" action="<?= APP_URL ?>/register.php" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="name" class="form-label fw-semibold"><?= __t('auth.name') ?></label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" id="name" name="name" class="form-control"
                   value="<?= old('name') ?>" autocomplete="name" required autofocus>
          </div>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold"><?= __t('auth.email') ?></label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= old('email') ?>" autocomplete="email" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="phone" class="form-label fw-semibold">
            <?= __t('auth.phone') ?>
            <span class="text-muted fw-normal"><?= __t('auth.phone_optional') ?></span>
          </label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
            <input type="text" id="phone" name="phone" class="form-control"
                   value="<?= old('phone') ?>" autocomplete="tel">
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label for="password" class="form-label fw-semibold"><?= __t('auth.password') ?></label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" id="password" name="password" class="form-control"
                     autocomplete="new-password" required minlength="8">
            </div>
            <div class="form-text"><?= __t('auth.password_hint') ?></div>
          </div>
          <div class="col-sm-6">
            <label for="password_confirm" class="form-label fw-semibold">
              <?= __t('auth.confirm_password') ?>
            </label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
              <input type="password" id="password_confirm" name="password_confirm"
                     class="form-control" autocomplete="new-password" required minlength="8">
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label for="lang" class="form-label fw-semibold"><?= __t('auth.language') ?></label>
          <select id="lang" name="lang" class="form-select">
            <option value="pt" <?= (old('lang', DEFAULT_LANGUAGE) === 'pt') ? 'selected' : '' ?>>
              🇧🇷 Português
            </option>
            <option value="en" <?= (old('lang', DEFAULT_LANGUAGE) === 'en') ? 'selected' : '' ?>>
              🇺🇸 English
            </option>
          </select>
        </div>

        <div class="mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="consent" id="consent" value="1"
                   <?= old('consent') === '1' ? 'checked' : '' ?> required>
            <label class="form-check-label small" for="consent">
              <?= __t('auth.consent_label', [
                  'privacy' => '<a href="' . APP_URL . '/privacy.php" target="_blank" class="fw-semibold text-decoration-none">' . __t('legal.privacy_link') . '</a>',
                  'terms'   => '<a href="' . APP_URL . '/terms.php" target="_blank" class="fw-semibold text-decoration-none">' . __t('legal.terms_link') . '</a>',
              ]) ?>
            </label>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="bi bi-person-check me-2"></i><?= __t('auth.register') ?>
          </button>
        </div>
      </form>

      <hr class="my-4">
      <p class="text-center small mb-0">
        <?= __t('auth.have_account') ?>
        <a href="<?= APP_URL ?>/login.php" class="fw-semibold text-decoration-none">
          <?= __t('auth.login') ?>
        </a>
      </p>

    </div>
  </div>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
