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

    public function findByPixAuthorization(string $authorizationId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM subscriptions WHERE pix_authorization_id = ? LIMIT 1');
        $stmt->execute([$authorizationId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Assinatura por Pix Automático do cliente Asaas. Liga a 1ª cobrança (que
     * pode chegar sem o id da assinatura) e as renovações à linha certa.
     */
    public function findPixAutoByCustomer(string $customerId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM subscriptions
             WHERE asaas_customer_id = ? AND pix_authorization_id IS NOT NULL
             ORDER BY FIELD(status, 'pending','active','overdue','canceled','failed'), id DESC LIMIT 1"
        );
        $stmt->execute([$customerId]);
        return $stmt->fetch() ?: null;
    }

    public function setAsaasSubscriptionId(int $id, string $asaasSubscriptionId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE subscriptions SET asaas_subscription_id = ?, updated_at = NOW()
             WHERE id = ? AND (asaas_subscription_id IS NULL OR asaas_subscription_id = \'\')'
        );
        $stmt->execute([$asaasSubscriptionId, $id]);
    }

    /** Cliente Asaas de uma assinatura anterior com o mesmo CPF (ou estrangeiro) no mesmo ambiente. */
    public function reusableCustomer(int $userId, string $environment, ?string $cpf): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT asaas_customer_id FROM subscriptions
             WHERE user_id = ? AND environment = ? AND asaas_customer_id IS NOT NULL
               AND foreign_customer = ? AND (cpf_cnpj <=> ?)
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$userId, $environment, $cpf === null ? 1 : 0, $cpf]);
        return $stmt->fetchColumn() ?: null;
    }

    public function create(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO subscriptions
               (user_id, plan_id, environment, asaas_customer_id, asaas_subscription_id, pix_authorization_id,
                billing_type, status, value, currency, country, cpf_cnpj, foreign_customer,
                card_brand, card_last4, card_token, next_due_date, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $d['user_id'], $d['plan_id'], $d['environment'], $d['asaas_customer_id'],
            $d['asaas_subscription_id'] ?? null, $d['pix_authorization_id'] ?? null,
            $d['billing_type'], $d['status'] ?? 'pending',
            $d['value'], $d['currency'] ?? 'BRL', $d['country'], $d['cpf_cnpj'] ?? null,
            (int)($d['foreign_customer'] ?? 0),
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
