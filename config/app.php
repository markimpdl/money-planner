<?php
// =============================================================
// Money Planner v2 — Configurações gerais
// =============================================================

define('APP_NAME',    'Money Planner');
define('APP_VERSION', '2.0.0');

// URL base — sem barra no final
define('APP_URL', 'https://localhost');

// Caminho absoluto da raiz do projeto
define('ROOT_PATH', dirname(__DIR__));

// Moeda base das projeções
define('BASE_CURRENCY', 'AED');

// Idioma padrão do sistema
define('DEFAULT_LANGUAGE', 'pt');

// Fuso horário
date_default_timezone_set('Asia/Dubai'); // UTC+4 (AED)
