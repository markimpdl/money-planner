<?php
// =============================================================
// Money Planner v2 — Middleware de autenticação
// =============================================================

const REMEMBER_COOKIE = 'mp_remember';
const REMEMBER_DAYS   = 30;

/**
 * Exige usuário autenticado.
 * Se não houver sessão, tenta auto-login via cookie remember-me.
 */
function require_auth(): void
{
    if (isset($_SESSION['user'])) {
        return;
    }

    if (_attempt_remember_login()) {
        return;
    }

    flash('warning', __t('auth.login_required'));
    redirect('/login.php');
}

/**
 * Redireciona para o dashboard se o usuário já estiver logado
 * (via sessão ou cookie remember-me).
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

// ----------------------------------------------------------
// Remember-me helpers (internos)
// ----------------------------------------------------------

/**
 * Tenta autenticar via cookie. Rotaciona o token a cada uso.
 * Retorna true se o login automático foi bem-sucedido.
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

    $record = $userModel->findRememberToken($selector);

    if (!$record) {
        _clear_remember_cookie();
        return false;
    }

    // Verificação em tempo constante (previne timing attacks)
    if (!hash_equals($record['token_hash'], hash('sha256', $rawToken))) {
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // Verifica expiração
    if (strtotime($record['expires_at']) < time()) {
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // Carrega o usuário
    $user = $userModel->findById((int)$record['user_id']);

    if (!$user || !$user['active']) {
        $userModel->deleteRememberToken($selector);
        _clear_remember_cookie();
        return false;
    }

    // Rotação do token (segurança: impede reuso após roubo do cookie)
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

    // Cria sessão autenticada
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
    ];
    $_SESSION['lang'] = $user['preferred_language'] ?? DEFAULT_LANGUAGE;

    return true;
}

function _set_remember_cookie(string $value): void
{
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    setcookie(REMEMBER_COOKIE, $value, [
        'expires'  => time() + (REMEMBER_DAYS * 86400),
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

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
