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
//
//  - entry_type = 'recurring', unit = 'week'
//      → conta quantas ocorrências semanais caem dentro do mês (0–5)
//      → o valor é multiplicado pelo número de ocorrências
//
//  - budgets (planejamento variável)
//      → entram na projeção de um mês SE não houver nenhuma despesa
//        real/recorrente já cobrindo aquela categoria naquele mês
//      → isso evita dupla contagem em qualquer cenário
//
// Patrimônio total = saldo acumulado + reservas + BTC + ativos
// =============================================================

require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/BtcHolding.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/YieldService.php';

class ProjectionService
{
    private Income              $incomeModel;
    private Expense             $expenseModel;
    private Budget              $budgetModel;
    private Reserve             $reserveModel;
    private BtcHolding          $btcModel;
    private Asset               $assetModel;
    private ExchangeRateService $rateService;
    private YieldService        $yieldService;
    private array               $rate;

    public function __construct()
    {
        $this->incomeModel  = new Income();
        $this->expenseModel = new Expense();
        $this->budgetModel  = new Budget();
        $this->reserveModel = new Reserve();
        $this->btcModel     = new BtcHolding();
        $this->assetModel   = new Asset();
        $this->rateService  = new ExchangeRateService();
        $this->yieldService = new YieldService();
        $this->rate         = $this->rateService->getOrFetch() ?: [];
    }

    // ----------------------------------------------------------------
    // Acesso à cotação e conversão
    // ----------------------------------------------------------------

    public function getRate(): array
    {
        return $this->rate;
    }

    /** Converte qualquer valor para AED usando a cotação atual. */
    public function toAed(float $amount, string $currency): float
    {
        return $this->rateService->toAed($amount, $currency, $this->rate);
    }

    // ----------------------------------------------------------------
    // Totais do mês atual (Dashboard — despesas reais, sem budget)
    // ----------------------------------------------------------------

    public function currentMonthTotals(int $userId, ?string $asOf = null): array
    {
        return $this->monthTotals($userId, (int)date('Y'), (int)date('n'), $asOf);
    }

    /**
     * Totais (income/expense/saldo) de um mês/ano arbitrário, em AED.
     * Mesma regra de ocorrência das projeções.
     */
    public function monthTotals(int $userId, int $year, int $month, ?string $asOf = null): array
    {
        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        $totalIncome  = 0.0;
        $totalExpense = 0.0;

        foreach ($incomes as $inc) {
            $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd, $asOf);
            if ($occ > 0) {
                $totalIncome += $occ * $this->rateService->toAed(
                    (float)$inc['amount'], $inc['currency'], $this->rate
                );
            }
        }

        foreach ($expenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd, $asOf);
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

    /**
     * Retorna o total de despesas reais por categoria em um mês/ano, em AED.
     * Inclui fixas, variáveis, únicas e recorrentes (mesma regra de ocorrência das projeções).
     * Sem argumentos = mês corrente. Categoria vazia/nula é agrupada como '' (uncategorized).
     *
     * Exemplo: ['food' => 412.50, 'transport' => 180.00, '' => 50.00]
     */
    public function expenseByCategoryForMonth(int $userId, ?int $year = null, ?int $month = null): array
    {
        $year  ??= (int)date('Y');
        $month ??= (int)date('n');

        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $expenses   = $this->expenseModel->forProjection($userId);
        $byCategory = [];

        foreach ($expenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
            if ($occ > 0) {
                $cat = $exp['category'] ?? '';
                $byCategory[$cat] = ($byCategory[$cat] ?? 0.0)
                    + $occ * $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    );
            }
        }

