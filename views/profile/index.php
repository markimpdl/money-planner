<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php
// ── Helpers ───────────────────────────────────────────────────
$photoUrl = !empty($user['profile_photo'])
    ? APP_URL . '/uploads/' . e($user['profile_photo'])
    : null;

// Initials for avatar placeholder (up to 2 chars)
$nameParts = explode(' ', trim($user['name']));
$initials  = strtoupper(mb_substr($nameParts[0], 0, 1));
if (count($nameParts) > 1) {
    $initials .= strtoupper(mb_substr(end($nameParts), 0, 1));
}

// Plan display — uses plan_name from JOIN; falls back to 'Free' if migration not run
$planName  = $user['plan_name'] ?? ($user['plan'] ?? 'free');
$planLabel = !empty($planName) && strtolower($planName) !== 'free'
    ? e($planName)
    : __t('profile.plan_free');
$planColor = match (strtolower($planName ?? 'free')) {
    'premium' => 'primary',
    'elite'   => 'warning',
    default   => 'secondary',
};
$planExpires = !empty($user['plan_expires_at'])
    ? date('d/m/Y', strtotime($user['plan_expires_at']))
    : null;
?>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-person-circle me-2 text-primary"></i><?= __t('profile.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('profile.subtitle') ?></p>
  </div>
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

