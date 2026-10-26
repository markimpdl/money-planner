<?php
// =============================================================
// OrtoFin — Esqueci minha senha
// =============================================================
$publicNav = '<a href="' . APP_URL . '/login.php" style="color:var(--ink);text-decoration:none;font-size:15px">' . e(__t('auth.login')) . '</a>';
$pageCss   = ['auth'];
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="auth-box au">
  <h1><?= e(__t('auth.forgot_h')) ?></h1>
  <p class="au-sub"><?= e(__t('auth.forgot_hint')) ?></p>

  <form method="POST" action="<?= APP_URL ?>/forgot_password.php" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="fld">
      <label for="email"><?= e(__t('auth.email')) ?></label>
      <input type="email" id="email" name="email" placeholder="<?= e(__t('auth.email_ph')) ?>" autocomplete="email" required autofocus>
    </div>
    <button type="submit" class="bp au-go"><?= e(__t('auth.send_reset_link')) ?></button>
  </form>

  <p class="au-alt"><?= e(__t('auth.remember_password')) ?> <a href="<?= APP_URL ?>/login.php"><?= e(__t('auth.login')) ?></a></p>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
