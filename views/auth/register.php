<?php
// =============================================================
// OrtoFin — Criar conta
// Variáveis: $errors, $currencies (código => nome), $defaultCurrency
// =============================================================
$publicNav = '<a href="' . APP_URL . '/login.php" style="color:var(--ink);text-decoration:none;font-size:15px">' . e(__t('pub.have_account')) . '</a>';
$pageCss   = ['auth'];
$ssoIntent = 'register';
$oldLang   = old('lang', $_SESSION['lang'] ?? DEFAULT_LANGUAGE);
$oldCur    = old('currency', $defaultCurrency);
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="auth-box au">
  <h1><?= e(__t('auth.register_h')) ?></h1>
  <p class="au-sub"><?= e(__t('auth.register_sub')) ?></p>

  <?php require ROOT_PATH . '/views/auth/_sso.php'; ?>

  <?php if (!empty($errors)): ?>
    <div class="errors" role="alert" style="margin-bottom:20px">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= APP_URL ?>/register.php" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="fld">
      <label for="name"><?= e(__t('auth.name_orto')) ?></label>
      <input type="text" id="name" name="name" value="<?= old('name') ?>" autocomplete="name" maxlength="120" required autofocus>
    </div>
    <div class="fld">
      <label for="email"><?= e(__t('auth.email')) ?></label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="<?= e(__t('auth.email_ph')) ?>" autocomplete="email" required>
    </div>
    <div class="fld">
      <label for="phone"><?= e(__t('auth.phone')) ?> <span class="muted"><?= e(__t('auth.phone_optional')) ?></span></label>
      <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" autocomplete="tel" maxlength="30">
    </div>
    <div class="fld">
      <label for="password"><?= e(__t('auth.password')) ?></label>
      <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      <p class="hint"><?= e(__t('auth.password_hint')) ?></p>
    </div>
    <div class="fld">
      <label for="password_confirm"><?= e(__t('auth.confirm_password')) ?></label>
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="8" required>
    </div>
    <div class="fld">
      <label for="currency"><?= e(__t('auth.main_currency')) ?></label>
      <select id="currency" name="currency">
        <?php foreach ($currencies as $code => $name): ?>
          <option value="<?= e($code) ?>"<?= $oldCur === $code ? ' selected' : '' ?>><?= e($name) ?> (<?= e(currency_symbol($code)) ?>)</option>
        <?php endforeach; ?>
      </select>
      <p class="hint"><?= e(__t('auth.main_currency_hint')) ?></p>
    </div>
    <div class="fld">
      <label for="lang"><?= e(__t('auth.language')) ?></label>
      <select id="lang" name="lang">
        <option value="pt"<?= $oldLang === 'pt' ? ' selected' : '' ?>>Português</option>
        <option value="en"<?= $oldLang === 'en' ? ' selected' : '' ?>>English</option>
      </select>
    </div>
    <label class="chk au-consent">
      <input type="checkbox" name="consent" id="consent" value="1"<?= old('consent') === '1' ? ' checked' : '' ?> required>
      <span><?= __t('auth.consent_label', [
          'privacy' => '<a href="' . APP_URL . '/privacy.php" target="_blank" rel="noopener">' . e(__t('legal.privacy_link')) . '</a>',
          'terms'   => '<a href="' . APP_URL . '/terms.php" target="_blank" rel="noopener">' . e(__t('legal.terms_link')) . '</a>',
      ]) ?></span>
    </label>
    <button type="submit" class="bp au-go"><?= e(__t('auth.start')) ?></button>
  </form>

  <p class="au-alt"><?= e(__t('auth.have_account')) ?> <a href="<?= APP_URL ?>/login.php"><?= e(__t('auth.login')) ?></a></p>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
