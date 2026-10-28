<?php
// =============================================================
// OrtoFin — Model: AdminReport (consultas do painel administrativo)
// Únicas consultas que atravessam usuários. Só metadados das contas:
// nada de valores financeiros de ninguém (decisão de produto).
// Chamado apenas por controllers protegidos por require_admin().
// =============================================================

class AdminReport
{
    public const PREMIUM_PLAN_ID = 2;

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Visão geral
    // ----------------------------------------------------------

    public function totals(): array
    {
        $row = $this->pdo->query(
            'SELECT COUNT(*) AS accounts,
                    SUM(last_login_at >= NOW() - INTERVAL 30 DAY) AS active30,
                    SUM(plan_id = ' . self::PREMIUM_PLAN_ID . ') AS premium,
                    SUM(created_at >= NOW() - INTERVAL 7 DAY) AS new7
             FROM users'
        )->fetch();
        return array_map('intval', $row);
    }

    /** Receita recorrente: assinaturas ativas × valor (uma por usuário). */
    public function recurringRevenue(): array
    {
        $row = $this->pdo->query(
            "SELECT COUNT(*) AS subs, COALESCE(SUM(value), 0) AS total, MAX(value) AS price
             FROM subscriptions WHERE status IN ('active','overdue') AND environment <> 'mock'"
        )->fetch();
        return ['subs' => (int)$row['subs'], 'total' => (float)$row['total'], 'price' => (float)($row['price'] ?? 0)];
    }

    /** Contas novas por semana (segunda a domingo), das últimas $weeks semanas, antiga → recente. */
    public function signupsPerWeek(int $weeks = 12): array
    {
        $start = new DateTime('monday this week');
        $start->modify('-' . ($weeks - 1) . ' weeks');
        $stmt = $this->pdo->prepare(
            'SELECT DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY) AS wk, COUNT(*) AS n
             FROM users WHERE created_at >= ? GROUP BY wk'
        );
        $stmt->execute([$start->format('Y-m-d')]);
        $counts = array_column($stmt->fetchAll(), 'n', 'wk');

        $out = [];
        for ($i = 0; $i < $weeks; $i++) {
            $key   = $start->format('Y-m-d');
            $out[] = ['week' => $key, 'n' => (int)($counts[$key] ?? 0)];
            $start->modify('+1 week');
        }
        return $out;
    }

    /** Distribuição por país (users.country; vazio = não informado). */
    public function countries(): array
    {
        return $this->pdo->query(
            "SELECT COALESCE(NULLIF(country, ''), '') AS k, COUNT(*) AS n FROM users GROUP BY k ORDER BY n DESC"
        )->fetchAll();
    }

    public function signupProviders(): array
    {
        return $this->pdo->query(
            'SELECT signup_provider AS k, COUNT(*) AS n FROM users GROUP BY signup_provider ORDER BY n DESC'
        )->fetchAll();
    }

    /** Lançamentos criados pelo Orto hoje e quantos foram desfeitos. */
    public function ortoEntriesToday(): array
    {
        $row = $this->pdo->query(
            "SELECT COUNT(*) AS created, SUM(undone_at IS NOT NULL) AS undone
             FROM audit_log
             WHERE source = 'consultant' AND action = 'create' AND created_at >= CURDATE()"
        )->fetch();
        return ['created' => (int)$row['created'], 'undone' => (int)$row['undone']];
    }

    /** Data/hora da cotação mais recente: moedas (base fiat) e cripto (base BTC). */
    public function latestRates(): array
    {
        $fiat = $this->pdo->query(
            "SELECT MAX(created_at) FROM exchange_rates WHERE base_currency IN ('USD','BRL','EUR','GBP','INR','AED')"
        )->fetchColumn();
        $crypto = $this->pdo->query(
            "SELECT MAX(created_at) FROM exchange_rates WHERE base_currency = 'BTC'"
        )->fetchColumn();
        return ['fiat' => $fiat ?: null, 'crypto' => $crypto ?: null];
    }

    // ----------------------------------------------------------
    // Contas
    // ----------------------------------------------------------

