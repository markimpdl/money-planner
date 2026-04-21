<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<?php $isLogged = auth() !== null; ?>

<?php if ($isLogged): ?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold"><i class="bi bi-shield-lock me-2 text-primary"></i><?= __t('legal.privacy.title') ?></h4>
    <p class="text-muted mb-0 small"><?= __t('legal.updated', ['date' => '21/04/2026']) ?></p>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4 p-md-5 legal-content" style="max-width: 860px;">
<?php else: ?>
<div class="auth-wrapper" style="align-items: flex-start; padding-top: 3rem; padding-bottom: 5rem;">
  <div class="auth-card auth-card-wide card shadow" style="max-width: 860px;">
    <div class="card-body p-4 p-md-5 legal-content">

      <div class="mb-4">
        <h1 class="h3 fw-bold mb-1"><?= __t('legal.privacy.title') ?></h1>
        <p class="text-muted small mb-0"><?= __t('legal.updated', ['date' => '21/04/2026']) ?></p>
      </div>
<?php endif; ?>

      <p class="lead"><?= __t('legal.privacy.intro') ?></p>

      <?php for ($i = 1; $i <= 10; $i++): ?>
        <section class="mt-4">
          <h2 class="h5 fw-bold"><?= $i ?>. <?= __t("legal.privacy.s{$i}_title") ?></h2>
          <div><?= __t("legal.privacy.s{$i}_body") ?></div>
        </section>
      <?php endfor; ?>

      <div class="mt-5 pt-3 border-top text-muted small">
        <?= __t('legal.disclaimer') ?>
      </div>

      <?php if (!$isLogged): ?>
      <div class="mt-4 text-center">
        <a href="<?= APP_URL ?>/login.php" class="text-decoration-none">
          <i class="bi bi-arrow-left me-1"></i><?= __t('legal.back_to_login') ?>
        </a>
      </div>
      <?php endif; ?>

<?php if ($isLogged): ?>
  </div>
</div>
<?php else: ?>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
