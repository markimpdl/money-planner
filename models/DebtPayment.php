<?php
// =============================================================
// OrtoFin — Model: DebtPayment (pagamentos/recebimentos de uma dívida)
// =============================================================

class DebtPayment
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** Em ordem cronológica (o extrato calcula o saldo corrido nessa ordem). */
    public function forDebt(int $debtId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM debt_payments
             WHERE debt_id = ? AND user_id = ?
             ORDER BY paid_on, id'
        );
        $stmt->execute([$debtId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM debt_payments WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Caminhos dos comprovantes de uma dívida (para apagar os arquivos junto). */
    public function receiptPathsForDebt(int $debtId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT receipt_path FROM debt_payments
             WHERE debt_id = ? AND user_id = ? AND receipt_path IS NOT NULL'
        );
        $stmt->execute([$debtId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(int $userId, int $debtId, array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO debt_payments
                (debt_id, user_id, paid_on, amount, notes, receipt_path, receipt_mime, receipt_name, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $debtId, $userId, $d['paid_on'], $d['amount'], $d['notes'] ?: null,
            $d['receipt_path'] ?? null, $d['receipt_mime'] ?? null, $d['receipt_name'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM debt_payments WHERE id = ? AND user_id = ?');
        return $stmt->execute([$id, $userId]);
    }
}
