<?php
// =============================================================
// Money Planner v2 — Configurações gerais
// =============================================================

define('APP_NAME',    'Money Planner');
define('APP_VERSION', '2.1.0');

// URL base — sem barra no final. Configurável via .env (APP_URL).
define('APP_URL', rtrim(
    $_ENV['APP_URL'] ?? getenv('APP_URL') ?: 'https://localhost',
    '/'
));

// Caminho absoluto da raiz do projeto (já pode estar definido no bootstrap)
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// Moeda base das projeções
define('BASE_CURRENCY', 'AED');

// Idioma padrão do sistema
define('DEFAULT_LANGUAGE', 'pt');

// Fuso horário — configurável via .env (APP_TIMEZONE); default Asia/Dubai (UTC+4)
date_default_timezone_set(
    $_ENV['APP_TIMEZONE'] ?? getenv('APP_TIMEZONE') ?: 'Asia/Dubai'
);

// Google Analytics 4 — se vazio, o snippet nunca é injetado no header.
// Tracking adicional também depende de opt-in explícito por usuário
// (coluna users.analytics_consent_at).
define('GA4_MEASUREMENT_ID', trim(
    $_ENV['GA4_MEASUREMENT_ID'] ?? getenv('GA4_MEASUREMENT_ID') ?: ''
));