        return array_map(fn($v) => round($v, 2), $byCategory);
    }

    /**
     * Ocorrências de cada despesa num mês/ano e o valor correspondente em AED
     * (mesma regra de ocorrência das projeções). Só inclui despesas que incidem
     * no mês. Formato: [expense_id => ['occ' => int, 'aed' => float, 'row' => array]].
     */
    public function expenseOccurrencesForMonth(int $userId, int $year, int $month): array
    {
        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $out = [];
        foreach ($this->expenseModel->forProjection($userId) as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
            if ($occ > 0) {
                $out[(int)$exp['id']] = [
                    'occ' => $occ,
                    'aed' => round($occ * $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    ), 2),
                    'row' => $exp,
                ];
            }
        }
        return $out;
    }

    /**
     * Receitas reais agrupadas por pessoa em um mês/ano, em AED.
     * Mesma regra de ocorrência das projeções. Sem pessoa = chave ''.
     *
     * Exemplo: ['Marcos' => 5000.00, 'Maria' => 1200.00, '' => 200.00]
     */
    public function incomeByPersonForMonth(int $userId, ?int $year = null, ?int $month = null): array
    {
        $year  ??= (int)date('Y');
        $month ??= (int)date('n');

        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $incomes  = $this->incomeModel->forProjection($userId);
        $byPerson = [];

        foreach ($incomes as $inc) {
            $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd);
            if ($occ > 0) {
                $person = (string)($inc['person_name'] ?? '');
                $byPerson[$person] = ($byPerson[$person] ?? 0.0)
                    + $occ * $this->rateService->toAed(
                        (float)$inc['amount'], $inc['currency'], $this->rate
                    );
            }
        }

        return array_map(fn($v) => round($v, 2), $byPerson);
    }

    /**
     * Receitas e despesas do mês agrupadas pela moeda **original** do lançamento
     * (sem conversão). Útil para mostrar o breakdown por moeda nos cards do
     * dashboard, ao lado do total já convertido para a display currency.
     *
     * Retorna ['income' => ['AED' => 5000.0, 'BRL' => 1200.0], 'expense' => [...]].
     * Moedas sem lançamentos não aparecem.
     */
    public function monthTotalsByCurrency(int $userId, ?int $year = null, ?int $month = null, ?string $asOf = null): array
    {
        $year  ??= (int)date('Y');
        $month ??= (int)date('n');

        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        $incomeByCurrency  = [];
        $expenseByCurrency = [];

        foreach ($incomes as $inc) {
            $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd, $asOf);
            if ($occ > 0) {
                $cur = (string)$inc['currency'];
                $incomeByCurrency[$cur] = ($incomeByCurrency[$cur] ?? 0.0)
                    + $occ * (float)$inc['amount'];
            }
        }

        foreach ($expenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd, $asOf);
            if ($occ > 0) {
                $cur = (string)$exp['currency'];
                $expenseByCurrency[$cur] = ($expenseByCurrency[$cur] ?? 0.0)
                    + $occ * (float)$exp['amount'];
            }
        }

        return [
            'income'  => array_map(fn($v) => round($v, 2), $incomeByCurrency),
            'expense' => array_map(fn($v) => round($v, 2), $expenseByCurrency),
        ];
    }

    /**
     * Saldo acumulado (income − expense) até o fim do mês corrente, agrupado
     * pela moeda **original** do lançamento. Mesma regra de ocorrência das
     * projeções, iterando do mês mais antigo até o mês corrente.
     *
     * Retorna ['AED' => 12345.67, 'BRL' => -200.00, ...]. Moedas com saldo
     * exatamente zero permanecem na lista (a view filtra se quiser).
     */
    public function accumulatedByCurrency(int $userId, ?string $asOf = null): array
    {
        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        $earliest = null;
        foreach (array_merge($incomes, $expenses) as $entry) {
            if ($earliest === null || $entry['start_date'] < $earliest) {
                $earliest = $entry['start_date'];
            }
        }
        if ($earliest === null) {
            return [];
        }

        $totals  = [];
        $cursor  = new DateTime(substr($earliest, 0, 7) . '-01');
        $endRef  = new DateTime('first day of this month');

        // $asOf corta apenas o mês corrente: nos meses passados a data de corte
        // é posterior ao fim do mês, então occurrencesInMonth usa o mês inteiro.
        while ($cursor <= $endRef) {
            $mStart = $cursor->format('Y-m-01');
            $mEnd   = $cursor->format('Y-m-t');

            foreach ($incomes as $inc) {
                $occ = $this->occurrencesInMonth($inc, $mStart, $mEnd, $asOf);
                if ($occ > 0) {
                    $cur = (string)$inc['currency'];
                    $totals[$cur] = ($totals[$cur] ?? 0.0) + $occ * (float)$inc['amount'];
                }
            }
            foreach ($expenses as $exp) {
                $occ = $this->occurrencesInMonth($exp, $mStart, $mEnd, $asOf);
                if ($occ > 0) {
                    $cur = (string)$exp['currency'];
                    $totals[$cur] = ($totals[$cur] ?? 0.0) - $occ * (float)$exp['amount'];
                }
            }

            $cursor->modify('+1 month');
        }

        return array_map(fn($v) => round($v, 2), $totals);
    }

    /**
     * Despesas reais agrupadas por pessoa em um mês/ano, em AED.
     * Mesma regra de ocorrência das projeções. Sem pessoa = chave ''.
     */
    public function expenseByPersonForMonth(int $userId, ?int $year = null, ?int $month = null): array
    {
        $year  ??= (int)date('Y');
        $month ??= (int)date('n');

        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $expenses = $this->expenseModel->forProjection($userId);
        $byPerson = [];

        foreach ($expenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
            if ($occ > 0) {
                $person = (string)($exp['person_name'] ?? '');
                $byPerson[$person] = ($byPerson[$person] ?? 0.0)
                    + $occ * $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    );
            }
        }

        return array_map(fn($v) => round($v, 2), $byPerson);
    }

    /**
     * Despesas que incidem num mês/ano, uma linha por lançamento, com a mesma
     * regra de ocorrência dos totais. Cada linha traz os campos da despesa +
     * 'occ' (ocorrências no mês), 'amount_month' (valor original × occ),
     * 'aed' (em AED) e 'due_date' (Y-m-d da ocorrência, só para únicos e
     * recorrentes mensais; null nos semanais).
     */
    public function expenseEntriesForMonth(int $userId, int $year, int $month, ?string $asOf = null): array
    {
        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $rows = [];
        foreach ($this->expenseModel->forProjection($userId) as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd, $asOf);
            if ($occ <= 0) {
                continue;
            }
            $due = null;
            if ($exp['entry_type'] === 'unique') {
                $due = $exp['start_date'];
            } elseif (($exp['recurrence_unit'] ?? 'month') === 'month') {
                $day = min((int)date('j', strtotime($exp['start_date'])), (int)$ref->format('t'));
                $due = $ref->format('Y-m-') . sprintf('%02d', $day);
            }
            $exp['occ']          = $occ;
            $exp['amount_month'] = round($occ * (float)$exp['amount'], 2);
            $exp['aed']          = round($occ * $this->rateService->toAed((float)$exp['amount'], $exp['currency'], $this->rate), 2);
            $exp['due_date']     = $due;
            $rows[] = $exp;
        }
        return $rows;
    }

    /**
     * Quantidade de lançamentos (receitas + despesas) que incidem num mês/ano,
     * por person_id. Mesma regra de ocorrência dos totais; recorrência semanal
     * conta cada ocorrência. Sem pessoa = chave 0.
     */
    public function entryCountByPersonForMonth(int $userId, ?int $year = null, ?int $month = null): array
    {
        $year  ??= (int)date('Y');
        $month ??= (int)date('n');

        $ref        = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $monthStart = $ref->format('Y-m-01');
        $monthEnd   = $ref->format('Y-m-t');

        $counts = [];
        $rows   = array_merge($this->incomeModel->forProjection($userId), $this->expenseModel->forProjection($userId));
        foreach ($rows as $row) {
            $occ = $this->occurrencesInMonth($row, $monthStart, $monthEnd);
            if ($occ > 0) {
                $pid          = (int)($row['person_id'] ?? 0);
                $counts[$pid] = ($counts[$pid] ?? 0) + $occ;
            }
        }
        return $counts;
    }

    // ----------------------------------------------------------------
    // Componentes do patrimônio atual
    // ----------------------------------------------------------------

    /** Soma dos saldos de reservas ativas em AED, incluindo rendimento estimado quando habilitado. */
    public function reservesAed(int $userId): float
    {
        $total = 0.0;
        foreach ($this->reserveModel->active($userId) as $r) {
            $balance = (float)$r['balance'];

            // Add estimated yield for reserves with yield projection enabled
            if (!empty($r['yield_enabled'])) {
                try {
                    $pdo   = db();
                    $stmt  = $pdo->prepare(
                        'SELECT * FROM reserve_movements WHERE reserve_id = ? AND user_id = ? ORDER BY movement_date DESC'
                    );
                    $stmt->execute([$r['id'], $userId]);
                    $movements = $stmt->fetchAll();
                    $yieldData = $this->yieldService->calculate($r, $movements);
                    $balance   = $yieldData['projected_total'];
                } catch (Throwable $e) {
                    error_log('[ProjectionService] Yield calculation error for reserve ' . $r['id'] . ': ' . $e->getMessage());
                }
            }

            $total += $this->rateService->toAed($balance, $r['currency'], $this->rate);
        }
        return round($total, 2);
    }

    /**
     * Total de todos os cryptos em AED (soma BTC + ETH + USDT + ...).
     * Method name kept for backward compat with ProjectionService::generate().
     */
    public function btcAed(int $userId): float
    {
        return $this->cryptosAed($userId);
    }

    /**
     * Total de todos os cryptos em AED.
     */
    public function cryptosAed(int $userId): float
    {
        $total = 0.0;
        foreach ($this->btcModel->totalBySymbol($userId) as $symbol => $qty) {
            $priceAed = (float)($this->rate[strtolower($symbol) . '_to_aed'] ?? 0.0);
            $total   += $qty * $priceAed;
        }
        return round($total, 2);
    }

    /**
     * Total de todos os cryptos em USD.
     * Method name kept for backward compat with DashboardController.
     */
    public function btcUsd(int $userId): float
    {
        return $this->cryptosUsd($userId);
    }

    /**
     * Total de todos os cryptos em USD.
     */
    public function cryptosUsd(int $userId): float
    {
        $total = 0.0;
        foreach ($this->btcModel->totalBySymbol($userId) as $symbol => $qty) {
            $priceUsd = (float)($this->rate[strtolower($symbol) . '_to_usd'] ?? 0.0);
            $total   += $qty * $priceUsd;
        }
        return round($total, 2);
    }

    /** Quantidade total de BTC cadastrada (mantido para backward compat). */
    public function totalBtcQty(int $userId): float
    {
        return $this->btcModel->totalBtc($userId);
    }

    /**
     * Retorna o total por símbolo para exibição no dashboard.
     * Exemplo: ['BTC' => ['qty' => 0.05, 'aed' => 18362.5, 'usd' => 5000]]
     */
    public function cryptoBreakdown(int $userId): array
    {
        $result = [];
        foreach ($this->btcModel->totalBySymbol($userId) as $symbol => $qty) {
            $priceUsd = (float)($this->rate[strtolower($symbol) . '_to_usd'] ?? 0.0);
            $priceAed = (float)($this->rate[strtolower($symbol) . '_to_aed'] ?? 0.0);
            $result[$symbol] = [
                'qty' => $qty,
                'usd' => round($qty * $priceUsd, 2),
                'aed' => round($qty * $priceAed, 2),
            ];
        }
        return $result;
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
     *   expense     : despesas do mês em AED (real + budget sem cobertura)
     *   saldo       : receitas - despesas
     *   accumulated : $openingBalance + saldo cumulativo desde o primeiro mês
     *   reserves    : reservas ativas em AED (fixo, saldo atual)
     *   btc         : BTC em AED (fixo, cotação atual)
     *   assets      : ativos patrimoniais em AED (fixo, valor atual)
     *   total       : accumulated + reserves + btc + assets
     *
     * Regra de budget:
     *   Para cada categoria com budget cadastrado, se nenhuma despesa
     *   (real, única ou recorrente) cobrir aquela categoria no mês,
     *   o valor do budget é adicionado à projeção de despesas.
     *   Isso evita dupla contagem e mantém projeções realistas.
     *
     * @param float $openingBalance Saldo anterior (AED) acumulado antes do
     *                              primeiro mês projetado; ponto de partida
     *                              da coluna accumulated.
     */
    public function generate(int $userId, int $months, float $openingBalance = 0.0): array
    {
        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);
        $budgets  = $this->budgetModel->indexedByCategory($userId);

        $reservesAed = $this->reservesAed($userId);
        $btcAed      = $this->btcAed($userId);
        $assetsAed   = $this->assetsAed($userId);

        $projection  = [];
        $accumulated = $openingBalance;
        $date        = new DateTime('first day of this month');

        for ($i = 0; $i < $months; $i++) {
            $monthStart = $date->format('Y-m-01');
            $monthEnd   = $date->format('Y-m-t');

            $monthIncome  = 0.0;
            $monthExpense = 0.0;

            // ── Receitas ────────────────────────────────────────────
            foreach ($incomes as $inc) {
                $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd);
                if ($occ > 0) {
                    $monthIncome += $occ * $this->rateService->toAed(
                        (float)$inc['amount'], $inc['currency'], $this->rate
                    );
                }
            }

            // ── Despesas reais/recorrentes ───────────────────────────
            // Acumula e registra quais categorias já estão cobertas
            $coveredCategories = [];
            foreach ($expenses as $exp) {
                $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
                if ($occ > 0) {
                    $monthExpense += $occ * $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    );
                    $coveredCategories[$exp['category']] = true;
                }
            }

            // ── Budget como baseline para categorias descobertas ─────
            // Só entra se nenhuma despesa real cobre a categoria no mês
            foreach ($budgets as $category => $budget) {
                if (!isset($coveredCategories[$category])) {
                    $monthExpense += $this->rateService->toAed(
                        (float)$budget['amount'], $budget['currency'], $this->rate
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
    // Histórico mensal
    // ----------------------------------------------------------------

    /**
     * Uma linha por mês (mais antigo primeiro), do primeiro lançamento até
     * $today (Y-m-d, padrão hoje), em AED. O mês de $today só conta o que já
     * venceu. Ao contrário de generate(), não entram orçamentos nem patrimônio.
     *
     * Cada linha: month, label, income, expense, saldo, accumulated.
     */
    public function history(int $userId, ?string $today = null): array
    {
        $today  ??= date('Y-m-d');
        $incomes  = $this->incomeModel->forProjection($userId);
        $expenses = $this->expenseModel->forProjection($userId);

        // Lançamentos só futuros não abrem histórico
        $starts = array_filter(
            array_column(array_merge($incomes, $expenses), 'start_date'),
            fn(string $d): bool => $d <= $today
        );
        if (!$starts) {
            return [];
        }

        $rows        = [];
        $accumulated = 0.0;
        $date        = new DateTime(substr(min($starts), 0, 7) . '-01');

        while ($date->format('Y-m-d') <= $today) {
            $income       = $this->sumMonthAed($incomes, $date, $today);
            $expense      = $this->sumMonthAed($expenses, $date, $today);
            $accumulated += $income - $expense;

            $rows[] = [
                'month'       => $date->format('Y-m'),
                'label'       => $this->monthLabel($date),
                'income'      => round($income, 2),
                'expense'     => round($expense, 2),
                'saldo'       => round($income - $expense, 2),
                'accumulated' => round($accumulated, 2),
            ];
            $date->modify('+1 month');
        }

        return $rows;
    }

    // ----------------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------------

    /** Soma em AED dos lançamentos que incidem no mês de $date, até $asOf. */
    private function sumMonthAed(array $entries, DateTime $date, string $asOf): float
    {
        $total = 0.0;
        foreach ($entries as $entry) {
            $occ = $this->occurrencesInMonth($entry, $date->format('Y-m-01'), $date->format('Y-m-t'), $asOf);
            if ($occ > 0) {
                $total += $occ * $this->rateService->toAed((float)$entry['amount'], $entry['currency'], $this->rate);
            }
        }
        return $total;
    }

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
    private function occurrencesInMonth(array $entry, string $monthStart, string $monthEnd, ?string $asOf = null): int
    {
        $startDate = $entry['start_date'];
        $endDate   = $entry['end_date'] ?: null;

        // Corte opcional "até a data" ($asOf): nenhuma ocorrência posterior a
        // $asOf é contada. Usado pelo dashboard no modo "valores de hoje" para
        // ignorar lançamentos com data futura dentro do mês corrente. Quando
        // $asOf é null (ou cai fora do mês), o limite é o fim do mês — mantendo
        // exatamente o comportamento original.
        $effectiveEnd = ($asOf !== null && $asOf < $monthEnd) ? $asOf : $monthEnd;

        // ── Unique ──────────────────────────────────────────────────
        if ($entry['entry_type'] === 'unique') {
            return ($startDate >= $monthStart && $startDate <= $effectiveEnd) ? 1 : 0;
        }

        // ── Recurring ───────────────────────────────────────────────
        if ($startDate > $effectiveEnd) {
            return 0;
        }
        if ($endDate !== null && $endDate < $monthStart) {
            return 0;
        }

        $interval = max(1, (int)($entry['recurrence_interval'] ?? 1));
        $unit     = $entry['recurrence_unit'] ?? 'month';

        // ── Mensal (interval de meses) ───────────────────────────────
        if ($unit === 'month') {
            $startDT    = new DateTime($startDate);
            $monthDT    = new DateTime($monthStart);
            $diffMonths = ((int)$monthDT->format('Y') - (int)$startDT->format('Y')) * 12
                        + ((int)$monthDT->format('n')  - (int)$startDT->format('n'));

            if ($diffMonths < 0 || $diffMonths % $interval !== 0) {
                return 0;
            }
            // Sob corte "até a data": a ocorrência mensal cai no mesmo dia do
            // start_date (limitado ao último dia do mês). Se esse dia ainda não
            // chegou em relação a $asOf, a ocorrência é futura e não conta.
            if ($effectiveEnd < $monthEnd) {
                $occDay  = min((int)$startDT->format('j'), (int)$monthDT->format('t'));
                $occDate = $monthDT->format('Y-m-') . sprintf('%02d', $occDay);
                if ($occDate > $effectiveEnd) {
                    return 0;
                }
            }
            return 1;
        }

        // ── Semanal (interval de semanas) ────────────────────────────
        $current      = new DateTime($startDate);
        $monthStartDT = new DateTime($monthStart);
        $limitDT      = new DateTime($effectiveEnd);
        $endDT        = $endDate ? new DateTime($endDate) : null;

        while ($current < $monthStartDT) {
            $current->modify("+{$interval} weeks");
        }

        $count = 0;
        while ($current <= $limitDT) {
            if ($endDT === null || $current <= $endDT) {
                $count++;
            }
            $current->modify("+{$interval} weeks");
        }

        return $count;
    }
}
