<?php
// =============================================================
// Money Planner v2 — StatementController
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

        // Period from query string — default to current month
        $year  = (int)($_GET['year']  ?? $now->format('Y'));
        $month = (int)($_GET['month'] ?? $now->format('n'));

        // Sanitize
        if ($month < 1 || $month > 12) {
            $month = (int)$now->format('n');
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int)$now->format('Y');
        }

        // Display currency (session-based, default AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        // Fetch statement data
        $statement = $this->service->getStatement($userId, $year, $month, $displayCurrency);

        $activePage = 'statement';
        $pageTitle  = __t('statement.title');
        require ROOT_PATH . '/views/statement/index.php';
    }
}
