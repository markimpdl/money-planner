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

    /**
     * Internal/noise fields that aren't useful in the diff view.
     * Stripped from create/delete snapshots; for updates, ignored
     * when computing "changed fields".
     */
    private const HIDDEN_FIELDS = [
        'id', 'user_id', 'created_at', 'updated_at',
        'reserve_movement_id', 'auto_generated',
    ];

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

        $showUndone = ($_GET['show_undone'] ?? '') === '1';

        // ── Query ───────────────────────────────────────────────────
        $rows = $this->audit->listByUser(
            $userId,
            $module === 'all' ? null : $module,
            $action === 'all' ? null : $action,
            $range,
            $showUndone,
        );

        // ── Pre-compute the detail HTML for each audit so the view
        // can drop it into a shared modal when the user clicks "Detalhes".
        $detailHtmlMap = [];
        foreach ($rows as $row) {
            $detailHtmlMap[(int)$row['id']] = $this->buildDetailHtml($row);
        }

        // ── View payload ───────────────────────────────────────────
        $availableRanges  = self::ALLOWED_RANGES;
        $availableActions = $allowedActions;
        $availableModules = $allowedModules;

        $selectedRange   = $range;
        $selectedAction  = $action;
        $selectedModule  = $module;
        $selectedShowUndone = $showUndone;

        $activePage = 'audit';
        $pageTitle  = __t('audit.title');
        require ROOT_PATH . '/views/audit/index.php';
    }

    // ----------------------------------------------------------
    // Diff rendering (AUDIT-06)
    // ----------------------------------------------------------

    /**
     * Builds a small HTML snippet describing what changed in a single
     * audit row. Rendered into a shared modal on the listing page.
     *
     * - create → table of (field, after)
     * - update → table of (field, before, after) for changed fields only
     * - delete → table of (field, before)
     */
    private function buildDetailHtml(array $row): string
    {
        $action = (string)$row['action'];
        $before = $this->decode($row['data_before'] ?? null);
        $after  = $this->decode($row['data_after']  ?? null);

        if ($action === AuditService::ACTION_CREATE) {
            return $this->renderTwoColumnTable(
                __t('audit.diff.field'),
                __t('audit.diff.value'),
                $this->snapshotRows($after),
            );
        }

        if ($action === AuditService::ACTION_DELETE) {
            return $this->renderTwoColumnTable(
                __t('audit.diff.field'),
                __t('audit.diff.value'),
                $this->snapshotRows($before),
            );
        }

        // update — only changed fields
        $changedRows = [];
        $allKeys = array_unique(array_merge(array_keys($before), array_keys($after)));
        sort($allKeys);
        foreach ($allKeys as $field) {
            if (in_array($field, self::HIDDEN_FIELDS, true)) {
                continue;
            }
            $beforeVal = $before[$field] ?? null;
            $afterVal  = $after[$field]  ?? null;
            if ($this->scalarsEqual($beforeVal, $afterVal)) {
                continue;
            }
            $changedRows[] = [
                'label'  => $this->fieldLabel($field),
                'before' => $this->formatValue($field, $beforeVal),
                'after'  => $this->formatValue($field, $afterVal),
            ];
        }

        if (empty($changedRows)) {
            return '<p class="text-muted small mb-0">' . e(__t('audit.diff.no_changes')) . '</p>';
        }

        return $this->renderThreeColumnTable(
            __t('audit.diff.field'),
            __t('audit.diff.before'),
            __t('audit.diff.after'),
            $changedRows,
        );
    }

    private function snapshotRows(array $data): array
    {
        $rows = [];
        foreach ($data as $field => $value) {
            if (in_array($field, self::HIDDEN_FIELDS, true)) {
                continue;
            }
            $rows[] = [
                'label' => $this->fieldLabel($field),
                'value' => $this->formatValue($field, $value),
            ];
        }
        return $rows;
    }

    private function renderTwoColumnTable(string $col1, string $col2, array $rows): string
    {
        if (empty($rows)) {
            return '<p class="text-muted small mb-0">' . e(__t('audit.diff.no_changes')) . '</p>';
        }
        $html  = '<table class="table table-sm align-middle mb-0">';
        $html .= '<thead class="table-light"><tr><th>' . e($col1) . '</th><th>' . e($col2) . '</th></tr></thead>';
        $html .= '<tbody>';
        foreach ($rows as $r) {
            $html .= '<tr>';
            $html .= '<td class="text-muted small">' . e($r['label']) . '</td>';
            $html .= '<td class="fw-semibold">' . e($r['value']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private function renderThreeColumnTable(string $col1, string $col2, string $col3, array $rows): string
    {
        $html  = '<table class="table table-sm align-middle mb-0">';
        $html .= '<thead class="table-light"><tr>';
        $html .= '<th>' . e($col1) . '</th>';
        $html .= '<th class="text-danger">' . e($col2) . '</th>';
        $html .= '<th class="text-success">' . e($col3) . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr>';
            $html .= '<td class="text-muted small">' . e($r['label']) . '</td>';
            $html .= '<td><span class="text-decoration-line-through text-muted">' . e($r['before']) . '</span></td>';
            $html .= '<td class="fw-semibold">' . e($r['after']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    // ----------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------

    /** @return array<string,mixed> */
    private function decode(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** Treats numeric-string vs int as equal so trivial casts don't show as changes. */
    private function scalarsEqual($a, $b): bool
    {
        if (is_array($a) || is_array($b)) {
            return $a === $b;
        }
        if ($a === null && $b === null) {
            return true;
        }
        if ($a === null || $b === null) {
            return false;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return (float)$a === (float)$b;
        }
        return (string)$a === (string)$b;
    }

    private function fieldLabel(string $field): string
    {
        // __t falls back to the key when missing; AUDIT-07 will populate
        // sensible labels in pt.php / en.php.
        return __t('audit.field.' . $field);
    }

    private function formatValue(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_array($value)) {
            return (string)json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        // Datetime fields
        if (str_ends_with($field, '_at')) {
            $ts = strtotime((string)$value);
            return $ts ? date('d/m/Y H:i', $ts) : (string)$value;
        }
        if (str_ends_with($field, '_date')) {
            $ts = strtotime((string)$value);
            return $ts ? date('d/m/Y', $ts) : (string)$value;
        }

        // Numeric — money-like with 2 decimals
        if (in_array($field, ['amount', 'value', 'balance', 'original_balance'], true)) {
            return number_format((float)$value, 2, ',', '.');
        }
        // Numeric — crypto/precise with up to 8 decimals (trimmed)
        if (in_array($field, ['amount_btc', 'purchase_price_usd', 'qty'], true)) {
            $formatted = number_format((float)$value, 8, ',', '.');
            return rtrim(rtrim($formatted, '0'), ',');
        }

        // Booleans
        if (in_array($field, ['active', 'from_balance', 'yield_enabled'], true)) {
            $isTrue = ($value === true || $value === 1 || $value === '1' || $value === 'true');
            return $isTrue ? __t('audit.yes') : __t('audit.no');
        }

        return (string)$value;
    }
}
