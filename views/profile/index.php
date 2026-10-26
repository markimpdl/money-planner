<?php
// =============================================================
// OrtoFin — Perfil e preferências
// Variáveis: $user, $errors, $photoUrl, $initials, $isPremium,
// $planLabel, $planPrice, $planCycle, $planExpires, $currencies,
// $languages, $themes, $selectedCurrency, $selectedLanguage,
// $selectedTheme, $analyticsOn, $analyticsSince, $identities, $hasPassword.
// $identities: lista de ['label' => 'Google', 'email' => ?string,
// 'connected' => bool, 'connect_url' => ?string, 'provider' => 'google'].
// =============================================================
require ROOT_PATH . '/views/layouts/header.php';

$langNames = ['pt' => 'Português', 'en' => 'English'];
?>

<header class="ph">
  <div>
    <h1><?= e(__t('prof.title')) ?></h1>
    <p class="lead"><?= e($user['name']) ?> · <?= e(__t('prof.lead_plan', ['plan' => $planLabel])) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
  </div>
</header>

<?php if (!empty($errors)): ?>
  <div class="errors" role="alert">
    <ul>
      <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="prof">

  <!-- Dados pessoais -->
  <section class="psec" id="dados" aria-labelledby="h-dados">
    <div class="psec-intro">
      <h2 id="h-dados"><?= e(__t('prof.sec_data')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_data_sub')) ?></p>
    </div>
    <div class="card pad">
      <form method="post" action="<?= APP_URL ?>/profile.php" enctype="multipart/form-data" class="pphoto">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_photo">
        <?php if ($photoUrl): ?>
          <img src="<?= e($photoUrl) ?>" alt="" class="pavatar">
        <?php else: ?>
          <span class="pavatar" aria-hidden="true"><?= e($initials) ?></span>
        <?php endif; ?>
        <div>
          <input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png" class="sr-only" data-autosubmit>
          <label for="profile_photo" class="bs pfile"><?= e(__t('prof.photo_change')) ?></label>
          <noscript><button type="submit" class="bs bsm"><?= e(__t('prof.photo_send')) ?></button></noscript>
          <p class="hint"><?= e(__t('prof.photo_hint')) ?></p>
        </div>
      </form>

      <form method="post" action="<?= APP_URL ?>/profile.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="pgrid2">
          <div class="fld pfull">
            <label for="p-name"><?= e(__t('prof.name')) ?></label>
            <input id="p-name" type="text" name="name" value="<?= e($user['name']) ?>" maxlength="100" required autocomplete="name">
          </div>
          <div class="fld">
            <label for="p-email"><?= e(__t('profile.email')) ?></label>
            <input id="p-email" type="email" value="<?= e($user['email']) ?>" disabled aria-describedby="p-email-hint">
            <p class="hint" id="p-email-hint"><?= e(__t('profile.email_hint')) ?></p>
          </div>
          <div class="fld">
            <label for="p-phone"><?= e(__t('profile.phone')) ?> <span class="muted"><?= e(__t('lbl.optional')) ?></span></label>
            <input id="p-phone" type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" maxlength="30" autocomplete="tel">
          </div>
        </div>
        <button type="submit" class="bp mt16"><?= e(__t('prof.save')) ?></button>
      </form>
    </div>
  </section>

  <?php if (!empty($identities)): ?>
  <!-- Contas conectadas -->
  <section class="psec" id="contas" aria-labelledby="h-contas">
    <div class="psec-intro">
      <h2 id="h-contas"><?= e(__t('prof.sec_accounts')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_accounts_sub')) ?></p>
    </div>
    <div class="card pad">
      <?php foreach ($identities as $idn): ?>
        <div class="between prow">
          <div>
            <p class="strong"><?= e((string)($idn['label'] ?? $idn['provider'] ?? '')) ?></p>
            <p class="muted small">
              <?= e(!empty($idn['connected'])
                  ? __t('prof.acc_connected') . (!empty($idn['email']) ? ' · ' . $idn['email'] : '')
                  : __t('prof.acc_not_connected')) ?>
            </p>
          </div>
          <?php if (!empty($idn['connected'])): ?>
            <form method="post" action="<?= APP_URL ?>/profile.php"
                  data-confirm="<?= e(__t('prof.acc_disconnect_confirm', ['provider' => (string)($idn['label'] ?? '')])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="disconnect_identity">
              <input type="hidden" name="provider" value="<?= e((string)($idn['provider'] ?? '')) ?>">
              <button type="submit" class="bs"><?= e(__t('prof.acc_disconnect')) ?></button>
            </form>
          <?php elseif (!empty($idn['connect_url'])): ?>
            <a class="bs" href="<?= e((string)$idn['connect_url']) ?>"><?= e(__t('prof.acc_connect')) ?></a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Preferências -->
  <section class="psec" id="preferencias" aria-labelledby="h-pref">
    <div class="psec-intro">
      <h2 id="h-pref"><?= e(__t('prof.sec_prefs')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_prefs_sub')) ?></p>
    </div>
    <div class="card pad">
      <form method="post" action="<?= APP_URL ?>/profile.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_preferences">
        <div class="pgrid2">
          <div class="fld">
            <label for="p-cur"><?= e(__t('prof.display_currency')) ?></label>
            <select id="p-cur" name="display_currency">
              <?php foreach ($currencies as $c): ?>
                <option value="<?= e($c) ?>" <?= $selectedCurrency === $c ? 'selected' : '' ?>><?= e(__t('currency.name.' . $c) . ' (' . currency_symbol($c) . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="fld">
            <label for="p-lang"><?= e(__t('prof.language')) ?></label>
            <select id="p-lang" name="language">
              <?php foreach ($languages as $l): ?>
                <option value="<?= e($l) ?>" <?= $selectedLanguage === $l ? 'selected' : '' ?>><?= e($langNames[$l] ?? $l) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <fieldset class="ptheme">
          <legend class="lbl"><?= e(__t('prof.theme')) ?></legend>
          <div class="seg">
            <?php foreach ($themes as $t): ?>
              <label class="popt">
                <input type="radio" name="theme" value="<?= e($t) ?>" <?= $selectedTheme === $t ? 'checked' : '' ?>>
                <span><?= e(__t('theme.' . $t)) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <button type="submit" class="bp mt16"><?= e(__t('prof.save')) ?></button>
      </form>
    </div>
  </section>

  <!-- Privacidade -->
  <section class="psec" id="privacidade" aria-labelledby="h-priv">
    <div class="psec-intro">
      <h2 id="h-priv"><?= e(__t('prof.sec_privacy')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_privacy_sub')) ?></p>
    </div>
    <div class="card pad">
      <form method="post" action="<?= APP_URL ?>/profile.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_privacy">
        <div class="between pswitch">
          <div>
            <p class="strong" id="an-title"><?= e(__t('prof.analytics_title')) ?></p>
            <p class="muted small" id="an-desc"><?= e(__t('prof.analytics_sub')) ?></p>
          </div>
          <span class="sw">
            <input type="checkbox" role="switch" name="analytics_consent" value="1"
                   aria-labelledby="an-title" aria-describedby="an-desc"
                   <?= $analyticsOn ? 'checked' : '' ?> data-autosubmit>
            <span></span>
          </span>
        </div>
        <?php if ($analyticsSince): ?>
          <p class="hint"><?= e(__t('profile.privacy.consent_since', ['date' => $analyticsSince])) ?></p>
        <?php endif; ?>
        <noscript><button type="submit" class="bs mt16"><?= e(__t('prof.save')) ?></button></noscript>
        <p class="hint"><a href="<?= APP_URL ?>/privacy.php"><?= e(__t('prof.privacy_link')) ?></a></p>
      </form>
    </div>
  </section>

  <!-- Plano -->
  <section class="psec" id="plano" aria-labelledby="h-plan">
    <div class="psec-intro">
      <h2 id="h-plan"><?= e(__t('prof.sec_plan')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_plan_sub')) ?></p>
    </div>
    <div class="card pad">
      <?php if ($isPremium): ?>
        <p><?= __t('prof.plan_premium_txt', ['plan' => '<strong>' . e($planLabel) . '</strong>']) ?></p>
        <?php if ($planExpires): ?>
          <p class="muted mt8"><?= e(__t('prof.plan_renews', ['date' => $planExpires])) ?></p>
        <?php endif; ?>
        <div class="row pprice">
          <?php if ($planPrice): ?>
            <p class="num"><span class="pval"><?= e($planPrice) ?></span> <span class="muted"><?= e($planCycle) ?></span></p>
          <?php endif; ?>
          <a class="bs" href="<?= APP_URL ?>/plans.php"><?= e(__t('prof.plan_manage')) ?></a>
        </div>
      <?php else: ?>
        <p><?= __t('prof.plan_free_txt', ['plan' => '<strong>' . e($planLabel) . '</strong>']) ?></p>
        <p class="muted mt8"><?= e(__t('prof.plan_premium_pitch')) ?></p>
        <div class="row pprice">
          <?php if ($planPrice): ?>
            <p class="num"><span class="pval"><?= e($planPrice) ?></span> <span class="muted"><?= e($planCycle) ?></span></p>
          <?php endif; ?>
          <a class="bp" href="<?= APP_URL ?>/plans.php"><?= e(__t('prof.plan_subscribe')) ?></a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Senha -->
  <section class="psec" id="senha" aria-labelledby="h-pass">
    <div class="psec-intro">
      <h2 id="h-pass"><?= e(__t('prof.sec_password')) ?></h2>
      <p class="muted"><?= e(__t('prof.sec_password_sub')) ?></p>
    </div>
    <div class="card pad">
      <form method="post" action="<?= APP_URL ?>/profile.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="pgrid3">
          <?php if ($hasPassword): ?>
          <div class="fld">
            <label for="p-s1"><?= e(__t('profile.current_password')) ?></label>
            <input id="p-s1" type="password" name="current_password" autocomplete="current-password" required>
          </div>
          <?php else: ?>
          <p class="muted small"><?= e(__t('sso.no_password_yet')) ?></p>
          <?php endif; ?>
          <div class="fld">
            <label for="p-s2"><?= e(__t('profile.new_password')) ?></label>
            <input id="p-s2" type="password" name="new_password" autocomplete="new-password" minlength="8" required aria-describedby="p-s2-hint">
          </div>
          <div class="fld">
            <label for="p-s3"><?= e(__t('prof.confirm_password')) ?></label>
            <input id="p-s3" type="password" name="confirm_password" autocomplete="new-password" minlength="8" required>
          </div>
        </div>
        <p class="hint" id="p-s2-hint"><?= e(__t('auth.password_hint')) ?></p>
        <button type="submit" class="bs mt16"><?= e(__t('prof.change_password')) ?></button>
      </form>
    </div>
  </section>

</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
