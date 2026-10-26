<?php
// =============================================================
// OrtoFin — ProfileController
// Sections: dados (#dados), contas conectadas, preferências
// (#preferencias), privacidade (#privacidade), plano (#plano) e
// senha (#senha).
// =============================================================

require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';
require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/services/AuditService.php';

class ProfileController
{
    private const CURRENCIES = ['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'];
    private const LANGUAGES  = ['pt', 'en'];
    private const THEMES     = ['system', 'light', 'dark'];

    private User         $model;
    private AuditService $audit;

    public function __construct()
    {
        $this->model = new User();
        $this->audit = new AuditService();
    }

    // ----------------------------------------------------------
    // Show profile page
    // ----------------------------------------------------------

    public function index(): void
    {
        $userId = auth_id();
        $user   = $this->model->findById($userId);

        $errors = $_SESSION['profile_errors'] ?? [];
        unset($_SESSION['profile_errors']);

        // ── Avatar ──────────────────────────────────────────────
        $photoUrl  = !empty($user['profile_photo']) ? APP_URL . '/uploads/' . $user['profile_photo'] : null;
        $nameParts = preg_split('/\s+/', trim((string)$user['name'])) ?: [''];
        $initials  = mb_strtoupper(mb_substr($nameParts[0], 0, 1));
        if (count($nameParts) > 1) {
            $initials .= mb_strtoupper(mb_substr(end($nameParts), 0, 1));
        }

        // ── Plano ───────────────────────────────────────────────
        $planModel = new Plan();
        $isPremium = (int)($user['plan_id'] ?? 1) !== 1
            && strtolower((string)($user['plan_name'] ?? 'free')) !== 'free';
        $planLabel = $isPremium ? (string)$user['plan_name'] : __t('plan.free_name');

        $premiumPlan = null;
        foreach ($planModel->active() as $p) {
            if ((float)$p['price'] > 0 && ($premiumPlan === null || strtolower($p['name']) === 'premium')) {
                $premiumPlan = $p;
            }
        }
        // Preço exibido: o do plano atual quando pago; senão o do Premium à venda.
        $priceSource = $isPremium && (float)($user['plan_price'] ?? 0) > 0
            ? ['price' => $user['plan_price'], 'currency' => $user['plan_currency'], 'billing_cycle' => $user['plan_billing_cycle']]
            : $premiumPlan;
        $planPrice = $priceSource ? money((float)$priceSource['price'], (string)$priceSource['currency']) : null;
        $planCycle = $priceSource ? __t('prof.cycle.' . ($priceSource['billing_cycle'] ?: 'monthly')) : '';
        $planExpires = !empty($user['plan_expires_at']) ? date_fmt($user['plan_expires_at']) : null;

        // ── Preferências ────────────────────────────────────────
        $currencies       = self::CURRENCIES;
        $languages        = self::LANGUAGES;
        $themes           = self::THEMES;
        $selectedCurrency = $user['preferred_display_currency'] ?: ($_SESSION['display_currency'] ?? 'AED');
        $selectedLanguage = $user['preferred_language'] ?: ($_SESSION['lang'] ?? DEFAULT_LANGUAGE);
        $selectedTheme    = in_array($user['theme_preference'] ?? '', self::THEMES, true) ? $user['theme_preference'] : theme_pref();

        $analyticsOn    = !empty($user['analytics_consent_at']);
        $analyticsSince = $analyticsOn ? date_fmt($user['analytics_consent_at'], true) : null;

        // Login social (Google, Apple, Microsoft): a seção "Contas conectadas"
        // aparece quando há provedor configurado ou já conectado.
        $identities  = SocialAuthController::profileRows($userId);
        $hasPassword = $this->model->hasPassword($userId);

        $activePage = 'profile';
        $pageTitle  = __t('prof.title');
        $pageCss    = ['profile'];
        require ROOT_PATH . '/views/profile/index.php';
    }

    // ----------------------------------------------------------
    // Update name + phone
    // ----------------------------------------------------------

