<?php
// =============================================================
// Money Planner v2 — Middleware de autenticação
// =============================================================

/**
 * Exige usuário autenticado.
 * Se não houver sessão ativa, tenta autenticar via cookie remember-me.
 * Redireciona para login se nenhuma opção funcionar.
 */
function require_auth(): void
{
    if (isset($_SESSION['user'])) {
        _refresh_session_user();
        return;
    }

    if (_attempt_remember_login()) {
        _refresh_session_user();
        return;
    }

    flash('warning', __t('auth.login_required'));
    redirect('/login.php');
}

/**
 * Redireciona para o dashboard se o usuário já estiver logado
 * (via sessão ou cookie remember-me).
 * Usar nas páginas de guest (login, register, etc.).
 */
function require_guest(): void
{
    if (isset($_SESSION['user'])) {
        redirect('/dashboard.php');
    }

    if (_attempt_remember_login()) {
        redirect('/dashboard.php');
    }
}

/**
 * Abre a sessão autenticada a partir da linha de `users`.
 * Único ponto que monta $_SESSION['user'] (login, remember-me, login social).
 */
function start_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'                   => (int)$user['id'],
        'name'                 => $user['name'],
        'email'                => $user['email'],
        'profile_photo'        => $user['profile_photo'] ?? null,
        'plan_id'              => (int)($user['plan_id'] ?? 1),
        'analytics_consent_at' => $user['analytics_consent_at'] ?? null,
    ];
    $_SESSION['user']['is_admin'] = !empty($user['is_admin']);
    $_SESSION['lang']  = $user['preferred_language'] ?? DEFAULT_LANGUAGE;
    $_SESSION['theme'] = $user['theme_preference'] ?? 'system';

    if (!empty($user['preferred_display_currency'])) {
        $_SESSION['display_currency'] = $user['preferred_display_currency'];
    }

    try {
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
    } catch (Throwable $e) {
        // Coluna da migration 020 ainda não aplicada: login segue normal.
    }
}

/**
 * Plano e status podem mudar fora da sessão (webhook de pagamento, admin);
 * relê os campos voláteis a cada request e derruba contas desativadas.
 */
function _refresh_session_user(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        require_once ROOT_PATH . '/models/User.php';
        (new User())->expirePlanIfDue((int)$_SESSION['user']['id']);
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user']['id']]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('[auth] refresh session: ' . $e->getMessage());
        return;
    }

    if (!$row || !(int)$row['active']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', __t('validation.account_inactive'));
        redirect('/login.php');
    }

    $_SESSION['user']['plan_id']  = (int)$row['plan_id'];
    $_SESSION['user']['is_admin'] = !empty($row['is_admin']);
}

/**
 * Exige administrador. O papel é relido do banco a cada request
 * (_refresh_session_user), então retirar o admin vale na hora.
 */
function require_admin(): void
{
    require_auth();
    if (!is_admin()) {
        http_response_code(403);
        flash('danger', __t('admin.denied'));
        redirect('/dashboard.php');
    }
}

// ----------------------------------------------------------
// Remember-me helpers (internal — prefixed with _)
// ----------------------------------------------------------

const REMEMBER_COOKIE  = 'mp_remember';
const REMEMBER_DAYS    = 30;

/**
 * Tries to authenticate the user via the remember-me cookie.
 * On success: creates session, rotates token (security), returns true.
 * On any failure: clears stale cookie, returns false.
 *
 * Uses split-token strategy:
 *   cookie  = selector:raw_token
 *   DB      = selector + hash('sha256', raw_token)
 *   Verification uses hash_equals() to prevent timing attacks.
 */
function _attempt_remember_login(): bool
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if ($cookie === '' || !str_contains($cookie, ':')) {
        return false;
    }

    [$selector, $rawToken] = explode(':', $cookie, 2);

    if ($selector === '' || $rawToken === '') {
        _clear_remember_cookie();
        return false;
    }

    require_once ROOT_PATH . '/models/User.php';
    $userModel = new User();

    // Lookup by selector (safe: no timing leak here)
    $record = $userModel->findRememberToken($selector);

    if (!$record) {
        _clear_remember_cookie();
        return false;
    }

    // Verify raw token against stored hash (constant-time)
    if (!hash_equals($record['token_hash'], hash('sha256', $rawToken))) {
        // Possible token theft — delete this selector to be safe
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // Check expiry
    if (strtotime($record['expires_at']) < time()) {
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // Load user
    $user = $userModel->findById((int)$record['user_id']);

    if (!$user || !$user['active']) {
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // ── Token rotation (prevents token reuse after cookie theft) ──
    $userModel->deleteRememberToken($selector);
    $newSelector = bin2hex(random_bytes(16));
    $newRawToken = bin2hex(random_bytes(32));
    $userModel->createRememberToken(
        (int)$user['id'],
        $newSelector,
        hash('sha256', $newRawToken),
        REMEMBER_DAYS
    );
    _set_remember_cookie($newSelector . ':' . $newRawToken);

    // ── Create authenticated session ──────────────────────────────
    start_user_session($user);

    return true;
}

/**
 * Sets the remember-me cookie with secure defaults.
 */
function _set_remember_cookie(string $value): void
{
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    setcookie(REMEMBER_COOKIE, $value, [
        'expires'  => time() + (REMEMBER_DAYS * 86400),
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Expires the remember-me cookie in the browser.
 */
function _clear_remember_cookie(): void
{
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
