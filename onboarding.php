<?php
// =============================================================
// Money Planner v2 — Marca onboarding como concluído
// Aceita apenas POST de usuários autenticados.
// =============================================================

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
if ($userId <= 0) {
    http_response_code(401);
    exit;
}

try {
    (new User())->completeOnboarding($userId);
} catch (Throwable $e) {
    // Coluna pode ainda não existir em ambiente antigo — ignora silenciosamente
}

http_response_code(204);
exit;
