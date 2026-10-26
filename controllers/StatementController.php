<?php
// =============================================================
// OrtoFin — StatementController (Extrato)
// =============================================================

require_once ROOT_PATH . '/services/StatementService.php';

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

        // PDF/impressão é Premium: a rota ?print=1 só abre a impressão para quem pode.
        $canPdf    = can_use('statement_pdf');
        $printMode = ($_GET['print'] ?? '') === '1';
        if ($printMode && !$canPdf) {
            flash('warning', __t('feature.upgrade_required'));
            redirect('/plans.php');
        }

        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';
        $statement       = $this->service->getStatement($userId, $year, $month, $displayCurrency);

        $ref       = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $prev      = (clone $ref)->modify('-1 month');
        $next      = (clone $ref)->modify('+1 month');
        $openingOn = (clone $ref)->modify('-1 day')->format('Y-m-d');
        $isCurrent = $ref->format('Y-m') === $now->format('Y-m');

        $prevUrl  = APP_URL . '/statement.php?' . http_build_query(['year' => (int)$prev->format('Y'), 'month' => (int)$prev->format('n')]);
        $nextUrl  = $isCurrent ? null : APP_URL . '/statement.php?' . http_build_query(['year' => (int)$next->format('Y'), 'month' => (int)$next->format('n')]);
        $printUrl = APP_URL . '/statement.php?' . http_build_query(['year' => $year, 'month' => $month, 'print' => 1]);
        $selfPath = '/statement.php?' . http_build_query(['year' => $year, 'month' => $month]);

        $currentYear = (int)$now->format('Y');
        $years       = range($currentYear + 1, min($currentYear - 3, $year));
        $currencies  = ['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'];

        $activePage = 'statement';
        $pageTitle  = __t('statement.title');
        $pageCss    = ['statement'];
        require ROOT_PATH . '/views/statement/index.php';
    }
}
