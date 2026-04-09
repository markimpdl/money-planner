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

        // Moeda de exibição escolhida pelo usuário (padrão AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        // Totais do mês atual (receitas, despesas, saldo) — valores em AED
        $month = $this->projService->currentMonthTotals($userId);

        // Componentes do patrimônio total — valores em AED
        $reservesAed = $this->projService->reservesAed($userId);
        $btcAed      = $this->projService->btcAed($userId);
        $btcUsd      = $this->projService->btcUsd($userId);
        $btcQty      = $this->projService->totalBtcQty($userId);
        $assetsAed   = $this->projService->assetsAed($userId);

        // Patrimônio consolidado: reservas + BTC + ativos patrimoniais
        $patrimonio  = round($reservesAed + $btcAed + $assetsAed, 2);

        // Conversão para moeda de exibição (apenas para view; dados originais intactos)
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
        }

        $activePage = 'dashboard';
        $pageTitle  = __t('dashboard.title');
        require ROOT_PATH . '/views/dashboard/index.php';
    }
}
