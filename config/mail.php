<?php
// =============================================================
// Money Planner v2 — Configuração SMTP
// Valores lidos do .env (MAIL_HOST, MAIL_PORT, MAIL_USERNAME, ...).
// =============================================================

define('MAIL_HOST',       $_ENV['MAIL_HOST']       ?? getenv('MAIL_HOST')       ?: '');
define('MAIL_PORT',       (int) ($_ENV['MAIL_PORT'] ?? getenv('MAIL_PORT')       ?: 465));
define('MAIL_USERNAME',   $_ENV['MAIL_USERNAME']   ?? getenv('MAIL_USERNAME')   ?: '');
define('MAIL_PASSWORD',   $_ENV['MAIL_PASSWORD']   ?? getenv('MAIL_PASSWORD')   ?: '');
define('MAIL_FROM',       $_ENV['MAIL_FROM']       ?? getenv('MAIL_FROM')       ?: (defined('MAIL_USERNAME') ? MAIL_USERNAME : ''));
define('MAIL_FROM_NAME',  $_ENV['MAIL_FROM_NAME']  ?? getenv('MAIL_FROM_NAME')  ?: APP_NAME);
define('MAIL_ENCRYPTION', $_ENV['MAIL_ENCRYPTION'] ?? getenv('MAIL_ENCRYPTION') ?: 'ssl');
define('MAIL_TIMEOUT',    (int) ($_ENV['MAIL_TIMEOUT'] ?? getenv('MAIL_TIMEOUT') ?: 30));
