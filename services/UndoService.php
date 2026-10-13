<?php
// =============================================================
// Money Planner v2 — UndoService
// Reverts a recently-recorded audit_log action by writing the
// inverse SQL operation. Reads data_before / data_after directly
// from the audit row (validated by AuditService::findRecent()).
//
// Scope: income, expense and asset. Other modules return
// 'unsupported' and the controller surfaces a friendly message.
//
// Reversal table:
//   create  → DELETE the entity by id (still belongs to user)
//   update  → UPDATE the entity, applying data_before
//   delete  → INSERT the entity from data_before (preserving id)
//
// On success, the audit row gets marked with undone_at = NOW() so
// the audit listing can hide / strikethrough it. The mark itself is
// outside the SQL transaction (best-effort) — failing to mark does
// not undo the revert.
// =============================================================

require_once ROOT_PATH . '/services/AuditService.php';

class UndoService
{
    public const RESULT_OK          = 'ok';
    public const RESULT_UNSUPPORTED = 'unsupported';
    public const RESULT_FAILED      = 'failed';

    /**
     * Per-module column whitelist. Used to filter data_before / data_after
     * before building dynamic SQL — keys not in this list are ignored, so
     * a future schema change in audit_log doesn't open up SQL injection.
     */
    private const COLUMNS = [
        'income' => [
            'user_id', 'person_id', 'description', 'amount', 'currency',
            'entry_type', 'start_date', 'end_date', 'auto_generated',
            'created_at', 'updated_at', 'reserve_movement_id', 'source',
        ],
        'expense' => [
            'user_id', 'person_id', 'description', 'amount', 'currency',
            'category', 'entry_type', 'expense_nature',
            'recurrence_interval', 'recurrence_unit',
            'start_date', 'end_date', 'auto_generated',
            'created_at', 'updated_at', 'reserve_movement_id', 'source',
        ],
        'asset' => [
            'user_id', 'name', 'asset_type', 'value', 'currency',
            'description', 'active', 'created_at', 'updated_at', 'source',
        ],
    ];

    private const TABLES = [
        'income'  => 'incomes',
        'expense' => 'expenses',
        'asset'   => 'assets',
    ];

    private AuditService $audit;

    public function __construct()
    {
        $this->audit = new AuditService();
    }

    /**
     * Reverts the action recorded in $audit. The audit row is assumed to
     * have already been validated for ownership and freshness by the
     * caller (AuditService::findRecent()). Returns one of the RESULT_*
     * constants.
     */
    public function revert(array $audit, int $userId): string
    {
        $module = (string)($audit['module'] ?? '');
        if (!array_key_exists($module, self::TABLES)) {
            return self::RESULT_UNSUPPORTED;
        }

        $action   = (string)($audit['action'] ?? '');
        $entityId = (int)($audit['entity_id'] ?? 0);
        $before   = $this->decode($audit['data_before'] ?? null);
        $after    = $this->decode($audit['data_after']  ?? null);

        if ($entityId <= 0) {
            return self::RESULT_FAILED;
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            switch ($action) {
                case 'create':
                    $this->revertCreate($pdo, $module, $entityId, $userId);
                    break;
                case 'update':
                    if (empty($before)) {
                        throw new RuntimeException('update audit has empty data_before');
                    }
                    $this->revertUpdate($pdo, $module, $entityId, $userId, $before);
                    break;
                case 'delete':
                    if (empty($before)) {
                        throw new RuntimeException('delete audit has empty data_before');
                    }
                    $this->revertDelete($pdo, $module, $entityId, $userId, $before);
                    break;
                default:
                    throw new RuntimeException("Unknown action: {$action}");
            }

            $pdo->commit();

            // Best-effort: mark the audit row as undone so the listing
            // hides it by default. A failure here doesn't roll back the
            // revert — the user's data is already restored.
            $this->audit->markUndone((int)$audit['id'], $userId);

            return self::RESULT_OK;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log(sprintf(
                '[UndoService] revert failed (module=%s, action=%s, entity=%d): %s',
                $module, $action, $entityId, $e->getMessage()
            ));
            return self::RESULT_FAILED;
        }
    }

    // ----------------------------------------------------------
    // Reversões
    // ----------------------------------------------------------

    private function revertCreate(PDO $pdo, string $module, int $entityId, int $userId): void
    {
        $table = self::TABLES[$module];
        $stmt = $pdo->prepare(
            "DELETE FROM `{$table}` WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$entityId, $userId]);
    }

    private function revertUpdate(PDO $pdo, string $module, int $entityId, int $userId, array $before): void
    {
        $table   = self::TABLES[$module];
        $allowed = $this->filterColumns($module, $before);
        // Ownership is fixed via WHERE; never let user_id be reassigned.
        unset($allowed['user_id']);
        if (empty($allowed)) {
            return;
        }

        $sets   = [];
        $values = [];
        foreach ($allowed as $col => $val) {
            $sets[]   = "`{$col}` = ?";
            $values[] = $val;
        }
        $values[] = $entityId;
        $values[] = $userId;

        $sql  = "UPDATE `{$table}` SET " . implode(', ', $sets);
        $sql .= ' WHERE id = ? AND user_id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    }

    private function revertDelete(PDO $pdo, string $module, int $entityId, int $userId, array $before): void
    {
        $table   = self::TABLES[$module];
        $allowed = $this->filterColumns($module, $before);

        // Force-set ownership and id so the reinserted row is owned by the
        // current user with the original primary key.
        $allowed['user_id'] = $userId;
        $allowed['id']      = $entityId;

        $cols   = array_keys($allowed);
        $values = array_values($allowed);
        $colsSql         = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $placeholdersSql = implode(', ', array_fill(0, count($cols), '?'));

        $sql  = "INSERT INTO `{$table}` ({$colsSql}) VALUES ({$placeholdersSql})";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    }

    // ----------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------

    /**
     * Keeps only entries whose key is on the module's allow-list, plus
     * the special "id" column. Returns the filtered associative array.
     */
    private function filterColumns(string $module, array $data): array
    {
        $allow = array_flip(array_merge(['id'], self::COLUMNS[$module]));
        return array_intersect_key($data, $allow);
    }

    /** @return array<string,mixed> */
    private function decode(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
