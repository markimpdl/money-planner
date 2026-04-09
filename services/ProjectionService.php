<?php
// =============================================================
// Money Planner v2 — ProjectionService
//
// Regras de projeção:
//  - entry_type = 'unique'
//      → incide apenas no mês do start_date (1×)
//
//  - entry_type = 'recurring', unit = 'month'
//      → incide 1× a cada N meses contados a partir de start_date
//      → interval=1 preserva o comportamento original (todo mês)
//      → interval=2 entra em jan, mar, mai... se start_date for em jan
//
//  - entry_type = 'recurring', unit = 'week'
//      → conta quantas ocorrências semanais caem dentro do mês
//      → pode ser 0, 1, 2, 3, 4 ou 5 por mês
//      → o valor é multiplicado pelo número de ocorrências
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
            $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd);
            if ($occ > 0) {
                $totalIncome += $occ * $this->rateService->toAed(
                    (float)$inc['amount'], $inc['currency'], $this->rate
                );
            }
        }

        foreach ($expenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
            if ($occ > 0) {
                $totalExpense += $occ * $this->rateService->toAed(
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
                $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd);
                if ($occ > 0) {
                    $monthIncome += $occ * $this->rateService->toAed(
                        (float)$inc['amount'], $inc['currency'], $this->rate
                    );
                }
            }

            foreach ($expenses as $exp) {
                $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
                if ($occ > 0) {
                    $monthExpense += $occ * $this->rateService->toAed(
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
     * Retorna quantas vezes um lançamento incide no mês [monthStart, monthEnd].
     *
     * - unique               → 0 ou 1 (start_date dentro do mês)
     * - recurring / month    → 0 ou 1 (apenas nos meses alinhados ao intervalo)
     * - recurring / week     → 0–5 (conta ocorrências semanais reais no mês)
     *
     * Retrocompatível: registros antigos com interval=1, unit='month'
     * se comportam exatamente como antes.
     */
    private function occurrencesInMonth(array $entry, string $monthStart, string $monthEnd): int
    {
        $startDate = $entry['start_date'];
        $endDate   = $entry['end_date'] ?: null;

        // ── Unique ──────────────────────────────────────────────────
        if ($entry['entry_type'] === 'unique') {
            return ($startDate >= $monthStart && $startDate <= $monthEnd) ? 1 : 0;
        }

        // ── Recurring ───────────────────────────────────────────────
        // Bounds: entrada ainda não começou ou já terminou
        if ($startDate > $monthEnd) {
            return 0;
        }
        if ($endDate !== null && $endDate < $monthStart) {
            return 0;
        }

        $interval = max(1, (int)($entry['recurrence_interval'] ?? 1));
        $unit     = $entry['recurrence_unit'] ?? 'month';

        // ── Mensal (interval de meses) ───────────────────────────────
        if ($unit === 'month') {
            $startDT  = new DateTime($startDate);
            $monthDT  = new DateTime($monthStart);
            $diffMonths = ((int)$monthDT->format('Y') - (int)$startDT->format('Y')) * 12
                        + ((int)$monthDT->format('n')  - (int)$startDT->format('n'));

            // Mês anterior ao início, ou não alinhado ao intervalo
            if ($diffMonths < 0 || $diffMonths % $interval !== 0) {
                return 0;
            }
            return 1;
        }

        // ── Semanal (interval de semanas) ────────────────────────────
        // Conta quantas ocorrências semanais caem dentro do mês
        $current      = new DateTime($startDate);
        $monthStartDT = new DateTime($monthStart);
        $monthEndDT   = new DateTime($monthEnd);
        $endDT        = $endDate ? new DateTime($endDate) : null;

        // Avança até a primeira ocorrência >= monthStart
        while ($current < $monthStartDT) {
            $current->modify("+{$interval} weeks");
        }

        $count = 0;
        while ($current <= $monthEndDT) {
            if ($endDT === null || $current <= $endDT) {
                $count++;
            }
            $current->modify("+{$interval} weeks");
        }

        return $count;
    }
}
