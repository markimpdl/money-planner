<?php
// =============================================================
// Money Planner v2 — Model: BtcHolding
// Schema v2: amount_btc, purchase_price_usd, purchase_date, notes
// (era quantity_btc, reference_date, description — sem preço de compra)
// =============================================================

class BtcHolding
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Todos os holdings do usuário. */
    public function all(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM btc_holdings WHERE user_id = ? ORDER BY purchase_date DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Busca holding por ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM btc_holdings WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Soma total de BTC do usuário. */
    public function totalBtc(int $userId): float
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(amount_btc), 0) AS total FROM btc_holdings WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        return (float)($stmt->fetch()['total'] ?? 0);
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO btc_holdings (user_id, amount_btc, purchase_price_usd, purchase_date, notes, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['amount_btc'],
            $data['purchase_price_usd'],
            $data['purchase_date'],
            $data['notes'] ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE btc_holdings
             SET amount_btc         = ?,
                 purchase_price_usd = ?,
                 purchase_date      = ?,
                 notes              = ?,
                 updated_at         = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $data['amount_btc'],
            $data['purchase_price_usd'],
            $data['purchase_date'],
            $data['notes'] ?: null,
            $id,
            $userId,
        ]);
    }

    /** Exclui um holding. */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM btc_holdings WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
