<?php
// =============================================================
// OrtoFin — AuditController (Histórico)
// Lists audit_log entries for the authenticated user with filters
// (origin, range, action, module) and lets the user undo eligible
// rows straight from the history.
//
// Undo from the history is wider than the 10-second toast
// (/undo.php): a row is eligible when it was not undone yet, belongs
// to a module UndoService supports, is at most UNDO_DAYS old and is
// the latest change still in effect for that entity — reverting an
// older change would overwrite edits made after it.
// =============================================================

require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/UndoService.php';

class AuditController
{
    private const ALLOWED_RANGES  = [1, 7, 30];
    private const DEFAULT_RANGE   = 7;
    private const ALLOWED_SOURCES = ['all', AuditService::SOURCE_CONSULTANT, AuditService::SOURCE_MANUAL];
    private const UNDO_MODULES    = ['income', 'expense', 'asset'];
    private const UNDO_DAYS       = 7;

    /**
     * Internal/noise fields that aren't useful in the diff view.
     * Stripped from create/delete snapshots; for updates, ignored
     * when computing "changed fields".
     */
    private const HIDDEN_FIELDS = [
        'id', 'user_id', 'created_at', 'updated_at',
        'reserve_movement_id', 'auto_generated', 'source',
    ];

    private AuditService $audit;

    public function __construct()
    {
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $userId  = auth_id();
        $filters = $this->filtersFrom($_GET);

        $rows = $this->audit->listByUser(
            $userId,
            $filters['module'] === 'all' ? null : $filters['module'],
            $filters['action'] === 'all' ? null : $filters['action'],
            $filters['range'],
            $filters['show_undone'],
        );

        if ($filters['source'] !== 'all') {
            $rows = array_values(array_filter(
                $rows,
                fn(array $r): bool => ($r['source'] ?? AuditService::SOURCE_MANUAL) === $filters['source'],
            ));
        }

        $undoable = $this->undoableIds($userId);

        $entries = [];
        foreach ($rows as $row) {
            $entries[] = $this->presentRow($row, isset($undoable[(int)$row['id']]));
        }

        // ── View payload ───────────────────────────────────────────
        $availableRanges  = self::ALLOWED_RANGES;
        $availableActions = ['all', AuditService::ACTION_CREATE, AuditService::ACTION_UPDATE, AuditService::ACTION_DELETE];
        $availableModules = array_merge(['all'], AuditService::VALID_MODULES);
        $availableSources = self::ALLOWED_SOURCES;

        $selectedRange      = $filters['range'];
        $selectedAction     = $filters['action'];
        $selectedModule     = $filters['module'];
        $selectedSource     = $filters['source'];
        $selectedShowUndone = $filters['show_undone'];
        $undoDays           = self::UNDO_DAYS;

        // Current filters without the origin (each tab sets its own).
        $filterQuery = [
            'range'  => $selectedRange,
            'action' => $selectedAction,
            'module' => $selectedModule,
        ] + ($selectedShowUndone ? ['show_undone' => '1'] : []);

        $activePage = 'audit';
        $pageTitle  = __t('hist.title');
        $pageCss    = ['history'];
        require ROOT_PATH . '/views/audit/index.php';
    }

    /** POST /audit.php (do=undo) — reverts one eligible history row. */
    public function undo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/audit.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $auditId = (int)($_POST['audit_id'] ?? 0);
        $filters = $this->filtersFrom($_POST);
        $back    = '/audit.php?' . http_build_query([
            'range'  => $filters['range'],
            'action' => $filters['action'],
            'module' => $filters['module'],
            'source' => $filters['source'],
        ] + ($filters['show_undone'] ? ['show_undone' => '1'] : []));

        $undoable = $this->undoableIds($userId);
        $audit    = ($auditId > 0 && isset($undoable[$auditId]))
            ? $this->audit->findRecent($userId, $auditId, self::UNDO_DAYS * 86400)
            : null;

        if (!$audit) {
            flash('warning', __t('hist.undo_unavailable'));
            redirect($back);
        }

