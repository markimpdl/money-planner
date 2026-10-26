<?php
// =============================================================
// OrtoFin — AuthController
// =============================================================

require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/services/MailService.php';
require_once ROOT_PATH . '/controllers/SocialAuthController.php';

class AuthController
{
    /** Moedas aceitas como moeda principal do painel (ordem do formulário). */
    private const DISPLAY_CURRENCIES = ['BRL', 'AED', 'USD', 'EUR', 'GBP', 'INR'];

    private User        $userModel;
    private MailService $mailService;

    public function __construct()
    {
        $this->userModel   = new User();
        $this->mailService = new MailService();
    }

    // ----------------------------------------------------------
    // Criar conta
    // ----------------------------------------------------------

    public function register(): void
    {
        require_guest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            $name     = trim($_POST['name']             ?? '');
            $email    = trim(strtolower($_POST['email'] ?? ''));
            $phone    = trim($_POST['phone']             ?? '');
            $password = $_POST['password']               ?? '';
            $confirm  = $_POST['password_confirm']       ?? '';
            $lang     = in_array($_POST['lang'] ?? '', ['pt', 'en'])
                        ? $_POST['lang']
                        : DEFAULT_LANGUAGE;
            $consent  = ($_POST['consent'] ?? '') === '1';
            $currency = in_array($_POST['currency'] ?? '', self::DISPLAY_CURRENCIES, true)
                        ? $_POST['currency']
                        : self::DISPLAY_CURRENCIES[0];

            $errors = $this->validateRegister($name, $email, $password, $confirm, $consent);

            if (!empty($errors)) {
                flash_old([
                    'name'    => $name,
                    'email'   => $email,
                    'phone'   => $phone,
                    'lang'     => $lang,
                    'currency' => $currency,
                    'consent'  => $consent ? '1' : '',
                ]);
                $_SESSION['errors'] = $errors;
                redirect('/register.php');
            }

            $now = date('Y-m-d H:i:s');
            $userId = $this->userModel->create([
                'name'                 => $name,
                'email'                => $email,
                'phone'                => $phone ?: null,
                'password_hash'        => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'preferred_language'   => $lang,
                'consent_accepted_at'  => $now,
                'analytics_consent_at' => $now,
            ]);
            $this->userModel->updateDisplayCurrency($userId, $currency);

            clear_old();
            flash('success', __t('msg.registered'));
            redirect('/login.php');
        }

