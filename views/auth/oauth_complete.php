<?php
// =============================================================
// OrtoFin — Cadastro pelo login social, passo 2 (protótipo Signup)
// Variáveis: $provider (rótulo), $email, $form, $errors, $currencies.
// =============================================================
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="auth-box au">
  <h1><?= e(__t('sso.complete_title')) ?></h1>
  <p class="au-sub"><?= e(__t('sso.complete_sub', ['provider' => $provider, 'email' => $email])) ?></p>

  <?php if (!empty($errors)): ?>
    <div class="errors" role="alert" style="margin-bottom:20px">
      <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= APP_URL ?>/oauth_complete.php" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="fld">
      <label for="name"><?= e(__t('auth.name_orto')) ?></label>
      <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" autocomplete="name" maxlength="100" required autofocus>
    </div>
    <div class="fld">
      <label for="currency"><?= e(__t('auth.main_currency')) ?></label>
      <select id="currency" name="currency">
        <?php foreach ($currencies as $code): ?>
          <option value="<?= $code ?>"<?= $form['currency'] === $code ? ' selected' : '' ?>><?= e(__t('currency.name.' . $code)) ?> (<?= e(currency_symbol($code)) ?>)</option>
        <?php endforeach; ?>
      </select>
      <p class="hint"><?= e(__t('auth.main_currency_hint')) ?></p>
    </div>
    <div class="fld">
      <label for="lang"><?= e(__t('auth.language')) ?></label>
      <select id="lang" name="lang">
        <option value="pt"<?= $form['lang'] === 'pt' ? ' selected' : '' ?>>Português</option>
        <option value="en"<?= $form['lang'] === 'en' ? ' selected' : '' ?>>English</option>
      </select>
    </div>
    <label class="chk au-consent">
      <input type="checkbox" name="consent" value="1" required>
      <span><?= __t('auth.consent_label', [
          'privacy' => '<a href="' . APP_URL . '/privacy.php" target="_blank" rel="noopener">' . e(__t('legal.privacy_link')) . '</a>',
          'terms'   => '<a href="' . APP_URL . '/terms.php" target="_blank" rel="noopener">' . e(__t('legal.terms_link')) . '</a>',
      ]) ?></span>
    </label>
    <button type="submit" class="bp au-go"><?= e(__t('auth.start')) ?></button>
  </form>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
