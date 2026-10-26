<?php
// =============================================================
// OrtoFin — Entrar
// =============================================================
$publicNav = '<a href="' . APP_URL . '/register.php" style="color:var(--ink);text-decoration:none;font-size:15px">' . e(__t('auth.register')) . '</a>';
$pageCss   = ['auth'];
$ssoIntent = 'login';
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="auth-box au">
  <h1><?= e(__t('auth.login_h')) ?></h1>
  <p class="au-sub"><?= e(__t('auth.login_sub')) ?></p>

  <?php require ROOT_PATH . '/views/auth/_sso.php'; ?>

  <form method="POST" action="<?= APP_URL ?>/login.php" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="fld">
      <label for="email"><?= e(__t('auth.email')) ?></label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="<?= e(__t('auth.email_ph')) ?>" autocomplete="email" required autofocus>
    </div>
    <div class="fld">
      <div class="between">
        <label for="password"><?= e(__t('auth.password')) ?></label>
        <a class="small" href="<?= APP_URL ?>/forgot_password.php"><?= e(__t('auth.forgot_password')) ?></a>
      </div>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <label class="chk">
      <input type="checkbox" name="remember_me" id="remember_me" value="1">
      <span><?= e(__t('auth.remember_me')) ?></span>
    </label>
    <button type="submit" class="bp au-go"><?= e(__t('auth.login')) ?></button>
  </form>

  <p class="au-alt"><?= e(__t('auth.no_account')) ?> <a href="<?= APP_URL ?>/register.php"><?= e(__t('auth.register')) ?></a></p>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
