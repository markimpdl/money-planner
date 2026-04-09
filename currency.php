<?php
// =============================================================
// Money Planner v2 — Display Currency Switcher
// Persiste a moeda de exibição na sessão do usuário.
// Não altera dados originais; apenas preferência visual.
// =============================================================

require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_auth();

$allowed  = ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'];
$currency = strtoupper(trim($_GET['currency'] ?? 'AED'));

if (!in_array($currency, $allowed, true)) {
    $currency = 'AED';
}

$_SESSION['display_currency'] = $currency;

// Redireciona de volta à página de origem; aceita apenas paths relativos
$redirect = $_GET['redirect'] ?? '';
if (empty($redirect) || $redirect[0] !== '/' || str_contains($redirect, '//')) {
    $redirect = '/dashboard.php';
}

header('Location: ' . APP_URL . $redirect);
exit;
