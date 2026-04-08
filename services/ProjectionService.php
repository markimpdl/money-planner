<?php
// =============================================================
// Money Planner v2 — ProjectionService
// Etapa 6: rótulos de mês i18n, lógica completa de consolidação
//
// Regras de projeção:
//  - entry_type = 'unique'    → entra apenas no mês do start_date
//  - entry_type = 'recurring' → entra em todo mês entre start_date e end_date (inclusive)
//  - Tudo convertido para AED via cotação mais recente
//
// Patrimônio total = saldo acumulado + reservas + BTC + ativos
// =============================================================

require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/BtcHolding.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';

class ProjectionService
{
    private Income              $incomeModel;
    private Expense             $expenseModel;
    private Reserve             $reserveModel;
    private BtcHolding          $btcModel;
    private Asset               $assetModel;
    private ExchangeRateService $rateService;
    private array               $rate;

    public function __construct()
    {
        $this->incomeModel  = new Income();
        $this->expenseModel = new Expense();
        $this->reserveModel = new Reserve();
        $this->btcModel     = new BtcHolding();
        $this->assetModel   = new Asset();
        $this->rateService  = new ExchangeRateService();
        $this->rate         = $this->rateService->getOrFetch() ?: [];
    }

    // ----------------------------------------------------------------
    // Acesso à cotação
    // ----------------------------------------------------------------

    public function getRate(): array
    {
        return $this->rate;
    }

    // ----------------------------------------------------------------
    // Totais do mês atual (Dashboard)
    // ----------------------------------------------------------------

    public function currentMonthTotals(int $userId): array
    {
        $now        = new DateTime();
        $monthStart = $now->format('Y-m-01');
        $monthEnd   = $now->format('Y-m-t');

        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        $totalIncome  = 0.0;
        $totalExpense = 0.0;

        foreach ($incomes as $inc) {
            if ($this->appliesInMonth($inc, $monthStart, $monthEnd)) {
                $totalIncome += $this->rateService->toAed(
                    (float)$inc['amount'], $inc['currency'], $this->rate
                );
            }
        }

        foreach ($expenses as $exp) {
            if ($this->appliesInMonth($exp, $monthStart, $monthEnd)) {
                $totalExpense += $this->rateService->toAed(
                    (float)$exp['amount'], $exp['currency'], $this->rate
                );
            }
        }

        return [
            'income'  => round($totalIncome, 2),
            'expense' => round($totalExpense, 2),
            'saldo'   => round($totalIncome - $totalExpense, 2),
        ];
    }

    // ----------------------------------------------------------------
    // Componentes do patrimônio atual
    // ----------------------------------------------------------------

    /** Soma dos saldos de reservas ativas, em AED. */
    public function reservesAed(int $userId): float
    {
        $total = 0.0;
        foreach ($this->reserveModel->active($userId) as $r) {
            $total += $this->rateService->toAed((float)$r['balance'], $r['currency'], $this->rate);
        }
        return round($total, 2);
    }

    /** Total BTC em AED (cotação atual). */
    public function btcAed(int $userId): float
    {
        $qty = $this->btcModel->totalBtc($userId);
        return round($qty * (float)($this->rate['btc_to_aed'] ?? 0), 2);
    }

    /** Total BTC em USD (cotação atual). */
    public function btcUsd(int $userId): float
    {
        $qty = $this->btcModel->totalBtc($userId);
        return round($qty * (float)($this->rate['btc_to_usd'] ?? 0), 2);
    }

    /** Quantidade total de BTC cadastrada. */
    public function totalBtcQty(int $userId): float
    {
        return $this->btcModel->totalBtc($userId);
    }

    /** Soma dos ativos patrimoniais ativos, em AED. */
    public function assetsAed(int $userId): float
    {
        $total = 0.0;
        foreach ($this->assetModel->active($userId) as $a) {
            $total += $this->rateService->toAed((float)$a['value'], $a['currency'], $this->rate);
        }
        return round($total, 2);
    }

    // ----------------------------------------------------------------
    // Geração de projeções mensais
    // ----------------------------------------------------------------

    /**
     * Gera array com uma linha por mês projetado.
     *
     * Cada linha contém:
     *   month       : 'YYYY-MM'
     *   label       : 'Jan/2025'   (traduzido via __t)
     *   income      : receitas do mês em AED
     *   expense     : despesas do mês em AED
     *   saldo       : receitas - despesas
     *   accumulated : saldo cumulativo desde o primeiro mês
     *   reserves    : reservas ativas em AED (fixo, saldo atual)
     *   btc         : BTC em AED (fixo, cotação atual)
     *   assets      : ativos patrimoniais em AED (fixo, valor atual)
     *   total       : accumulated + reserves + btc + assets
     */
    public function generate(int $userId, int $months): array
    {
        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        $reservesAed = $this->reservesAed($userId);
        $btcAed      = $this->btcAed($userId);
        $assetsAed   = $this->assetsAed($userId);

        $projection  = [];
        $accumulated = 0.0;
        $date        = new DateTime('first day of this month');

        for ($i = 0; $i < $months; $i++) {
            $monthStart = $date->format('Y-m-01');
            $monthEnd   = $date->format('Y-m-t');

            $monthIncome  = 0.0;
            $monthExpense = 0.0;

            foreach ($incomes as $inc) {
                if ($this->appliesInMonth($inc, $monthStart, $monthEnd)) {
                    $monthIncome += $this->rateService->toAed(
                        (float)$inc['amount'], $inc['currency'], $this->rate
                    );
                }
            }

            foreach ($expenses as $exp) {
                if ($this->appliesInMonth($exp, $monthStart, $monthEnd)) {
                    $monthExpense += $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    );
                }
            }

            $saldo        = $monthIncome - $monthExpense;
            $accumulated += $saldo;

            $projection[] = [
                'month'       => $date->format('Y-m'),
                'label'       => $this->monthLabel($date),
                'income'      => round($monthIncome, 2),
                'expense'     => round($monthExpense, 2),
                'saldo'       => round($saldo, 2),
                'accumulated' => round($accumulated, 2),
                'reserves'    => round($reservesAed, 2),
                'btc'         => round($btcAed, 2),
                'assets'      => round($assetsAed, 2),
                'total'       => round($accumulated + $reservesAed + $btcAed + $assetsAed, 2),
            ];

            $date->modify('+1 month');
        }

        return $projection;
    }

    // ----------------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------------

    /**
     * Rótulo do mês traduzido: 'Jan/2025', 'Feb/2025', etc.
     */
    private function monthLabel(DateTime $date): string
    {
        return __t('month.short.' . $date->format('n')) . '/' . $date->format('Y');
    }

    /**
     * Verifica se um lançamento (receita ou despesa) incide no intervalo
     * [monthStart, monthEnd] conforme seu tipo de entrada.
     *
     * - unique    : incide apenas se start_date cair dentro do mês
     * - recurring : incide em todo mês que sobreponha [start_date, end_date]
     */
    private function appliesInMonth(array $entry, string $monthStart, string $monthEnd): bool
    {
        $startDate = $entry['start_date'];
        $endDate   = $entry['end_date'] ?: null;

        if ($entry['entry_type'] === 'unique') {
            return $startDate >= $monthStart && $startDate <= $monthEnd;
        }

        // recurring: mês se sobrepõe ao intervalo do lançamento
        return $startDate <= $monthEnd
            && ($endDate === null || $endDate >= $monthStart);
    }
}
