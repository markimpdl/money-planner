<?php
// =============================================================
// OrtoFin — Webhook do Asaas (cobranças e assinaturas)
// Chamado pelo Asaas, sem sessão nem CSRF: a autenticação é o token
// enviado no header asaas-access-token, comparado em tempo constante.
// Responde 200 também para eventos repetidos ou que não são nossos,
// para o Asaas não pausar a fila.
// =============================================================

require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/services/Billing/WebhookProcessor.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '{"error":"method"}';
    exit;
}

$sent = (string)($_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '');
if (ASAAS_WEBHOOK_TOKEN === '' || !hash_equals(ASAAS_WEBHOOK_TOKEN, $sent)) {
    http_response_code(401);
    echo '{"error":"unauthorized"}';
    exit;
}

$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload['event'])) {
    http_response_code(400);
    echo '{"error":"payload"}';
    exit;
}

try {
    $result = (new WebhookProcessor())->handle($payload);
    echo json_encode(['received' => true, 'result' => $result]);
} catch (Throwable $e) {
    // 500 faz o Asaas reenviar; o evento fica registrado com o erro.
    error_log('[asaas_webhook] ' . ($payload['event'] ?? '?') . ': ' . $e->getMessage());
    http_response_code(500);
    echo '{"error":"processing"}';
}
