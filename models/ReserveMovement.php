<?php
// =============================================================
// Money Planner v2 — Model: ReserveMovement
// Tipos: deposit | withdraw_to_balance | pay_with_reserve
// =============================================================

class ReserveMovement
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Tipos
    // ----------------------------------------------------------

    public static function types(): array
    {
        return [
            'deposit'              => 'movement.type.deposit',
            'withdraw_to_balance'  => 'movement.type.withdraw_to_balance',
            'pay_with_reserve'     => 'movement.type.pay_with_reserve',
        ];
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    public function allByReserve(int $reserveId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rm.*,
                    i.description  AS income_description,
                    e.description  AS expense_description
             FROM reserve_movements rm
             LEFT JOIN incomes  i ON i.id = rm.income_id
             LEFT JOIN expenses e ON e.id = rm.expense_id
             WHERE rm.reserve_id = ? AND rm.user_id = ?
             ORDER BY rm.movement_date DESC, rm.id DESC'
        );
        $stmt->execute([$reserveId, $userId]);
        return $stmt->fetchAll();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM reserve_movements WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    /**
     * Insere um movimento.
     * income_id e expense_id podem ser null; serão preenchidos depois com updateLinks().
     */
    public function create(
        int     $reserveId,
        int     $userId,
        string  $type,
        float   $amount,
        int     $fromBalance,
        string  $movementDate,
        ?string $notes       = null,
        ?int    $incomeId    = null,
        ?int    $expenseId   = null
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reserve_movements
                (reserve_id, user_id, type, amount, from_balance,
                 income_id, expense_id, movement_date, notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $reserveId,
            $userId,
            $type,
            $amount,
            $fromBalance,
            $incomeId,
            $expenseId,
            $movementDate,
            $notes ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Atualiza income_id e/ou expense_id após inserção (resolve dependência circular). */
    public function updateLinks(int $id, ?int $incomeId, ?int $expenseId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE reserve_movements SET income_id = ?, expense_id = ? WHERE id = ?'
        );
        return $stmt->execute([$incomeId, $expenseId, $id]);
    }

    /** Exclui a movimentação do usuário. O estorno de saldo e a remoção do
     *  lançamento vinculado são responsabilidade do chamador (transação). */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM reserve_movements WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
