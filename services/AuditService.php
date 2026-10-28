<?php
// =============================================================
// Money Planner v2 — AuditService
// Entry point for recording, listing and purging audit_log rows.
// Controllers call record() after every CUD operation; the UNDO
// module reads back via findRecent() inside the 10-second window.
//
// Design notes:
//   - record() is tolerant: any exception is logged and swallowed
//     so a failing audit never breaks the main operation.
//   - Hash-like fields (password_hash, remember_token, csrf, etc.)
//     are scrubbed before serialization to avoid leaking secrets
//     into JSON columns.
// =============================================================

require_once ROOT_PATH . '/models/AuditLog.php';

class AuditService
{
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';

    public const SOURCE_MANUAL     = 'manual';
    public const SOURCE_CONSULTANT = 'consultant';

    public const VALID_MODULES = [
        'income', 'expense', 'reserve', 'asset',
        'crypto', 'budget', 'person', 'profile',
    ];

    /** Field names whose values are replaced with "***" before storage. */
    private const SENSITIVE_FIELDS = [
        'password', 'password_hash', 'remember_token',
        'csrf_token', 'reset_token', 'api_key',
    ];

    private AuditLog $model;

    public function __construct()
    {
        $this->model = new AuditLog();
    }

    // ----------------------------------------------------------
    // Escrita
    // ----------------------------------------------------------

    /**
     * Records a single CUD operation. Returns the new audit_log id on
     * success or 0 on failure (caller may use the id as undo token).
     *
     * Failures are logged via error_log and silently swallowed — auditing
     * must never break the main flow.
     *
     * $source tells where the action came from: the module's form
     * (SOURCE_MANUAL) or the AI consultant chat (SOURCE_CONSULTANT).
     */
    public function record(
        int $userId,
        string $module,
        string $action,
        ?int $entityId,
        ?string $entityLabel,
        ?array $dataBefore,
        ?array $dataAfter,
        string $source = self::SOURCE_MANUAL,
        ?int $actorId = null,
    ): int {
        try {
            $beforeJson = $this->encode($dataBefore);
            $afterJson  = $this->encode($dataAfter);

            return $this->model->insert(
                $userId,
                $module,
                $action,
                $entityId,
                $entityLabel,
                $beforeJson,
                $afterJson,
                $source,
                $actorId,
            );
        } catch (Throwable $e) {
            error_log(sprintf(
                '[AuditService] record failed (user=%d, module=%s, action=%s): %s',
                $userId, $module, $action, $e->getMessage()
            ));
            return 0;
        }
    }

    // ----------------------------------------------------------
    // Consultas
    // ----------------------------------------------------------

    /**
     * Returns an audit row only if it belongs to the user AND was created
     * within the last $maxAgeSeconds (default 10s — the UNDO window).
     * Returns null otherwise. Used by the UNDO endpoint to validate tokens.
     *
     * The freshness check happens inside MySQL (NOW() vs created_at), so
     * a mismatch between PHP's date_default_timezone and the MySQL
     * session timezone cannot cause false expirations.
     */
    public function findRecent(int $userId, int $auditId, int $maxAgeSeconds = 10): ?array
    {
        return $this->model->findRecent($auditId, $userId, $maxAgeSeconds);
    }

    /**
     * Lists audit rows for a user with optional filters. Wraps the model
     * call; controllers should validate filter values before passing them.
     */
    public function listByUser(
        int $userId,
        ?string $module = null,
        ?string $action = null,
        ?int $sinceDays = null,
        bool $includeUndone = false,
    ): array {
        return $this->model->listByUser($userId, $module, $action, $sinceDays, $includeUndone);
    }

    /**
     * Marks an audit row as undone. Idempotent — already-undone rows
     * return false. Called by UndoService::revert() after a successful
     * inverse SQL operation.
     */
    public function markUndone(int $auditId, int $userId): bool
    {
        return $this->model->markUndone($auditId, $userId);
    }

    // ----------------------------------------------------------
    // Manutenção
    // ----------------------------------------------------------

    /** Delegates to the model. Used by scripts/cron/purge-audit-log.php. */
    public function purgeOlderThan(int $days): int
    {
        return $this->model->purgeOlderThan($days);
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    private function encode(?array $data): ?string
    {
        if ($data === null) {
            return null;
        }
        $scrubbed = $this->scrub($data);
        $json     = json_encode($scrubbed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? null : $json;
    }

    /** Replaces values of sensitive keys with "***". */
    private function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, self::SENSITIVE_FIELDS, true)) {
                $data[$key] = '***';
            } elseif (is_array($value)) {
                $data[$key] = $this->scrub($value);
            }
        }
        return $data;
    }
}
