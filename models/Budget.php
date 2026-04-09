<?php
// =============================================================
// Money Planner v2 — Model: Budget
// One standing monthly budget per user per expense category.
// Used only for projection — never represents a real expense.
// =============================================================

require_once ROOT_PATH . '/models/Expense.php'; // categories()

class Budget
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Todos os orçamentos do usuário, ordenados por categoria. */
    public function allByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM budgets WHERE user_id = ? ORDER BY category'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Orçamentos indexados por categoria ['food' => [...], ...]. */
    public function indexedByCategory(int $userId): array
    {
        $indexed = [];
        foreach ($this->allByUser($userId) as $row) {
            $indexed[$row['category']] = $row;
        }
        return $indexed;
    }

    /** Busca orçamento por ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM budgets WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Busca orçamento por categoria para validação de unicidade. */
    public function findByCategory(int $userId, string $category): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM budgets WHERE user_id = ? AND category = ? LIMIT 1'
        );
        $stmt->execute([$userId, $category]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Retorna categorias que ainda não têm orçamento.
     * Usado para filtrar o select no formulário de criação.
     */
    public function unusedCategories(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT category FROM budgets WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $used = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_diff(array_keys(Expense::categories()), $used));
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO budgets (user_id, category, amount, currency, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $userId,
            $data['category'],
            $data['amount'],
            $data['currency'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Atualiza apenas amount e currency (category é a chave de negócio). */
    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE budgets
             SET amount = ?, currency = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([
            $data['amount'],
            $data['currency'],
            $id,
            $userId,
        ]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM budgets WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
