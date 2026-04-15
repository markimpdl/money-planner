<?php
// =============================================================
// Money Planner v2 — DashboardController
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/models/User.php';

class DashboardController
{
    private ProjectionService $projService;
    private Budget            $budgetModel;

    public function __construct()
    {
        $this->projService = new ProjectionService();
        $this->budgetModel = new Budget();
    }

    public function index(): void
    {
        $userId = auth_id();
        $rate   = $this->projService->getRate();

        // Totais do mês atual (receitas, despesas reais, saldo)
        $month = $this->projService->currentMonthTotals($userId);

        // Componentes do patrimônio total
        $reservesAed = $this->projService->reservesAed($userId);
        $btcAed      = $this->projService->btcAed($userId);
        $btcUsd      = $this->projService->btcUsd($userId);
        $btcQty      = $this->projService->totalBtcQty($userId);
        $assetsAed   = $this->projService->assetsAed($userId);

        // Patrimônio consolidado: reservas + BTC + ativos patrimoniais
        $patrimonio = round($reservesAed + $btcAed + $assetsAed, 2);

        // Budget vs Real do mês atual (para o painel de orçamentos)
        $budgets          = $this->budgetModel->allByUser($userId);
        $actualByCategory = $this->projService->currentMonthExpenseByCategory($userId);
        $categories       = Expense::categories();

        $budgetSummary = [];
        foreach ($budgets as $b) {
            $budgetAed = $this->projService->toAed((float)$b['amount'], $b['currency']);
            $actualAed = $actualByCategory[$b['category']] ?? 0.0;
            $pct       = $budgetAed > 0 ? min(100, (int)round(($actualAed / $budgetAed) * 100)) : 0;

            $budgetSummary[] = [
                'category'   => $b['category'],
                'amount'     => $b['amount'],
                'currency'   => $b['currency'],
                'budget_aed' => round($budgetAed, 2),
                'actual_aed' => round($actualAed, 2),
                'pct'        => $pct,
            ];
        }

        // Display currency (session-based, default AED; values stay stored in AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        if ($displayCurrency !== 'AED') {
            $exchSvc = new ExchangeRateService();
            $cvt = fn(float $v): float => round($exchSvc->fromAed($v, $displayCurrency, $rate), 2);
            $month['income']  = $cvt($month['income']);
            $month['expense'] = $cvt($month['expense']);
            $month['saldo']   = $cvt($month['saldo']);
            $reservesAed      = $cvt($reservesAed);
            $btcAed           = $cvt($btcAed);
            $assetsAed        = $cvt($assetsAed);
            $patrimonio       = $cvt($patrimonio);
            foreach ($budgetSummary as &$bs) {
                $bs['actual_aed'] = $cvt($bs['actual_aed']);
                $bs['budget_aed'] = $cvt($bs['budget_aed']);
            }
            unset($bs);
        }

        // Onboarding tour — show automatically on first dashboard visit
        // Wrapped in try/catch: if migration 007 was not yet applied,
        // the column may not exist — fail gracefully instead of crashing.
        try {
            $showOnboarding = (new User())->isOnboardingPending($userId);
        } catch (Throwable $e) {
            $showOnboarding = false;
        }

        $activePage = 'dashboard';
        $pageTitle  = __t('dashboard.title');
        require ROOT_PATH . '/views/dashboard/index.php';
    }
}