        // GET
        $errors    = $_SESSION['errors'] ?? [];
        unset($_SESSION['errors']);
        $currencies = [];
        foreach (self::DISPLAY_CURRENCIES as $code) {
            $currencies[$code] = __t('currency.name.' . $code);
        }
        $defaultCurrency = self::DISPLAY_CURRENCIES[0];
        $pageTitle       = __t('auth.register');
        require ROOT_PATH . '/views/auth/register.php';
    }

    // ----------------------------------------------------------
    // Login
    // ----------------------------------------------------------

    public function login(): void
    {
        require_guest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            $email    = trim(strtolower($_POST['email'] ?? ''));
            $password = $_POST['password']               ?? '';

            if (empty($email) || empty($password)) {
                flash_old(['email' => $email]);
                flash('danger', __t('validation.invalid_credentials'));
                redirect('/login.php');
            }

            $user = $this->userModel->findByEmail($email);

            if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
                flash_old(['email' => $email]);
                flash('danger', __t('validation.invalid_credentials'));
                redirect('/login.php');
            }

            if (!$user['active']) {
                flash('warning', __t('validation.account_inactive'));
                redirect('/login.php');
            }

            start_user_session($user);
            SocialAuthController::finishPendingLink((int)$user['id']);

            // Remember-me: set persistent cookie if requested
            if (($_POST['remember_me'] ?? '') === '1') {
                $selector    = bin2hex(random_bytes(16));
                $rawToken    = bin2hex(random_bytes(32));
                $this->userModel->createRememberToken(
                    (int)$user['id'],
                    $selector,
                    hash('sha256', $rawToken),
                    REMEMBER_DAYS
                );
                _set_remember_cookie($selector . ':' . $rawToken);
            }

            clear_old();
            redirect('/dashboard.php');
        }

        // GET
        $pageTitle = __t('auth.login');
        require ROOT_PATH . '/views/auth/login.php';
    }

    // ----------------------------------------------------------
    // Logout
    // ----------------------------------------------------------

    public function logout(): void
    {
        // Revoke remember-me token for this device before clearing session
        $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
        if ($cookie !== '' && str_contains($cookie, ':')) {
            [$selector] = explode(':', $cookie, 2);
            if ($selector !== '') {
                $this->userModel->deleteRememberToken($selector);
            }
        }
        _clear_remember_cookie();

        // Limpa a sessão de forma segura
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_start();

        flash('success', __t('msg.logged_out'));
        redirect('/login.php');
    }

    // ----------------------------------------------------------
    // Esqueci minha senha
    // ----------------------------------------------------------

    public function forgotPassword(): void
    {
        require_guest();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            $email = trim(strtolower($_POST['email'] ?? ''));

            // Sempre exibe a mesma mensagem (não revela se o e-mail existe)
            $user = $this->userModel->findByEmail($email);

            if ($user && $user['active']) {
                $token = bin2hex(random_bytes(32));
                $this->userModel->createPasswordReset((int)$user['id'], $token);
                $this->mailService->sendPasswordReset($user['email'], $user['name'], $token);
            }

            flash('success', __t('msg.password_reset_sent'));
            redirect('/forgot_password.php');
        }

        // GET
        $pageTitle = __t('auth.forgot_password');
        require ROOT_PATH . '/views/auth/forgot_password.php';
    }

    // ----------------------------------------------------------
    // Redefinir senha
    // ----------------------------------------------------------

    public function resetPassword(): void
    {
        require_guest();

        $token = trim($_GET['token'] ?? '');
        $reset = $token ? $this->userModel->findValidPasswordReset($token) : null;

        if (!$reset) {
            flash('danger', __t('validation.token_invalid'));
            redirect('/forgot_password.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            $password = $_POST['password']         ?? '';
            $confirm  = $_POST['password_confirm'] ?? '';

            $errors = [];
            if (strlen($password) < 8) {
                $errors[] = __t('validation.password_min');
            }
            if ($password !== $confirm) {
                $errors[] = __t('validation.password_confirm');
            }

            if (!empty($errors)) {
                $_SESSION['errors'] = $errors;
                redirect('/reset_password.php?token=' . urlencode($token));
            }

            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->userModel->updatePassword((int)$reset['user_id'], $hash);
            $this->userModel->markResetTokenUsed((int)$reset['id']);

            flash('success', __t('msg.password_reset_ok'));
            redirect('/login.php');
        }

        // GET
        $errors    = $_SESSION['errors'] ?? [];
        unset($_SESSION['errors']);
        $pageTitle = __t('auth.reset_password');
        require ROOT_PATH . '/views/auth/reset_password.php';
    }

    // ----------------------------------------------------------
    // Validação interna
    // ----------------------------------------------------------

    private function validateRegister(
        string $name,
        string $email,
        string $password,
        string $confirm,
        bool   $consent
    ): array {
        $errors = [];

        if (empty($name)) {
            $errors[] = __t('validation.required', ['field' => __t('auth.name')]);
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = __t('validation.email');
        } elseif ($this->userModel->isEmailTaken($email)) {
            $errors[] = __t('validation.email_taken');
        }

        if (strlen($password) < 8) {
            $errors[] = __t('validation.password_min');
        }

        if ($password !== $confirm) {
            $errors[] = __t('validation.password_confirm');
        }

        if (!$consent) {
            $errors[] = __t('validation.consent_required');
        }

        return $errors;
    }
}
