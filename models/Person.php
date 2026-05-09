<?php
// =============================================================
// Money Planner v2 — Model: Person
// Todos os métodos filtram/validam por user_id
// =============================================================

class Person
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Todas as pessoas do usuário (ativas e inativas). */
    public function all(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM people WHERE user_id = ? ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Apenas pessoas ativas do usuário — para dropdowns. */
    public function active(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name FROM people WHERE user_id = ? AND active = 1 ORDER BY name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Busca uma pessoa pelo ID validando que pertence ao usuário. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM people WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO people (user_id, name, active, created_at, updated_at)
             VALUES (?, ?, 1, NOW(), NOW())'
        );
        $stmt->execute([$userId, $data['name']]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE people SET name = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$data['name'], $id, $userId]);
    }

    public function deactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE people SET active = 0, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    public function reactivate(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE people SET active = 1, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }

    /**
     * Exclui pessoa. Receitas/despesas vinculadas devem ser apagadas
     * pelo controller antes — o FK em incomes/expenses é ON DELETE SET NULL.
     */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM people WHERE id = ? AND user_id = ?'
        );
        return $stmt->execute([$id, $userId]);
    }
}
