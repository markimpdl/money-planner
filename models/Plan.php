<?php
// =============================================================
// Money Planner v2 — Model: Plan
// =============================================================

class Plan
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** All plans (active and inactive). */
    public function all(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM plans ORDER BY price ASC'
        );
        return $stmt->fetchAll();
    }

    /** Active plans only — for sign-up / upgrade screens. */
    public function active(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM plans WHERE is_active = 1 ORDER BY price ASC'
        );
        return $stmt->fetchAll();
    }

    /** Find plan by ID. */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM plans WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Free plan record (id = 1). */
    public function free(): ?array
    {
        return $this->find(1);
    }
}
