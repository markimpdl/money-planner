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

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mail.php';
require_once __DIR__ . '/config/services.php';
require_once __DIR__ . '/helpers.php';