<div class="row g-4">

  <!-- ============================================================
       LEFT — Photo + Plan
       ============================================================ -->
  <div class="col-lg-3">

    <!-- Photo card -->
    <div class="card border-0 shadow-sm text-center mb-3">
      <div class="card-body py-4">

        <!-- Avatar -->
        <div class="mb-3">
          <?php if ($photoUrl): ?>
            <img src="<?= $photoUrl ?>"
                 alt="<?= e($user['name']) ?>"
                 class="rounded-circle border"
                 style="width:100px;height:100px;object-fit:cover;">
          <?php else: ?>
            <div class="rounded-circle bg-primary bg-opacity-10 border border-primary d-inline-flex align-items-center justify-content-center"
                 style="width:100px;height:100px;font-size:2rem;font-weight:700;color:var(--bs-primary);">
              <?= e($initials) ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="fw-bold fs-6 mb-0"><?= e($user['name']) ?></div>
        <div class="text-muted small mb-3"><?= e($user['email']) ?></div>

        <!-- Photo upload form -->
        <form method="POST" action="<?= APP_URL ?>/profile.php"
              enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_photo">

          <label for="profile_photo" class="btn btn-sm btn-outline-secondary w-100 mb-2">
            <i class="bi bi-camera me-1"></i><?= __t('profile.photo_change') ?>
          </label>
          <input type="file" id="profile_photo" name="profile_photo"
                 accept="image/jpeg,image/png" class="d-none"
                 onchange="this.form.submit()">
          <div class="text-muted" style="font-size:0.7rem;"><?= __t('profile.photo_hint') ?></div>
        </form>
      </div>
    </div>

    <!-- Plan card -->
    <div class="card border-0 shadow-sm">
      <div class="card-body py-3 text-center">
        <div class="text-muted small text-uppercase fw-semibold mb-2">
          <?= __t('profile.plan_label') ?>
        </div>
        <span class="badge bg-<?= $planColor ?>-subtle text-<?= $planColor ?> border border-<?= $planColor ?>-subtle px-3 py-2 fs-6">
          <?= e($planLabel) ?>
        </span>
        <?php if ($planExpires): ?>
          <div class="text-muted small mt-1">
            <?= __t('profile.plan_expires') ?>: <?= $planExpires ?>
          </div>
        <?php endif; ?>
        <div class="text-muted small mt-2">
          <?= __t('profile.registered_at') ?>:
          <?= date('d/m/Y', strtotime($user['created_at'])) ?>
        </div>
      </div>
    </div>

  </div>

  <!-- ============================================================
       RIGHT — Forms in tabs
       ============================================================ -->
  <div class="col-lg-9">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent border-bottom">
        <ul class="nav nav-tabs card-header-tabs" id="profileTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'info' ? 'active' : '' ?>"
                    id="tab-info" data-bs-toggle="tab" data-bs-target="#pane-info"
                    type="button" role="tab">
              <i class="bi bi-person me-1"></i><?= __t('profile.tab_info') ?>
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'password' ? 'active' : '' ?>"
                    id="tab-password" data-bs-toggle="tab" data-bs-target="#pane-password"
                    type="button" role="tab">
              <i class="bi bi-lock me-1"></i><?= __t('profile.tab_password') ?>
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'privacy' ? 'active' : '' ?>"
                    id="tab-privacy" data-bs-toggle="tab" data-bs-target="#pane-privacy"
                    type="button" role="tab">
              <i class="bi bi-shield-lock me-1"></i><?= __t('profile.tab_privacy') ?>
            </button>
          </li>
        </ul>
      </div>

      <div class="card-body p-4">
        <div class="tab-content">

          <!-- ── Tab: Personal info ─────────────────────────── -->
          <div class="tab-pane fade <?= $activeTab === 'info' ? 'show active' : '' ?>"
               id="pane-info" role="tabpanel">

            <form method="POST" action="<?= APP_URL ?>/profile.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_profile">

              <!-- Name -->
              <div class="mb-3">
                <label for="name" class="form-label fw-semibold">
                  <?= __t('profile.name') ?> <span class="text-danger">*</span>
                </label>
                <input type="text" id="name" name="name" class="form-control"
                       value="<?= e($user['name']) ?>"
                       maxlength="100" required>
              </div>

              <!-- Email (read-only) -->
              <div class="mb-3">
                <label class="form-label fw-semibold"><?= __t('profile.email') ?></label>
                <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
                <div class="form-text"><?= __t('profile.email_hint') ?></div>
              </div>

              <!-- Phone -->
              <div class="mb-4">
                <label for="phone" class="form-label fw-semibold">
                  <?= __t('profile.phone') ?>
                  <span class="text-muted fw-normal"><?= __t('lbl.optional') ?></span>
                </label>
                <input type="tel" id="phone" name="phone" class="form-control"
                       value="<?= e($user['phone'] ?? '') ?>"
                       maxlength="30">
              </div>

              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i><?= __t('btn.save') ?>
              </button>
            </form>

          </div>

          <!-- ── Tab: Change password ───────────────────────── -->
          <div class="tab-pane fade <?= $activeTab === 'password' ? 'show active' : '' ?>"
               id="pane-password" role="tabpanel">

            <form method="POST" action="<?= APP_URL ?>/profile.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_password">

              <div class="mb-3">
                <label for="current_password" class="form-label fw-semibold">
                  <?= __t('profile.current_password') ?> <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock"></i></span>
                  <input type="password" id="current_password" name="current_password"
                         class="form-control" autocomplete="current-password" required>
                </div>
              </div>

              <div class="mb-3">
                <label for="new_password" class="form-label fw-semibold">
                  <?= __t('profile.new_password') ?> <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                  <input type="password" id="new_password" name="new_password"
                         class="form-control" autocomplete="new-password"
                         minlength="8" required>
                </div>
                <div class="form-text"><?= __t('auth.password_hint') ?></div>
              </div>

              <div class="mb-4">
                <label for="confirm_password" class="form-label fw-semibold">
                  <?= __t('profile.confirm_password') ?> <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                  <input type="password" id="confirm_password" name="confirm_password"
                         class="form-control" autocomplete="new-password" required>
                </div>
              </div>

              <button type="submit" class="btn btn-primary">
                <i class="bi bi-shield-check me-1"></i><?= __t('profile.btn_change_password') ?>
              </button>
            </form>

          </div>

          <!-- ── Tab: Privacy preferences ───────────────────── -->
          <div class="tab-pane fade <?= $activeTab === 'privacy' ? 'show active' : '' ?>"
               id="pane-privacy" role="tabpanel">

            <form method="POST" action="<?= APP_URL ?>/profile.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_privacy">

              <div class="mb-4">
                <h5 class="fw-bold mb-2"><?= __t('profile.privacy.analytics_title') ?></h5>
                <p class="text-muted small mb-3"><?= __t('profile.privacy.analytics_body') ?></p>

                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" role="switch"
                         name="analytics_consent" id="analytics_consent" value="1"
                         <?= !empty($user['analytics_consent_at']) ? 'checked' : '' ?>>
                  <label class="form-check-label fw-semibold" for="analytics_consent">
                    <?= __t('profile.privacy.analytics_toggle') ?>
                  </label>
                </div>

                <?php if (!empty($user['analytics_consent_at'])): ?>
                  <div class="text-muted small mt-2">
                    <i class="bi bi-check-circle text-success me-1"></i>
                    <?= __t('profile.privacy.consent_since', [
                        'date' => date('d/m/Y H:i', strtotime($user['analytics_consent_at'])),
                    ]) ?>
                  </div>
                <?php endif; ?>
              </div>

              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i><?= __t('btn.save') ?>
              </button>
            </form>

          </div>

        </div><!-- /tab-content -->
      </div>
    </div>
  </div>

</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
