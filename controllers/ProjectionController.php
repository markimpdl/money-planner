<?php
// =============================================================
// Money Planner v2 — ProjectionController
// Etapa 6: pageTitle via __t(), todos os componentes do patrimônio
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';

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

        // Dados serializados para Chart.js
        $chartLabels      = json_encode(array_column($projection, 'label'));
        $chartIncomes     = json_encode(array_column($projection, 'income'));
        $chartExpenses    = json_encode(array_column($projection, 'expense'));
        $chartAccumulated = json_encode(array_column($projection, 'accumulated'));
        $chartTotal       = json_encode(array_column($projection, 'total'));

        $activePage = 'projections';
        $pageTitle  = __t('projection.title');
        require ROOT_PATH . '/views/projections/index.php';
    }
}
