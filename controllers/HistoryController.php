<?php
// =============================================================
// OrtoFin — HistoryController (Histórico mês a mês)
// Do primeiro lançamento até hoje. Todos os planos.
// As alterações da conta (auditoria) ficam no AuditController.
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';

class HistoryController
{
    public function index(): void
    {
        $service = new ProjectionService();
        $rate    = $service->getRate();
        $all     = $service->history(auth_id());

        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';
        if ($displayCurrency !== 'AED') {
            $exchSvc = new ExchangeRateService();
            foreach ($all as &$row) {
                foreach (['income', 'expense', 'saldo', 'accumulated'] as $k) {
                    $row[$k] = round($exchSvc->fromAed($row[$k], $displayCurrency, $rate), 2);
                }
            }
            unset($row);
        }

        $years = array_values(array_unique(array_map(fn(array $r): int => (int)substr($r['month'], 0, 4), $all)));
        rsort($years);
        $year = (int)($_GET['year'] ?? 0);
        if (!in_array($year, $years, true)) {
            $year = null;
        }

        // No recorte por ano, o acumulado segue desde o primeiro lançamento:
        // o que veio antes vira o saldo anterior.
        $months         = [];
        $openingBalance = null;
        foreach ($all as $row) {
            $rowYear = (int)substr($row['month'], 0, 4);
            if ($year === null || $rowYear === $year) {
                $months[] = $row;
            } elseif ($rowYear < $year) {
                $openingBalance = $row['accumulated'];
            }
        }

        $totalIncome      = round(array_sum(array_column($months, 'income')), 2);
        $totalExpense     = round(array_sum(array_column($months, 'expense')), 2);
        $totalSaldo       = round(array_sum(array_column($months, 'saldo')), 2);
        $finalAccumulated = $months ? $months[array_key_last($months)]['accumulated'] : 0.0;
        $firstLabel       = $months ? $months[0]['label'] : '';
        $currentMonth     = date('Y-m');
        $tableRows        = array_reverse($months);

        $activePage = 'history';
        $pageTitle  = __t('mhist.title');
        $pageCss    = ['premium'];
        require ROOT_PATH . '/views/history/index.php';
    }
}
