<?php
// =============================================================
// Money Planner v2 — Model: Feature
// =============================================================

class Feature
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    /** All features with their premium flag. */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM features ORDER BY name');
        return $stmt->fetchAll();
    }

    /**
     * Returns all features unlocked for a given plan,
     * keyed by feature name for O(1) lookup.
     *
     * Example: ['ai_consultor' => true, 'crypto_module' => true]
     */
    public function forPlan(int $planId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT f.name
             FROM features f
             JOIN plan_features pf ON pf.feature_id = f.id
             WHERE pf.plan_id = ?'
        );
        $stmt->execute([$planId]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['name']] = true;
        }
        return $result;
    }

    /**
     * Returns every feature with its access status for a given plan.
     * Useful for admin/plan management screens.
     */
    public function allWithAccess(int $planId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT f.*,
                    IF(f.is_premium = 0 OR pf.plan_id IS NOT NULL, 1, 0) AS has_access
             FROM features f
             LEFT JOIN plan_features pf
               ON pf.feature_id = f.id AND pf.plan_id = ?
             ORDER BY f.name'
        );
        $stmt->execute([$planId]);
        return $stmt->fetchAll();
    }
}
