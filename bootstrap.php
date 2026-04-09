<?php
// =============================================================
// Money Planner v2 — Bootstrap
// Incluir no topo de todos os entry points
// =============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_name('mp_session');
    session_start();
}

define('ROOT_PATH', __DIR__);

// ── Carrega .env se existir (sem dependência externa) ─────────
(static function () {
    $envFile = __DIR__ . '/.env';
    if (!file_exists($envFile)) return;

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        // Ignora comentários e linhas sem '='
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if ($key === '') continue;
        // Remove aspas opcionais do valor: KEY="value" ou KEY='value'
        if (strlen($value) >= 2
            && (($value[0] === '"'  && $value[-1] === '"')
             || ($value[0] === "'"  && $value[-1] === "'"))) {
            $value = substr($value, 1, -1);
        }
        // Não sobrescreve variáveis já definidas pelo servidor (Apache SetEnv, etc.)
        if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
})();

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mail.php';
require_once __DIR__ . '/config/services.php';
require_once __DIR__ . '/helpers.php';