    public function updateProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId = auth_id();
        $name   = trim($_POST['name']  ?? '');
        $phone  = trim($_POST['phone'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors[] = __t('err.profile.name_required');
        } elseif (mb_strlen($name) > 100) {
            $errors[] = __t('err.profile.name_max');
        }
        if (mb_strlen($phone) > 30) {
            $errors[] = __t('prof.err_phone_max');
        }

        if (!empty($errors)) {
            $_SESSION['profile_errors'] = $errors;
            redirect('/profile.php#dados');
        }

        $userBefore = $this->model->findById($userId);
        $before = [
            'name'  => $userBefore['name']  ?? null,
            'phone' => $userBefore['phone'] ?? null,
        ];

        $this->model->updateProfile($userId, ['name' => $name, 'phone' => $phone]);

        $_SESSION['user']['name'] = $name;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Profile (name, phone)',
            $before, ['name' => $name, 'phone' => $phone],
        );
        flash('success', __t('flash.profile.updated'), $auditId ?: null);
        redirect('/profile.php#dados');
    }

    // ----------------------------------------------------------
    // Preferences: display currency, language, theme
    // ----------------------------------------------------------

    public function updatePreferences(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId   = auth_id();
        $currency = (string)($_POST['display_currency'] ?? '');
        $lang     = (string)($_POST['language'] ?? '');
        $theme    = (string)($_POST['theme'] ?? '');

        if (!in_array($currency, self::CURRENCIES, true)
            || !in_array($lang, self::LANGUAGES, true)
            || !in_array($theme, self::THEMES, true)) {
            $_SESSION['profile_errors'] = [__t('prof.err_prefs_invalid')];
            redirect('/profile.php#preferencias');
        }

        $userBefore = $this->model->findById($userId);
        $before = [
            'preferred_display_currency' => $userBefore['preferred_display_currency'] ?? null,
            'preferred_language'         => $userBefore['preferred_language'] ?? null,
            'theme_preference'           => $userBefore['theme_preference'] ?? null,
        ];

        $this->model->updateDisplayCurrency($userId, $currency);
        $this->model->updateLanguage($userId, $lang);
        $this->model->updateTheme($userId, $theme);

        $_SESSION['display_currency'] = $currency;
        $_SESSION['lang']             = $lang;
        $_SESSION['theme']            = $theme;
        setcookie('mp_theme', $theme, [
            'expires'  => time() + 365 * 86400,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $after = [
            'preferred_display_currency' => $currency,
            'preferred_language'         => $lang,
            'theme_preference'           => $theme,
        ];
        if ($after !== $before) {
            $this->audit->record(
                $userId, 'profile', AuditService::ACTION_UPDATE,
                $userId, 'Preferences',
                $before, $after,
            );
        }
        // __t() already loaded the old language for this request;
        // the message is short and the next page renders in the new one.
        flash('success', __t('prof.prefs_saved'));
        redirect('/profile.php#preferencias');
    }

    // ----------------------------------------------------------
    // Change password
    // ----------------------------------------------------------

    public function changePassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $user    = $this->model->findByEmail($_SESSION['user']['email']);
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Conta criada pelo login social ainda sem senha: define sem pedir a atual.
        $hasPassword = !empty($user['password_hash']);
        if (!$user || ($hasPassword && !password_verify($current, $user['password_hash']))) {
            $errors[] = __t('err.profile.password_wrong');
        }
        if (strlen($new) < 8) {
            $errors[] = __t('validation.password_min');
        }
        if ($new !== $confirm) {
            $errors[] = __t('validation.password_confirm');
        }

        if (!empty($errors)) {
            $_SESSION['profile_errors'] = $errors;
            redirect('/profile.php#senha');
        }

        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->model->updatePassword($userId, $hash);

        // Log only the action — never the hash. Scrubbing in AuditService
        // is a safety net; not relying on it for password changes.
        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Password change',
            ['password_hash' => '***'],
            ['password_hash' => '***'],
        );
        flash('success', __t('flash.profile.password_changed'), $auditId ?: null);
        redirect('/profile.php#senha');
    }

    // ----------------------------------------------------------
    // Update privacy preferences (analytics opt-in)
    // ----------------------------------------------------------

    public function updatePrivacy(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $consent = ($_POST['analytics_consent'] ?? '') === '1';

        $userBefore = $this->model->findById($userId);
        $before = ['analytics_consent_at' => $userBefore['analytics_consent_at'] ?? null];

        $this->model->setAnalyticsConsent($userId, $consent);

        $newConsentAt = $consent ? date('Y-m-d H:i:s') : null;
        $_SESSION['user']['analytics_consent_at'] = $newConsentAt;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Privacy settings',
            $before, ['analytics_consent_at' => $newConsentAt],
        );
        flash('success', __t('flash.profile.privacy_updated'), $auditId ?: null);
        redirect('/profile.php#privacidade');
    }

    // ----------------------------------------------------------
    // Upload profile photo
    // ----------------------------------------------------------

    public function updatePhoto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId = auth_id();

        if (empty($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
            flash('danger', __t('flash.profile.photo_error'));
            redirect('/profile.php#dados');
        }

        $file = $_FILES['profile_photo'];

        // Max 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {
            flash('danger', __t('err.profile.photo_size'));
            redirect('/profile.php#dados');
        }

        // Validate actual MIME type (not trusting extension)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!array_key_exists($mime, $allowed)) {
            flash('danger', __t('err.profile.photo_type'));
            redirect('/profile.php#dados');
        }

        $ext     = $allowed[$mime];
        $destDir = ROOT_PATH . '/uploads/profile/';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $filename = 'profile/' . $userId . '_' . time() . '.' . $ext;
        $destPath = ROOT_PATH . '/uploads/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            flash('danger', __t('flash.profile.photo_error'));
            redirect('/profile.php#dados');
        }

        // Delete previous photo
        $current = $this->model->findById($userId);
        if (!empty($current['profile_photo'])) {
            $old = ROOT_PATH . '/uploads/' . $current['profile_photo'];
            if (file_exists($old)) {
                unlink($old);
            }
        }

        $this->model->updatePhoto($userId, $filename);

        // Keep session in sync — sidebar reflects new photo immediately
        $_SESSION['user']['profile_photo'] = $filename;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Profile photo',
            ['profile_photo' => $current['profile_photo'] ?? null],
            ['profile_photo' => $filename],
        );
        flash('success', __t('flash.profile.photo_updated'), $auditId ?: null);
        redirect('/profile.php#dados');
    }
}