        $result = (new UndoService())->revert($audit, $userId);
        match ($result) {
            UndoService::RESULT_OK          => flash('success', __t('undo.success')),
            UndoService::RESULT_UNSUPPORTED => flash('warning', __t('undo.unsupported')),
            default                         => flash('danger', __t('undo.failed')),
        };
        redirect($back);
    }

    // ----------------------------------------------------------
    // Filters / eligibility
    // ----------------------------------------------------------

    /** Validates filter values against allow-lists. */
    private function filtersFrom(array $src): array
    {
        $range = (int)($src['range'] ?? self::DEFAULT_RANGE);
        if (!in_array($range, self::ALLOWED_RANGES, true)) {
            $range = self::DEFAULT_RANGE;
        }

        $action = (string)($src['action'] ?? 'all');
        if (!in_array($action, ['all', AuditService::ACTION_CREATE, AuditService::ACTION_UPDATE, AuditService::ACTION_DELETE], true)) {
            $action = 'all';
        }

        $module = (string)($src['module'] ?? 'all');
        if (!in_array($module, array_merge(['all'], AuditService::VALID_MODULES), true)) {
            $module = 'all';
        }

        $source = (string)($src['source'] ?? 'all');
        if (!in_array($source, self::ALLOWED_SOURCES, true)) {
            $source = 'all';
        }

        return [
            'range'       => $range,
            'action'      => $action,
            'module'      => $module,
            'source'      => $source,
            'show_undone' => ($src['show_undone'] ?? '') === '1',
        ];
    }

    /**
     * Audit ids that can be undone now: newest non-undone row of each
     * (module, entity) within the undo window, for supported modules.
     *
     * @return array<int,true>
     */
    private function undoableIds(int $userId): array
    {
        $recent = $this->audit->listByUser($userId, null, null, self::UNDO_DAYS, false);

        $seen = [];
        $ids  = [];
        foreach ($recent as $row) { // newest first
            $entityId = (int)($row['entity_id'] ?? 0);
            if ($entityId <= 0) {
                continue;
            }
            $key = $row['module'] . ':' . $entityId;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            if (in_array($row['module'], self::UNDO_MODULES, true)) {
                $ids[(int)$row['id']] = true;
            }
        }
        return $ids;
    }

    // ----------------------------------------------------------
    // Row presentation
    // ----------------------------------------------------------

    private function presentRow(array $row, bool $canUndo): array
    {
        $action = (string)$row['action'];
        $module = (string)$row['module'];
        $before = $this->decode($row['data_before'] ?? null);
        $after  = $this->decode($row['data_after']  ?? null);
        $data   = $action === AuditService::ACTION_DELETE ? $before : $after;

        $value = $this->valueOf($data);
        $label = (string)($row['entity_label'] ?? '');
        // Labels carry " — <amount> <cur>"; the amount has its own column.
        if ($value !== '' && ($pos = mb_strrpos($label, ' — ')) !== false) {
            $label = mb_substr($label, 0, $pos);
        }

        $item = $label;
        if ($action === AuditService::ACTION_UPDATE) {
            $changed = $this->changedFieldLabels($before, $after);
            if ($changed) {
                $item .= ($item !== '' ? ' · ' : '') . __t('hist.changed', ['fields' => implode(', ', $changed)]);
            }
        } elseif ($module === 'expense' && !empty($data['category'])) {
            $item .= ' · ' . $this->categoryLabel((string)$data['category']);
        }

        $what    = __t('hist.what.' . $action . '.' . $module);
        $undone  = !empty($row['undone_at']);

        return [
            'id'         => (int)$row['id'],
            'when'       => $this->whenLabel((string)$row['created_at']),
            'when_full'  => date_fmt((string)$row['created_at'], true),
            'origin'     => ($row['source'] ?? '') === AuditService::SOURCE_CONSULTANT ? __t('origin.orto') : __t('origin.manual'),
            'what'       => $what,
            'item'       => $item,
            'value'      => $value,
            'undone'     => $undone,
            'undone_txt' => $undone ? __t('hist.undone_on', ['date' => date('d/m', strtotime((string)$row['undone_at']))]) : '',
            'can_undo'   => $canUndo && !$undone,
            'confirm'    => __t('hist.undo_confirm', ['what' => mb_strtolower($what), 'name' => $label !== '' ? $label : '—']),
            'diff'       => $this->buildDiff($action, $before, $after),
        ];
    }

    /** "Hoje, 09:14" / "Ontem, 18:20" / "22/10, 19:02" / "22/10/2025, 19:02". */
    private function whenLabel(string $datetime): string
    {
        $ts = strtotime($datetime);
        if (!$ts) {
            return $datetime;
        }
        $time = date('H:i', $ts);
        $day  = date('Y-m-d', $ts);
        if ($day === date('Y-m-d')) {
            return __t('hist.today_at', ['time' => $time]);
        }
        if ($day === date('Y-m-d', strtotime('-1 day'))) {
            return __t('hist.yesterday_at', ['time' => $time]);
        }
        $date = date('Y', $ts) === date('Y') ? date('d/m', $ts) : date('d/m/Y', $ts);
        return $date . ', ' . $time;
    }

    /** Amount of the entity in its own currency, when it has one. */
    private function valueOf(array $data): string
    {
        foreach (['amount', 'value', 'balance'] as $field) {
            if (isset($data[$field]) && is_numeric($data[$field]) && !empty($data['currency'])) {
                return money((float)$data[$field], (string)$data['currency']);
            }
        }
        if (isset($data['amount_btc']) && is_numeric($data['amount_btc'])) {
            $qty = rtrim(rtrim(number_format((float)$data['amount_btc'], 8, ',', '.'), '0'), ',');
            return $qty . ' ' . ($data['crypto_symbol'] ?? 'BTC');
        }
        return '';
    }

    /** @return string[] */
    private function changedFieldLabels(array $before, array $after): array
    {
        $labels = [];
        foreach ($this->changedFields($before, $after) as $field) {
            $labels[] = mb_strtolower($this->fieldLabel($field));
        }
        return array_values(array_unique($labels));
    }

    /** @return string[] */
    private function changedFields(array $before, array $after): array
    {
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
        sort($keys);
        $out = [];
        foreach ($keys as $field) {
            if (in_array($field, self::HIDDEN_FIELDS, true)) {
                continue;
            }
            if (!$this->scalarsEqual($before[$field] ?? null, $after[$field] ?? null)) {
                $out[] = $field;
            }
        }
        return $out;
    }

    /**
     * Rows for the expandable diff:
     * - create → (field, after)
     * - update → (field, before, after) for changed fields only
     * - delete → (field, before)
     *
     * @return array{cols:int, rows:array<int,array<string,string>>}
     */
    private function buildDiff(string $action, array $before, array $after): array
    {
        if ($action === AuditService::ACTION_UPDATE) {
            $rows = [];
            foreach ($this->changedFields($before, $after) as $field) {
                $rows[] = [
                    'label'  => $this->fieldLabel($field),
                    'before' => $this->formatValue($field, $before[$field] ?? null),
                    'after'  => $this->formatValue($field, $after[$field] ?? null),
                ];
            }
            return ['cols' => 3, 'rows' => $rows];
        }

        $snapshot = $action === AuditService::ACTION_CREATE ? $after : $before;
        $rows = [];
        foreach ($snapshot as $field => $value) {
            if (in_array($field, self::HIDDEN_FIELDS, true)) {
                continue;
            }
            $rows[] = [
                'label' => $this->fieldLabel((string)$field),
                'value' => $this->formatValue((string)$field, $value),
            ];
        }
        return ['cols' => 2, 'rows' => $rows];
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
        $key   = 'audit.field.' . $field;
        $label = __t($key);
        return $label === $key ? $field : $label;
    }

    private function categoryLabel(string $category): string
    {
        $key   = 'expense.cat.' . $category;
        $label = __t($key);
        return $label === $key ? $category : $label;
    }

    private function formatValue(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_array($value)) {
            return (string)json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (str_ends_with($field, '_at')) {
            $ts = strtotime((string)$value);
            return $ts ? date('d/m/Y H:i', $ts) : (string)$value;
        }
        if (str_ends_with($field, '_date')) {
            $ts = strtotime((string)$value);
            return $ts ? date('d/m/Y', $ts) : (string)$value;
        }

        if (in_array($field, ['amount', 'value', 'balance', 'original_balance'], true)) {
            return num_fmt((float)$value);
        }
        if (in_array($field, ['amount_btc', 'purchase_price_usd', 'qty'], true)) {
            $formatted = number_format((float)$value, 8, ',', '.');
            return rtrim(rtrim($formatted, '0'), ',');
        }

        if ($field === 'category') {
            return $this->categoryLabel((string)$value);
        }

        if (in_array($field, ['active', 'from_balance', 'yield_enabled'], true)) {
            $isTrue = ($value === true || $value === 1 || $value === '1' || $value === 'true');
            return $isTrue ? __t('audit.yes') : __t('audit.no');
        }

        return (string)$value;
    }
}
