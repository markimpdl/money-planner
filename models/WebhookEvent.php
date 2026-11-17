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

    /**
     * Registra o evento (ou mais uma tentativa dele).
     * @return array{id:int,attempts:int}|null null quando já foi processado antes
     */
    public function claim(string $eventId, string $event, string $payload): ?array
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO asaas_webhook_events (event_id, event, payload, received_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$eventId, $event, $payload]);
        if ($stmt->rowCount() === 1) {
            return ['id' => (int)$this->pdo->lastInsertId(), 'attempts' => 1];
        }

        // Já existe: só tenta de novo se a anterior falhou.
        $row = $this->pdo->prepare('SELECT id, processed_at, attempts FROM asaas_webhook_events WHERE event_id = ? LIMIT 1');
        $row->execute([$eventId]);
        $found = $row->fetch();
        if (!$found || $found['processed_at'] !== null) {
            return null;
        }
        $this->pdo->prepare('UPDATE asaas_webhook_events SET attempts = attempts + 1 WHERE id = ?')->execute([$found['id']]);
        return ['id' => (int)$found['id'], 'attempts' => (int)$found['attempts'] + 1];
    }

    public function markProcessed(int $id): void
    {
        $this->pdo->prepare('UPDATE asaas_webhook_events SET processed_at = NOW(), error = NULL WHERE id = ?')->execute([$id]);
    }

    /** Falhou, mas pode dar certo no reenvio do Asaas. */
    public function markFailed(int $id, string $error): void
    {
        $this->pdo->prepare('UPDATE asaas_webhook_events SET error = ? WHERE id = ?')->execute([$error, $id]);
    }

    /** Desiste: marca como tratado mantendo o erro (aparece no painel administrativo). */
    public function giveUp(int $id, string $error): void
    {
        $this->pdo->prepare('UPDATE asaas_webhook_events SET processed_at = NOW(), error = ? WHERE id = ?')->execute([$error, $id]);
    }

    /** Eventos com erro ainda não resolvidos (painel administrativo). */
    public function failed(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, event_id, event, attempts, error, received_at FROM asaas_webhook_events
             WHERE processed_at IS NULL AND error IS NOT NULL ORDER BY id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM asaas_webhook_events WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function bumpAttempts(int $id): void
    {
        $this->pdo->prepare('UPDATE asaas_webhook_events SET attempts = attempts + 1 WHERE id = ?')->execute([$id]);
    }

    /** Último evento recebido (saúde do webhook no painel administrativo). */
    public function latest(): ?array
    {
        $stmt = $this->pdo->query('SELECT event, received_at, processed_at, error FROM asaas_webhook_events ORDER BY id DESC LIMIT 1');
        return $stmt->fetch() ?: null;
    }
}
