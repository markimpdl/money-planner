<?php
// =============================================================
// Money Planner v2 — ProjectionController
// Etapa 6: pageTitle via __t(), todos os componentes do patrimônio
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/models/Reserve.php';

class ProjectionController
{
    private ProjectionService $projService;

    public function __construct()
    {
        $this->projService = new ProjectionService();
    }

    public function index(int $months = 12): void
    {
        if (!in_array($months, [12, 24, 36], true)) {
            $months = 12;
        }

        $userId     = auth_id();
        $rate       = $this->projService->getRate();
        $projection = $this->projService->generate($userId, $months);

        // Totais acumulados para os cards de resumo
        $totalIncome  = round(array_sum(array_column($projection, 'income')), 2);
        $totalExpense = round(array_sum(array_column($projection, 'expense')), 2);
        $totalSaldo   = round(array_sum(array_column($projection, 'saldo')), 2);

        $lastRow         = end($projection);
        $patrimonioFinal = $lastRow ? $lastRow['total'] : 0.0;

        // Display currency (session-based, default AED; values stay stored in AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        if ($displayCurrency !== 'AED') {
            $exchSvc = new ExchangeRateService();
            $cvt = fn(float $v): float => round($exchSvc->fromAed($v, $displayCurrency, $rate), 2);
            foreach ($projection as &$row) {
                $row['income']      = $cvt($row['income']);
                $row['expense']     = $cvt($row['expense']);
                $row['saldo']       = $cvt($row['saldo']);
                $row['accumulated'] = $cvt($row['accumulated']);
                $row['reserves']    = $cvt($row['reserves']);
                $row['btc']         = $cvt($row['btc']);
                $row['assets']      = $cvt($row['assets']);
                $row['total']       = $cvt($row['total']);
            }
            unset($row);
            // Recalculate totals and summary after conversion
            $totalIncome     = round(array_sum(array_column($projection, 'income')), 2);
            $totalExpense    = round(array_sum(array_column($projection, 'expense')), 2);
            $totalSaldo      = round(array_sum(array_column($projection, 'saldo')), 2);
            $lastRow         = end($projection);
            $patrimonioFinal = $lastRow ? $lastRow['total'] : 0.0;
        }

        // Dados serializados para Chart.js
        $chartLabels      = json_encode(array_column($projection, 'label'));
        $chartIncomes     = json_encode(array_column($projection, 'income'));
        $chartExpenses    = json_encode(array_column($projection, 'expense'));
        $chartAccumulated = json_encode(array_column($projection, 'accumulated'));
        $chartTotal       = json_encode(array_column($projection, 'total'));

        // Check whether any active reserve has yield enabled (for disclaimer)
        $reserveModel    = new Reserve();
        $activeReserves  = $reserveModel->active($userId);
        $hasYieldReserves = !empty(array_filter($activeReserves, fn($r) => !empty($r['yield_enabled'])));

        $activePage = 'projections';
        $pageTitle  = __t('projection.title');
        require ROOT_PATH . '/views/projections/index.php';
    }
}
