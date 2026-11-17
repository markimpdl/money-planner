<?php
// =============================================================
// OrtoFin — Model: Debt (dívidas a pagar e a receber)
// Módulo isolado: não alimenta saldo, projeções nem lançamentos.
// =============================================================

class Debt
{
    public const DIRECTIONS = ['payable', 'receivable'];
    public const CURRENCIES = ['BRL', 'AED', 'USD', 'EUR', 'GBP', 'INR'];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** Dívidas do usuário com o total já pago/recebido de cada uma. */
    public function allWithPaid(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*,
                    COALESCE(SUM(p.amount), 0) AS paid_total,
                    COUNT(p.id)                AS payment_count,
                    MAX(p.paid_on)             AS last_paid_on
             FROM debts d
             LEFT JOIN debt_payments p ON p.debt_id = d.id AND p.user_id = d.user_id
             WHERE d.user_id = ?
             GROUP BY d.id
             ORDER BY d.closed_at IS NOT NULL, d.first_due_date, d.id'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM debts WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(int $userId, array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO debts
                (user_id, direction, counterparty, description, currency, principal,
                 total_interest, installments, first_due_date, notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $userId, $d['direction'], $d['counterparty'], $d['description'] ?: null,
            $d['currency'], $d['principal'], $d['total_interest'], $d['installments'],
            $d['first_due_date'], $d['notes'] ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $d): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE debts
             SET direction = ?, counterparty = ?, description = ?, currency = ?,
                 principal = ?, total_interest = ?, installments = ?,
                 first_due_date = ?, notes = ?
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $d['direction'], $d['counterparty'], $d['description'] ?: null, $d['currency'],
            $d['principal'], $d['total_interest'], $d['installments'],
            $d['first_due_date'], $d['notes'] ?: null, $id, $userId,
        ]);
    }

    public function setClosed(int $id, int $userId, bool $closed): bool
    {
        $stmt = $this->pdo->prepare($closed
            ? 'UPDATE debts SET closed_at = NOW() WHERE id = ? AND user_id = ?'
            : 'UPDATE debts SET closed_at = NULL WHERE id = ? AND user_id = ?');
        return $stmt->execute([$id, $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM debts WHERE id = ? AND user_id = ?');
        return $stmt->execute([$id, $userId]);
    }
}