    /**
     * Lista de contas com busca por nome/e-mail e filtro de plano.
     * $plan: 'all' | 'free' | 'premium' | 'inactive'
     */
    public function accounts(string $q, string $plan, int $limit = 100): array
    {
        $where  = [];
        $params = [];
        if ($q !== '') {
            $where[]  = '(u.name LIKE ? OR u.email LIKE ?)';
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($plan === 'free') {
            $where[] = 'u.plan_id <> ' . self::PREMIUM_PLAN_ID . ' AND u.active = 1';
        } elseif ($plan === 'premium') {
            $where[] = 'u.plan_id = ' . self::PREMIUM_PLAN_ID;
        } elseif ($plan === 'inactive') {
            $where[] = 'u.active = 0';
        }

        $sql = 'SELECT u.id, u.name, u.email, u.country, u.plan_id, u.plan_status, u.active, u.is_admin,
                       u.last_login_at, u.created_at,
                       (SELECT COUNT(*) FROM incomes i WHERE i.user_id = u.id AND i.created_at >= NOW() - INTERVAL 30 DAY)
                     + (SELECT COUNT(*) FROM expenses x WHERE x.user_id = u.id AND x.created_at >= NOW() - INTERVAL 30 DAY)
                       AS entries30
                FROM users u'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY u.created_at DESC LIMIT ' . max(1, $limit);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAccounts(string $plan): int
    {
        return count($this->accounts('', $plan, 1000000));
    }

    public function account(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.email, u.phone, u.country, u.plan_id, u.plan_status, u.plan_started_at,
                    u.plan_expires_at, u.active, u.is_admin, u.last_login_at, u.created_at, u.signup_provider,
                    p.name AS plan_name,
                    (SELECT COUNT(*) FROM incomes i WHERE i.user_id = u.id)
                  + (SELECT COUNT(*) FROM expenses x WHERE x.user_id = u.id) AS entries_total,
                    (SELECT COUNT(*) FROM incomes i WHERE i.user_id = u.id AND i.created_at >= NOW() - INTERVAL 30 DAY)
                  + (SELECT COUNT(*) FROM expenses x WHERE x.user_id = u.id AND x.created_at >= NOW() - INTERVAL 30 DAY) AS entries30
             FROM users u LEFT JOIN plans p ON p.id = u.plan_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Ações administrativas feitas sobre a conta (audit_log com autor). */
    public function adminActions(int $userId, int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.entity_label, a.created_at, actor.name AS actor_name
             FROM audit_log a LEFT JOIN users actor ON actor.id = a.actor_id
             WHERE a.user_id = ? AND a.module = 'account'
             ORDER BY a.created_at DESC LIMIT " . max(1, $limit)
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function setActive(int $id, bool $active): void
    {
        $this->pdo->prepare('UPDATE users SET active = ?, updated_at = NOW() WHERE id = ?')->execute([$active ? 1 : 0, $id]);
        if (!$active) {
            // Derruba sessões persistentes; a sessão aberta cai no próximo request.
            $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$id]);
        }
    }

    // ----------------------------------------------------------
    // Planos e pagamentos
    // ----------------------------------------------------------

    public function features(): array
    {
        return $this->pdo->query(
            'SELECT f.id, f.name, f.is_premium,
                    MAX(pf.plan_id = 1) AS free_on, MAX(pf.plan_id = ' . self::PREMIUM_PLAN_ID . ') AS premium_on
             FROM features f LEFT JOIN plan_features pf ON pf.feature_id = f.id
             GROUP BY f.id, f.name, f.is_premium ORDER BY f.id'
        )->fetchAll();
    }

    /** Liga/desliga um recurso num plano (plan_features). */
    public function setFeature(int $featureId, int $planId, bool $on): void
    {
        $sql = $on
            ? 'INSERT IGNORE INTO plan_features (plan_id, feature_id) VALUES (?, ?)'
            : 'DELETE FROM plan_features WHERE plan_id = ? AND feature_id = ?';
        $this->pdo->prepare($sql)->execute([$planId, $featureId]);
    }

    public function setPremiumPrice(float $price): void
    {
        $this->pdo->prepare('UPDATE plans SET price = ? WHERE id = ?')->execute([$price, self::PREMIUM_PLAN_ID]);
    }

    public function recentPayments(int $limit = 20): array
    {
        $stmt = $this->pdo->query(
            'SELECT p.created_at, p.paid_at, p.billing_type, p.value, p.status, p.failure_reason,
                    s.country, s.environment, u.id AS user_id, u.name
             FROM payments p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN subscriptions s ON s.id = p.subscription_id
             ORDER BY p.created_at DESC, p.id DESC LIMIT ' . max(1, $limit)
        );
        return $stmt->fetchAll();
    }

    /** Recebido no mês corrente e cobranças que pedem atenção (atraso/recusa em 30 dias). */
    public function paymentsSummary(): array
    {
        $row = $this->pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN status IN ('RECEIVED','CONFIRMED','RECEIVED_IN_CASH')
                                       AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN value END), 0) AS received,
                    SUM(created_at >= NOW() - INTERVAL 30 DAY
                        AND (status = 'OVERDUE' OR failure_reason IS NOT NULL)) AS attention
             FROM payments"
        )->fetch();
        return ['received' => (float)$row['received'], 'attention' => (int)$row['attention']];
    }
}
