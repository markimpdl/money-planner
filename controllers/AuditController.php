<?php
// =============================================================
// Money Planner v2 — AuditController
// Lists audit_log entries for the authenticated user with filters
// (range, action, module). Page lives at /audit.php under
// Tools → Auditoria in the sidebar (link added in AUDIT-07).
// =============================================================

require_once ROOT_PATH . '/services/AuditService.php';

class AuditController
{
    private const ALLOWED_RANGES = [1, 7, 30];
    private const DEFAULT_RANGE  = 7;

    private AuditService $audit;

    public function __construct()
    {
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $userId = auth_id();

        // ── Filters (validated against allow-lists) ────────────────
        $range  = (int)($_GET['range'] ?? self::DEFAULT_RANGE);
        if (!in_array($range, self::ALLOWED_RANGES, true)) {
            $range = self::DEFAULT_RANGE;
        }

        $action = (string)($_GET['action'] ?? 'all');
        $allowedActions = ['all', AuditService::ACTION_CREATE, AuditService::ACTION_UPDATE, AuditService::ACTION_DELETE];
        if (!in_array($action, $allowedActions, true)) {
            $action = 'all';
        }

        $module = (string)($_GET['module'] ?? 'all');
        $allowedModules = array_merge(['all'], AuditService::VALID_MODULES);
        if (!in_array($module, $allowedModules, true)) {
            $module = 'all';
        }

        // ── Query ───────────────────────────────────────────────────
        $rows = $this->audit->listByUser(
            $userId,
            $module === 'all' ? null : $module,
            $action === 'all' ? null : $action,
            $range,
        );

        // ── View payload ───────────────────────────────────────────
        $availableRanges  = self::ALLOWED_RANGES;
        $availableActions = $allowedActions;
        $availableModules = $allowedModules;

        $selectedRange   = $range;
        $selectedAction  = $action;
        $selectedModule  = $module;

        $activePage = 'audit';
        $pageTitle  = __t('audit.title');
        require ROOT_PATH . '/views/audit/index.php';
    }
}
