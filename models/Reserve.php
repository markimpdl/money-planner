<?php
// =============================================================
// Money Planner v2 — Model: Reserve
// Etapa 3: original_balance, from_balance
// =============================================================

class Reserve
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Tipos de reserva
    // ----------------------------------------------------------

    public static function types(): array
    {
        return [
            'emergency'  => 'reserve.type.emergency',
            'savings'    => 'reserve.type.savings',
            'investment' => 'reserve.type.investment',
            'travel'     => 'reserve.type.travel',
            'other'      => 'reserve.type.other',
        ];
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    public function all(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reserves WHERE user_id = ? ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function active(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reserves WHERE user_id = ? AND active = 1 ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reserves WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function totalByCurrency(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT currency, SUM(balance) AS total
             FROM reserves WHERE user_id = ? AND active = 1 GROUP BY currency'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reserves
                (user_id, name, reserve_type, balance, original_balance,
                 from_balance, currency, active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['name'],
            $data['reserve_type'],
            $data['balance'],
            $data['balance'],          // original_balance = balance inicial
            $data['from_balance'] ? 1 : 0,
            $data['currency'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Editar apenas metadados — não altera balance (gerido por movimentações). */
    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reserves
             SET name         = ?,
                 reserve_type = ?,
                 currency     = ?,
                 updated_at   = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $data['name'],
            $data['reserve_type'],
            $data['currency'],
            $id,
            $userId,
        ]);
    }

    public function updateBalance(int $id, int $userId, float $balance): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reserves SET balance = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$balance, $id, $userId]);
    }

    public function deactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reserves SET active = 0, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    public function reactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reserves SET active = 1, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
