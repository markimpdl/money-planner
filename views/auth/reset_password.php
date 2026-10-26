<?php
// =============================================================
// OrtoFin — Redefinir senha
// Variáveis: $token, $errors
// =============================================================
$publicNav = '<a href="' . APP_URL . '/login.php" style="color:var(--ink);text-decoration:none;font-size:15px">' . e(__t('auth.login')) . '</a>';
$pageCss   = ['auth'];
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="auth-box au">
  <h1><?= e(__t('auth.reset_your_password')) ?></h1>
  <p class="au-sub"><?= e(__t('auth.password_hint')) ?></p>

  <?php if (!empty($errors)): ?>
    <div class="errors" role="alert" style="margin-bottom:20px">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= APP_URL ?>/reset_password.php?token=<?= urlencode($token) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="fld">
      <label for="password"><?= e(__t('auth.new_password')) ?></label>
      <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required autofocus>
    </div>
    <div class="fld">
      <label for="password_confirm"><?= e(__t('auth.confirm_new_password')) ?></label>
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="8" required>
    </div>
    <button type="submit" class="bp au-go"><?= e(__t('auth.save_password')) ?></button>
  </form>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
