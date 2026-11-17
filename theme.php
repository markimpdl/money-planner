<?php
// =============================================================
// OrtoFin — Troca de tema (claro, escuro ou do sistema)
// Preferência de interface, sem efeito em dados: segue o padrão de
// language.php / currency.php. Visitante guarda em cookie; logado, no banco.
// =============================================================

require_once __DIR__ . '/bootstrap.php';

$mode = $_GET['mode'] ?? '';

if (in_array($mode, ['light', 'dark', 'system'], true)) {
    $_SESSION['theme'] = $mode;
    setcookie('mp_theme', $mode, [
        'expires'  => time() + 365 * 86400,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (auth_id()) {
        require_once ROOT_PATH . '/models/User.php';
        try {
            (new User())->updateTheme(auth_id(), $mode);
        } catch (Throwable $e) {
            error_log('[theme] ' . $e->getMessage());
        }
    }
}

// Chamada do app.js (fetch): só confirma.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    http_response_code(204);
    exit;
}

$referer = $_SERVER['HTTP_REFERER'] ?? '';
redirect($referer !== '' && str_starts_with($referer, APP_URL) ? $referer : '/');
