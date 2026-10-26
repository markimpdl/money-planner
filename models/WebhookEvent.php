<?php
// =============================================================
// OrtoFin — Model: WebhookEvent (eventos recebidos do Asaas)
// event_id único garante que o mesmo evento não é aplicado duas vezes.
// =============================================================

class WebhookEvent
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** Registra o evento; devolve o id da linha, ou null se já foi processado antes. */
    public function claim(string $eventId, string $event, string $payload): ?int
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO asaas_webhook_events (event_id, event, payload, received_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$eventId, $event, $payload]);
        if ($stmt->rowCount() === 1) {
            return (int)$this->pdo->lastInsertId();
        }

        // Já existe: só reprocessa se a tentativa anterior falhou.
        $row = $this->pdo->prepare('SELECT id, processed_at FROM asaas_webhook_events WHERE event_id = ? LIMIT 1');
        $row->execute([$eventId]);
        $found = $row->fetch();
        return ($found && $found['processed_at'] === null) ? (int)$found['id'] : null;
    }

    public function markProcessed(int $id, ?string $error = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE asaas_webhook_events SET processed_at = IF(? IS NULL, NOW(), NULL), error = ? WHERE id = ?'
        );
        $stmt->execute([$error, $error, $id]);
    }

    /** Último evento recebido (saúde do webhook no painel administrativo). */
    public function latest(): ?array
    {
        $stmt = $this->pdo->query('SELECT event, received_at, processed_at, error FROM asaas_webhook_events ORDER BY id DESC LIMIT 1');
        return $stmt->fetch() ?: null;
    }
}
