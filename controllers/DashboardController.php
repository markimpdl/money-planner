<?php
// =============================================================
// Money Planner v2 — DashboardController
// Etapa 6: pageTitle via __t(), todos os componentes do patrimônio
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';

class DashboardController
{
    private ProjectionService $projService;

    public function __construct()
    {
        $this->projService = new ProjectionService();
    }

    public function index(): void
    {
        $userId = auth_id();
        $rate   = $this->projService->getRate();

        // Totais do mês atual (receitas, despesas, saldo)
        $month = $this->projService->currentMonthTotals($userId);

        // Componentes do patrimônio total
        $reservesAed = $this->projService->reservesAed($userId);
        $btcAed      = $this->projService->btcAed($userId);
        $btcUsd      = $this->projService->btcUsd($userId);
        $btcQty      = $this->projService->totalBtcQty($userId);
        $assetsAed   = $this->projService->assetsAed($userId);

        // Patrimônio consolidado: reservas + BTC + ativos patrimoniais
        $patrimonio  = round($reservesAed + $btcAed + $assetsAed, 2);

        $activePage = 'dashboard';
        $pageTitle  = __t('dashboard.title');
        require ROOT_PATH . '/views/dashboard/index.php';
    }
}
