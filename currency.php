<?php
// =============================================================
// Money Planner v2 — Troca de moeda de exibição
// Salva na sessão e redireciona de volta. Não altera dados.
// =============================================================

require_once __DIR__ . '/bootstrap.php';

$allowed  = ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'];
$currency = strtoupper(trim($_GET['currency'] ?? 'AED'));

if (!in_array($currency, $allowed, true)) {
    $currency = 'AED';
}

$_SESSION['display_currency'] = $currency;

// Persist preference to DB if user is logged in
if (isset($_SESSION['user']['id'])) {
    require_once __DIR__ . '/models/User.php';
    try {
        (new User())->updateDisplayCurrency((int)$_SESSION['user']['id'], $currency);
    } catch (Throwable $e) {
        // Column may not exist yet — session preference still saved
    }
}

// Redireciona para a página informada ou para o dashboard
$redirect = $_GET['redirect'] ?? '';

// Aceita apenas caminhos relativos seguros (começa com / e não contém //)
if (empty($redirect) || $redirect[0] !== '/' || str_contains($redirect, '//')) {
    $redirect = '/dashboard.php';
}

header('Location: ' . APP_URL . $redirect);
exit;
