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

function flash(string $type, string $message, ?int $auditId = null): void
{
    $_SESSION['flash'] = [
        'type'     => $type,
        'message'  => $message,
        'audit_id' => $auditId,
    ];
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

// -------------------------------------------------------------
// Feature gates
// -------------------------------------------------------------

/**
 * Returns true if the current user's plan allows the given feature.
 *
 * Logic:
 *   - feature.is_premium = 0  → always allowed (free feature)
 *   - feature.is_premium = 1  → allowed only if plan_features has
 *                                an entry for (user.plan_id, feature.id)
 *
 * Falls back to "allowed" (true) if the features table does not
 * exist yet (migration not applied), so existing behaviour is
 * preserved until the DBA runs the migration.
 *
 * Usage:
 *   if (!can_use('ai_consultor')) {
 *       flash('warning', __t('feature.upgrade_required'));
 *       redirect('/profile.php');
 *   }
 */
function can_use(string $feature): bool
{
    $planId = (int)($_SESSION['user']['plan_id'] ?? 1);

    try {
        $pdo  = db();
        $stmt = $pdo->prepare(
            'SELECT f.is_premium,
                    pf.plan_id AS plan_has_feature
             FROM features f
             LEFT JOIN plan_features pf
               ON pf.feature_id = f.id AND pf.plan_id = ?
             WHERE f.name = ?
             LIMIT 1'
        );
        $stmt->execute([$planId, $feature]);
        $row = $stmt->fetch();

        if (!$row) {
            return true; // Unknown feature → do not block
        }

        if (!(bool)$row['is_premium']) {
            return true; // Free feature → always allowed
        }

        return $row['plan_has_feature'] !== null; // Premium → check plan
    } catch (Throwable $e) {
        // Migration not yet applied — fail open to avoid breaking production
        return true;
    }
}

/**
 * Requires that the current user's plan allows the feature.
 * On failure: sets a flash message and redirects to /profile.php.
 *
 * Usage (in a controller or entry point):
 *   require_feature('ai_consultor');
 */
function require_feature(string $feature): void
{
    if (!can_use($feature)) {
        flash('warning', __t('feature.upgrade_required'));
        redirect('/profile.php');
    }
}

// -------------------------------------------------------------
// Google Analytics 4 — workflow event helpers
// -------------------------------------------------------------

/**
 * Analytics está habilitado pro request atual: ID configurado +
 * usuário logado com opt-in não revogado.
 */
function ga_enabled(): bool
{
    return defined('GA4_MEASUREMENT_ID')
        && GA4_MEASUREMENT_ID !== ''
        && !empty($_SESSION['user']['analytics_consent_at']);
}

/**
 * Emite inline um evento gtag — usar em views no ponto onde o
 * fluxo começa (ex.: form de criação carregou). No-op se o usuário
 * não está sendo rastreado.
 */
function ga_emit_event(string $name, array $params = []): void
{
    if (!ga_enabled()) {
        return;
    }
    $paramsJson = $params ? json_encode($params, JSON_UNESCAPED_SLASHES) : '{}';
    echo '<script>if(window.gtag){gtag("event",'
       . json_encode($name) . ',' . $paramsJson . ');}</script>';
}

/**
 * Armazena um evento na sessão para ser emitido no próximo
 * carregamento de página — usar antes de redirect() em fluxos
 * completed (ex.: "despesa criada → volta pra lista").
 * O header.php consome e limpa ao renderizar.
 */
function ga_queue_event(string $name, array $params = []): void
{
    $_SESSION['ga_queued_event'] = ['name' => $name, 'params' => $params];
}
