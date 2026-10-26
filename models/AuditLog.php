<?php
// =============================================================
// Money Planner v2 — Model: AuditLog
// Records every CUD operation performed by a user across modules.
// Used by AuditService (entry point) and the UNDO module.
// All queries scope by user_id, except purgeOlderThan() which is
// admin/cron-only and purges across all users by retention policy.
// =============================================================

class AuditLog
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = db();
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    /**
     * Inserts a single audit record. Returns the new audit_log id.
     * data_before / data_after are stored as JSON; pass them already
     * encoded (string) or as null. Service layer handles serialization.
     */
    public function insert(
        int $userId,
        string $module,
        string $action,
        ?int $entityId,
        ?string $entityLabel,
        ?string $dataBeforeJson,
        ?string $dataAfterJson,
        string $source = 'manual',
        ?int $actorId = null,
    ): int {
        // actor_id só existe a partir da migration 020; sem autor, mantém o INSERT antigo.
        $stmt = $this->pdo->prepare($actorId === null
            ? 'INSERT INTO audit_log
                (user_id, module, action, entity_id, entity_label,
                 data_before, data_after, source, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            : 'INSERT INTO audit_log
                (user_id, module, action, entity_id, entity_label,
                 data_before, data_after, source, actor_id, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $userId,
            $module,
            $action,
            $entityId,
            $entityLabel,
            $dataBeforeJson,
            $dataAfterJson,
            $source,
            ...($actorId === null ? [] : [$actorId]),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /** Finds an audit row scoped by user. Returns null when absent. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM audit_log WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Same as find() but also enforces a freshness window. The comparison
     * is made entirely in MySQL (NOW() vs created_at) so PHP's timezone
     * does not matter — both sides of the inequality use the same MySQL
     * session timezone.
     */
    public function findRecent(int $id, int $userId, int $maxAgeSeconds): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM audit_log
             WHERE id = ? AND user_id = ?
               AND undone_at IS NULL
               AND created_at >= (NOW() - INTERVAL ? SECOND)
             LIMIT 1'
        );
        $stmt->execute([$id, $userId, $maxAgeSeconds]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Lists audit rows for a user, newest first, with optional filters.
     * - $module = null       → any module
     * - $action = null       → any action
     * - $sinceDays = null    → no lower bound on created_at
     * - $includeUndone=false → omit rows whose action was reverted
     */
    public function listByUser(
        int $userId,
        ?string $module = null,
        ?string $action = null,
        ?int $sinceDays = null,
        bool $includeUndone = false,
    ): array {
        $sql      = 'SELECT * FROM audit_log WHERE user_id = ?';
        $bindings = [$userId];

        if (!$includeUndone) {
            $sql .= ' AND undone_at IS NULL';
        }
        if ($module !== null) {
            $sql       .= ' AND module = ?';
            $bindings[] = $module;
        }
        if ($action !== null) {
            $sql       .= ' AND action = ?';
            $bindings[] = $action;
        }
        if ($sinceDays !== null) {
            $sql       .= ' AND created_at >= (NOW() - INTERVAL ? DAY)';
            $bindings[] = $sinceDays;
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    /**
     * Sets undone_at = NOW() on the given audit row, scoped by user.
     * Called by UndoService after a successful revert. Returns whether
     * a row was updated (false when the row was already undone or not found).
     */
    public function markUndone(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE audit_log
             SET undone_at = NOW()
             WHERE id = ? AND user_id = ? AND undone_at IS NULL'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() > 0;
    }

    // ----------------------------------------------------------
    // Manutenção
    // ----------------------------------------------------------

    /**
     * Hard-deletes audit rows older than $days. Used by the daily cron
     * (scripts/cron/purge-audit-log.php). Returns the number of rows removed.
     */
    public function purgeOlderThan(int $days): int
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM audit_log WHERE created_at < (NOW() - INTERVAL ? DAY)'
        );
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }
}
