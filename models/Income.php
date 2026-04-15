<?php
// =============================================================
// Money Planner v2 — Model: Income
// Schema v2: sem coluna active — excluir para remover
// =============================================================

class Income
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Todas as receitas do usuário com nome da pessoa. */
    public function all(int $userId, bool $hidePast = false): array
    {
        $cutoffClause = $hidePast ? $this->pastClause() : '';
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ?' . $cutoffClause . '
             ORDER BY i.start_date DESC, i.description'
        );
        $params = [$userId];
        if ($hidePast) {
            $params[] = date('Y-m-01');
            $params[] = date('Y-m-01');
        }
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Receitas manuais (não auto-geradas) do usuário. */
    public function manual(int $userId, bool $hidePast = false): array
    {
        $cutoffClause = $hidePast ? $this->pastClause() : '';
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ? AND i.auto_generated = 0' . $cutoffClause . '
             ORDER BY i.start_date DESC, i.description'
        );
        $params = [$userId];
        if ($hidePast) {
            $params[] = date('Y-m-01');
            $params[] = date('Y-m-01');
        }
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Cláusula SQL que filtra registros passados.
     * Passado = unique com start_date antes do mês atual
     *         OU recurring com end_date antes do mês atual.
     * Requer 2 bindings: cutoff, cutoff.
     */
    private function pastClause(): string
    {
        return ' AND (
            (i.entry_type = \'unique\'    AND i.start_date >= ?)
         OR (i.entry_type = \'recurring\' AND (i.end_date IS NULL OR i.end_date >= ?))
        )';
    }

    /** Busca receita por ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.id = ? AND i.user_id = ?
             LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Receitas ativas para cálculo de projeções. */
    public function forProjection(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, p.name AS person_name
             FROM incomes i
             LEFT JOIN people p ON p.id = i.person_id
             WHERE i.user_id = ?
             ORDER BY i.start_date'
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
            'INSERT INTO incomes
                (user_id, person_id, description, amount, currency, entry_type,
                 start_date, end_date, auto_generated, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['person_id'] ?: null,
            $data['description'],
            $data['amount'],
            $data['currency'],
            $data['entry_type'],
            $data['start_date'],
            $data['end_date'] ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE incomes
             SET person_id   = ?,
                 description = ?,
                 amount      = ?,
                 currency    = ?,
                 entry_type  = ?,
                 start_date  = ?,
                 end_date    = ?,
                 updated_at  = NOW()
             WHERE id = ? AND user_id = ? AND auto_generated = 0'
        );
        return $stmt->execute([
            $data['person_id'] ?: null,
            $data['description'],
            $data['amount'],
            $data['currency'],
            $data['entry_type'],
            $data['start_date'],
            $data['end_date'] ?: null,
            $id,
            $userId,
        ]);
    }

    /** Exclui receita manual (protege auto_generated). */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM incomes WHERE id = ? AND user_id = ? AND auto_generated = 0'
        );
        return $stmt->execute([$id, $userId]);
    }

    /** Vincula movimentação de reserva após criação (usado em transações de reserva). */
    public function updateReserveMovementId(int $id, int $movementId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE incomes SET reserve_movement_id = ? WHERE id = ?'
        );
        return $stmt->execute([$movementId, $id]);
    }
}
