<?php
// =============================================================
// Money Planner v2 — Funções auxiliares globais
// =============================================================

// -------------------------------------------------------------
// Tradução
// -------------------------------------------------------------

/**
 * Retorna a string traduzida para o idioma da sessão.
 * Uso: __t('auth.login')  |  __t('validation.required', ['field' => 'Nome'])
 */
function __t(string $key, array $replace = []): string
{
    static $translations = null;

    if ($translations === null) {
        $lang = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
        $file = ROOT_PATH . "/lang/{$lang}.php";
        $translations = file_exists($file) ? require $file : [];
    }

    $value = $translations[$key] ?? $key;

    foreach ($replace as $placeholder => $replacement) {
        $value = str_replace(':' . $placeholder, $replacement, $value);
    }

    return $value;
}

// -------------------------------------------------------------
// CSRF
// -------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Valida o token CSRF enviado no POST.
 * Encerra com 403 se inválido.
 */
function csrf_verify(): void
{
    $sent  = $_POST['csrf_token'] ?? '';
    $valid = $_SESSION['csrf_token'] ?? '';

    if (!hash_equals($valid, $sent)) {
        http_response_code(403);
        die('Token de segurança inválido. Volte e tente novamente.');
    }

    // Rotaciona o token após uso
    unset($_SESSION['csrf_token']);
}

// -------------------------------------------------------------
// Redirecionamento
// -------------------------------------------------------------

function redirect(string $path): never
{
    // Aceita path relativo (/login.php) ou URL completa
    if (str_starts_with($path, 'http')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . APP_URL . $path);
    }
    exit;
}

// -------------------------------------------------------------
// Flash messages
// -------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// -------------------------------------------------------------
// Valores anteriores (re-preencher formulário após erro)
// -------------------------------------------------------------

function flash_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

// -------------------------------------------------------------
// Usuário autenticado
// -------------------------------------------------------------

function auth(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
}

// -------------------------------------------------------------
// Segurança de output
// -------------------------------------------------------------

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
