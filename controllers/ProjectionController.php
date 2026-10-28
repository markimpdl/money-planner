<?php
// =============================================================
// OrtoFin — ProjectionController
// Premium (advanced_projections): 12/24/36 meses + gráfico.
// Sem o recurso: prévia de 3 meses com dados reais + convite.
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/StatementService.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/Plan.php';

class ProjectionController
{
    private const PREVIEW_MONTHS = 3;

    private ProjectionService $projService;

    public function __construct()
    {
        $this->projService = new ProjectionService();
    }

    public function index(int $months = 12): void
    {
        $isPremium = can_use('advanced_projections');

        if (!$isPremium) {
            $months = self::PREVIEW_MONTHS;
        } elseif (!in_array($months, [12, 24, 36], true)) {
            $months = 12;
        }

        $userId = auth_id();
        $rate   = $this->projService->getRate();

        // Saldo anterior: tudo que já aconteceu antes do mês corrente (AED).
        // Mesma regra do extrato; vira a primeira linha da tabela e o ponto
        // de partida do saldo acumulado.
        $openingBalance = (new StatementService())
            ->openingBalanceAed($userId, (int)date('Y'), (int)date('n'));

        $projection = $this->projService->generate($userId, $months, $openingBalance);

        // Display currency (session-based, default AED; values stay stored in AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        if ($displayCurrency !== 'AED') {
            $exchSvc = new ExchangeRateService();
            $cvt = fn(float $v): float => round($exchSvc->fromAed($v, $displayCurrency, $rate), 2);
            foreach ($projection as &$row) {
                foreach (['income', 'expense', 'saldo', 'accumulated', 'reserves', 'btc', 'assets', 'total'] as $k) {
                    $row[$k] = $cvt($row[$k]);
                }
            }
            unset($row);
            $openingBalance = $cvt($openingBalance);
        }

        $totalIncome      = round(array_sum(array_column($projection, 'income')), 2);
        $totalExpense     = round(array_sum(array_column($projection, 'expense')), 2);
        $totalSaldo       = round(array_sum(array_column($projection, 'saldo')), 2);
        $lastRow          = $projection ? $projection[array_key_last($projection)] : null;
        $finalAccumulated = $lastRow ? $lastRow['accumulated'] : $openingBalance;
        $patrimonioFinal  = $lastRow ? $lastRow['total'] : 0.0;

        // Mês mais apertado: menor saldo acumulado do período
        $lowRow = null;
        foreach ($projection as $row) {
            if ($lowRow === null || $row['accumulated'] < $lowRow['accumulated']) {
                $lowRow = $row;
            }
        }

        // Componentes do patrimônio (saldos atuais, iguais em todas as linhas)
        $wReserves = $lastRow ? $lastRow['reserves'] : 0.0;
        $wBtc      = $lastRow ? $lastRow['btc']      : 0.0;
        $wAssets   = $lastRow ? $lastRow['assets']   : 0.0;

        // Dados do gráfico (só Premium)
        $chartLabels      = array_column($projection, 'label');
        $chartIncomes     = array_column($projection, 'income');
        $chartExpenses    = array_column($projection, 'expense');
        $chartAccumulated = array_column($projection, 'accumulated');
        $chartTotal       = array_column($projection, 'total');

        $hasYieldReserves = false;
        $premiumPlan      = null;
        if ($isPremium) {
            $activeReserves   = (new Reserve())->active($userId);
            $hasYieldReserves = !empty(array_filter($activeReserves, fn($r) => !empty($r['yield_enabled'])));
        } else {
            $premiumPlan = $this->premiumPlan();
        }

        $inviteTitle = __t('projection.inv_title');
        $inviteText  = __t('projection.inv_text');
        $activePage  = 'projections';
        $pageTitle   = __t('projection.page_title');
        $pageCss     = ['premium'];
        require ROOT_PATH . '/views/projections/index.php';
    }

    private function premiumPlan(): ?array
    {
        foreach ((new Plan())->active() as $plan) {
            if ((float)$plan['price'] > 0) {
                return $plan;
            }
        }
        return null;
    }
}
