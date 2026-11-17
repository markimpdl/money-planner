<?php
// =============================================================
// OrtoFin — StatementController (Extrato)
// =============================================================

require_once ROOT_PATH . '/services/StatementService.php';
require_once ROOT_PATH . '/services/CsvExport.php';

class StatementController
{
    private StatementService $service;

    public function __construct()
    {
        $this->service = new StatementService();
    }

    public function index(): void
    {
        $userId = auth_id();
        $now    = new DateTime();

        $year  = (int)($_GET['year']  ?? $now->format('Y'));
        $month = (int)($_GET['month'] ?? $now->format('n'));
        if ($month < 1 || $month > 12) {
            $month = (int)$now->format('n');
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int)$now->format('Y');
        }

        // PDF/impressão e CSV são Premium: ?print=1 e ?format=csv só para quem pode.
        $canPdf    = can_use('statement_pdf');
        $printMode = ($_GET['print'] ?? '') === '1';
        $csvMode   = ($_GET['format'] ?? '') === 'csv';
        if (($printMode || $csvMode) && !$canPdf) {
            flash('warning', __t('feature.upgrade_required'));
            redirect('/plans');
        }

        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';
        $statement       = $this->service->getStatement($userId, $year, $month, $displayCurrency);
        if ($csvMode) {
            self::sendCsv($statement, $year, $month);
        }

        $ref       = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $prev      = (clone $ref)->modify('-1 month');
        $next      = (clone $ref)->modify('+1 month');
        $openingOn = (clone $ref)->modify('-1 day')->format('Y-m-d');
        $isCurrent = $ref->format('Y-m') === $now->format('Y-m');

        $prevUrl  = APP_URL . '/statement?' . http_build_query(['year' => (int)$prev->format('Y'), 'month' => (int)$prev->format('n')]);
        $nextUrl  = $isCurrent ? null : APP_URL . '/statement?' . http_build_query(['year' => (int)$next->format('Y'), 'month' => (int)$next->format('n')]);
        $printUrl = APP_URL . '/statement?' . http_build_query(['year' => $year, 'month' => $month, 'print' => 1]);
        $csvUrl   = APP_URL . '/statement?' . http_build_query(['year' => $year, 'month' => $month, 'format' => 'csv']);
        $selfPath = '/statement?' . http_build_query(['year' => $year, 'month' => $month]);

        $currentYear = (int)$now->format('Y');
        $years       = range($currentYear + 1, min($currentYear - 3, $year));
        $currencies  = ['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'];

        $activePage = 'statement';
        $pageTitle  = __t('statement.title');
        $pageCss    = ['statement'];
        require ROOT_PATH . '/views/statement/index.php';
    }

    /** Linhas do extrato em CSV (moeda de exibição + valor original). */
    public static function sendCsv(array $statement, int $year, int $month, string $suffix = '', bool $withOpening = true): never
    {
        $cur  = $statement['display_currency'];
        $rows = $withOpening
            ? [[sprintf('%04d-%02d-01', $year, $month), __t('stm.opening'), '', '', '', '', '', $statement['opening_balance']]]
            : [];
        foreach ($statement['movements'] as $m) {
            $signed = $m['direction'] === 'in' ? (float)$m['amount_display'] : -(float)$m['amount_display'];
            $rows[] = [
                $m['date'],
                $m['description'],
                $m['type'] === 'income' ? __t('csv.type.income') : __t('csv.type.expense'),
                $m['category'] ? __t('expense.cat.' . $m['category']) : '',
                (string)($m['person'] ?? ''),
                $m['currency'] . ' ' . number_format((float)$m['amount_orig'], 2, '.', ''),
                $signed,
                (float)$m['running_balance_display'],
            ];
        }
        CsvExport::send(
            sprintf('ortofin-extrato-%04d-%02d%s.csv', $year, $month, $suffix),
            [__t('lbl.date'), __t('lbl.description'), __t('lbl.type'), __t('csv.category'), __t('csv.person'),
             __t('csv.original'), __t('csv.amount', ['cur' => $cur]), __t('csv.balance', ['cur' => $cur])],
            $rows
        );
    }
}
