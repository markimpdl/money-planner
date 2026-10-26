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
        // Módulos novos guardam as chaves em lang/{lang}/*.php
        foreach (glob(ROOT_PATH . "/lang/{$lang}/*.php") ?: [] as $moduleFile) {
            $translations = array_merge($translations, require $moduleFile);
        }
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
 * On failure: sets a flash message and redirects to the Premium checkout.
 *
 * Usage (in a controller or entry point):
 *   require_feature('ai_consultor');
 */
function require_feature(string $feature): void
{
    if (!can_use($feature)) {
        flash('warning', __t('feature.upgrade_required'));
        redirect('/plans.php');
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

// -------------------------------------------------------------
// OrtoFin — interface
// -------------------------------------------------------------

/**
 * URL de um arquivo estático com versão pelo mtime (quebra cache do
 * service worker e do navegador a cada deploy).
 */
function asset(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = ROOT_PATH . $path;
    $v    = is_file($file) ? filemtime($file) : APP_VERSION;
    return APP_URL . $path . '?v=' . $v;
}

/** Preferência de tema: 'light', 'dark' ou 'system' (sessão → cookie de visitante). */
function theme_pref(): string
{
    $pref = $_SESSION['theme'] ?? ($_COOKIE['mp_theme'] ?? 'system');
    return in_array($pref, ['light', 'dark', 'system'], true) ? $pref : 'system';
}

/**
 * Classe do <html>. Em 'system' o servidor manda t-light e o script
 * inline do header troca para t-dark antes da pintura, se for o caso.
 */
function theme_class(): string
{
    return theme_pref() === 'dark' ? 't-dark' : 't-light';
}

/** Símbolo exibido antes do valor. */
function currency_symbol(string $currency): string
{
    return [
        'AED' => 'AED', 'BRL' => 'R$', 'USD' => 'US$',
        'EUR' => '€',   'GBP' => '£',  'INR' => '₹',
    ][$currency] ?? $currency;
}

/** Número no formato do idioma da sessão (pt: 1.234,56 · en: 1,234.56). */
function num_fmt(float $value, int $decimals = 2): string
{
    return ($_SESSION['lang'] ?? DEFAULT_LANGUAGE) === 'en'
        ? number_format($value, $decimals, '.', ',')
        : number_format($value, $decimals, ',', '.');
}

/** Valor com símbolo da moeda: "R$ 1.234,56", "AED 18,00", "-€ 3,10". */
function money(float $value, string $currency = BASE_CURRENCY, int $decimals = 2): string
{
    $sign = $value < 0 ? '-' : '';
    return $sign . currency_symbol($currency) . ' ' . num_fmt(abs($value), $decimals);
}

/** Data curta no formato do idioma (dd/mm/aaaa ou mm/dd/yyyy). */
function date_fmt(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '—';
    }
    $en = ($_SESSION['lang'] ?? DEFAULT_LANGUAGE) === 'en';
    $f  = $en ? 'm/d/Y' : 'd/m/Y';
    return date($withTime ? $f . ' H:i' : $f, $ts);
}

/** Usuário logado é administrador (verificado no banco pelo middleware). */
function is_admin(): bool
{
    return !empty($_SESSION['user']['is_admin']);
}

/**
 * Ícone SVG de traço (mesmo desenho do protótipo). Sempre decorativo:
 * o texto ao lado ou o aria-label do botão dá o nome.
 */
function icon(string $name, int $size = 18): string
{
    static $paths = [
        'home'     => '<path d="M3 9.5 10 4l7 5.5V16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M8 17v-5h4v5"/>',
        'chat'     => '<path d="M4 4h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H9l-4 3v-3H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"/>',
        'doc'      => '<path d="M5 3h7l3 3v11H5z"/><path d="M8 9h5M8 12h5M8 15h3"/>',
        'in'       => '<path d="M10 3v10M6 9l4 4 4-4"/><path d="M4 17h12"/>',
        'out'      => '<path d="M10 13V3M6 7l4-4 4 4"/><path d="M4 17h12"/>',
        'pie'      => '<circle cx="10" cy="10" r="7"/><path d="M10 3v7h7"/>',
        'safe'     => '<rect x="3" y="6" width="14" height="10" rx="1"/><path d="M3 9h14M7 13h2"/>',
        'coin'     => '<circle cx="10" cy="10" r="7"/><path d="M8 6.5v7M8 6.5h3a1.75 1.75 0 0 1 0 3.5H8h3.5a1.75 1.75 0 0 1 0 3.5H8"/>',
        'house'    => '<path d="M4 17V8l6-4 6 4v9"/><path d="M8 17v-4h4v4"/>',
        'trend'    => '<path d="M3 15l5-5 3 3 6-6"/><path d="M13 7h4v4"/>',
        'people'   => '<circle cx="7.5" cy="7" r="2.5"/><path d="M3 16a4.5 4.5 0 0 1 9 0"/><circle cx="14" cy="8" r="2"/><path d="M13 16h4a3.5 3.5 0 0 0-4.5-3.4"/>',
        'clock'    => '<circle cx="10" cy="10" r="7"/><path d="M10 6v4l3 2"/>',
        'swap'     => '<path d="M4 7h11l-3-3M16 13H5l3 3"/>',
        'user'     => '<circle cx="10" cy="7" r="3"/><path d="M4 17a6 6 0 0 1 12 0"/>',
        'plus'     => '<path d="M10 4v12M4 10h12"/>',
        'back'     => '<path d="M8 5 3 10l5 5"/><path d="M3 10h11a3 3 0 0 1 3 3v2"/>',
        'lock'     => '<rect x="4" y="9" width="12" height="8" rx="1"/><path d="M7 9V6a3 3 0 0 1 6 0v3"/>',
        'trash'    => '<path d="M4 6h12M8 6V4h4v2M6 6l1 11h6l1-11"/>',
        'edit'     => '<path d="M13 4l3 3-8 8H5v-3z"/>',
        'x'        => '<path d="M5 5l10 10M15 5 5 15"/>',
        'check'    => '<path d="M4 10.5 8 14l8-8"/>',
        'search'   => '<circle cx="9" cy="9" r="5"/><path d="M13 13l4 4"/>',
        'download' => '<path d="M10 3v10M6 9l4 4 4-4"/><path d="M4 17h12"/>',
        'logout'   => '<path d="M8 4H4v12h4"/><path d="M12 6l4 4-4 4M16 10H8"/>',
        'shield'   => '<path d="M10 3l6 2v5c0 4-3 6-6 7-3-1-6-3-6-7V5z"/>',
        'refresh'  => '<path d="M16 10a6 6 0 1 1-2-4.5"/><path d="M16 3v4h-4"/>',
        'globe'    => '<circle cx="10" cy="10" r="7"/><path d="M3 10h14M10 3c2 2 3 4.5 3 7s-1 5-3 7c-2-2-3-4.5-3-7s1-5 3-7z"/>',
        'send'     => '<path d="M3 10l14-6-6 14-2-6z"/>',
        'undo'     => '<path d="M7 5 3 9l4 4"/><path d="M3 9h9a4 4 0 0 1 0 8H9"/>',
        'card'     => '<rect x="2.5" y="5" width="15" height="10" rx="1.5"/><path d="M2.5 8.5h15M5.5 12h3"/>',
        'pix'      => '<path d="M10 3l7 7-7 7-7-7z"/><path d="M7 10h6"/>',
        'install'  => '<rect x="6" y="2.5" width="8" height="15" rx="1.5"/><path d="M10 7v5M8 10l2 2 2-2"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 20 20" fill="none" stroke="currentColor"'
         . ' stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $inner . '</svg>';
}

/** Botão redondo de alternância de tema (cabeçalho de página e área pública). */
function theme_toggle(int $size = 36): string
{
    $label = e(__t('theme.toggle'));
    return '<button type="button" class="ib" data-theme-toggle aria-label="' . $label . '" title="' . $label . '"'
         . ' style="width:' . $size . 'px;height:' . $size . 'px">'
         . '<svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="7.5" fill="none" stroke="currentColor" stroke-width="1.6"/>'
         . '<path d="M10 2.5a7.5 7.5 0 0 1 0 15z" fill="currentColor"/></svg></button>';
}

/**
 * Provedores de login social configurados no .env, na ordem de exibição.
 * Retorna ['google' => 'Google', ...]; vazio quando nenhum está configurado.
 */
function sso_providers(): array
{
    $all = [
        'google'    => ['Google',    OAUTH_GOOGLE_CLIENT_ID],
        'apple'     => ['Apple',     OAUTH_APPLE_CLIENT_ID],
        'microsoft' => ['Microsoft', OAUTH_MICROSOFT_CLIENT_ID],
    ];
    $out = [];
    foreach ($all as $key => [$label, $clientId]) {
        if ($clientId !== '') {
            $out[$key] = $label;
        }
    }
    return $out;
}

/**
 * Configuração editável no painel administrativo (tabela app_settings).
 * Sem a tabela ou sem a chave, devolve $default (normalmente o valor do .env).
 */
function app_setting(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($key === '__reset__') {
        $cache = null;
        return null;
    }
    if ($cache === null) {
        try {
            require_once ROOT_PATH . '/models/AppSetting.php';
            $cache = (new AppSetting())->all();
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}
