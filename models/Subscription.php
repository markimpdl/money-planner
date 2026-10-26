<?php
// =============================================================
// OrtoFin — Model: Subscription (assinatura Premium no Asaas)
// Leituras do usuário filtram por user_id. As buscas por id do Asaas
// servem ao webhook, que não tem sessão: o dono vem da própria linha.
// =============================================================

class Subscription
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** Assinatura mais recente do usuário que ainda vale (não cancelada nem falha). */
    public function current(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM subscriptions
             WHERE user_id = ? AND status IN ('pending','active','overdue')
             ORDER BY created_at DESC, id DESC LIMIT 1"
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    /** Última assinatura de qualquer status (para mostrar cancelada no perfil). */
    public function latest(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM subscriptions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM subscriptions WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function findByAsaasId(string $asaasSubscriptionId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM subscriptions WHERE asaas_subscription_id = ? LIMIT 1');
        $stmt->execute([$asaasSubscriptionId]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO subscriptions
               (user_id, plan_id, environment, asaas_customer_id, asaas_subscription_id, billing_type,
                status, value, currency, country, cpf_cnpj, card_brand, card_last4, card_token,
                next_due_date, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $d['user_id'], $d['plan_id'], $d['environment'], $d['asaas_customer_id'],
            $d['asaas_subscription_id'], $d['billing_type'], $d['status'] ?? 'pending',
            $d['value'], $d['currency'] ?? 'BRL', $d['country'], $d['cpf_cnpj'],
            $d['card_brand'] ?? null, $d['card_last4'] ?? null, $d['card_token'] ?? null,
            $d['next_due_date'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateStatus(int $id, string $status, ?string $nextDueDate = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE subscriptions
             SET status = ?, next_due_date = COALESCE(?, next_due_date),
                 canceled_at = IF(? = \'canceled\' AND canceled_at IS NULL, NOW(), canceled_at),
                 updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$status, $nextDueDate, $status, $id]);
    }

    /** Assinaturas abertas de outro ciclo (ex.: Pix abandonado antes de assinar com cartão). */
    public function abandonPending(int $userId, int $exceptId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE subscriptions SET status = 'failed', updated_at = NOW()
             WHERE user_id = ? AND id <> ? AND status = 'pending'"
        );
        $stmt->execute([$userId, $exceptId]);
    }
}
