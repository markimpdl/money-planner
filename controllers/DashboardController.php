<?php
// =============================================================
// Money Planner v2 — DashboardController
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/AccumulatedBalanceService.php';
require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/models/User.php';

class DashboardController
{
    private ProjectionService          $projService;
    private AccumulatedBalanceService  $accumulatedService;
    private Budget                     $budgetModel;
    private Income                     $incomeModel;
    private Expense                    $expenseModel;
    private Reserve                    $reserveModel;
    private Asset                      $assetModel;

    public function __construct()
    {
        $this->projService        = new ProjectionService();
        $this->accumulatedService = new AccumulatedBalanceService();
        $this->budgetModel        = new Budget();
        $this->incomeModel        = new Income();
        $this->expenseModel       = new Expense();
        $this->reserveModel       = new Reserve();
        $this->assetModel         = new Asset();
    }

    public function index(): void
    {
        $userId = auth_id();
        $rate   = $this->projService->getRate();

        // Modo "valores de hoje": quando ativo (?today=1), os cards do mês
        // desconsideram lançamentos com data futura dentro do mês corrente.
        // Alterna apenas nesta visão (via URL, sem persistir em sessão).
        $todayMode = (($_GET['today'] ?? '') === '1');
        $asOf      = $todayMode ? date('Y-m-d') : null;

        // Totais do mês atual (receitas, despesas reais, saldo). No modo "hoje"
        // ficam limitados a $asOf; guardamos o valor cheio do mês à parte para
        // ajustar o saldo acumulado sem recomputar os meses anteriores.
        $monthFull = $this->projService->currentMonthTotals($userId);
        $month     = $todayMode ? $this->projService->currentMonthTotals($userId, $asOf) : $monthFull;

        // Saldo acumulado projetado (fiat only, em AED). O acumulado cheio já
        // equivale a "até o mês anterior" + saldo do mês cheio; no modo "hoje"
        // trocamos a parcela do mês pela versão limitada a $asOf.
        $accumulatedFull = $this->accumulatedService->calculateAed($userId);
        $accumulatedAed  = $todayMode
            ? round($accumulatedFull - $monthFull['saldo'] + $month['saldo'], 2)
            : $accumulatedFull;

        // Breakdown por moeda original (mês corrente + acumulado lifetime + reservas).
        // Exibido em letras menores abaixo do total convertido nos cards do dashboard.
        $monthByCurrency       = $this->projService->monthTotalsByCurrency($userId, null, null, $asOf);
        $accumulatedByCurrency = $this->projService->accumulatedByCurrency($userId, $asOf);
        $reservesByCurrency    = [];
        foreach ($this->reserveModel->totalByCurrency($userId) as $row) {
            $reservesByCurrency[(string)$row['currency']] = round((float)$row['total'], 2);
        }

        // Balance por moeda = income − expense por moeda (operação no espaço original).
        $balanceByCurrency = $monthByCurrency['income'];
        foreach ($monthByCurrency['expense'] as $cur => $val) {
            $balanceByCurrency[$cur] = round(($balanceByCurrency[$cur] ?? 0.0) - $val, 2);
        }

        // Componentes do patrimônio total
        $reservesAed = $this->projService->reservesAed($userId);
        $cryptoAed   = $this->projService->cryptosAed($userId);
        $cryptoUsd   = $this->projService->cryptosUsd($userId);
        $assetsAed   = $this->projService->assetsAed($userId);

        // Patrimônio consolidado (Net Worth): saldo acumulado + reservas + cryptos + ativos
        // Mesma definição usada na geração de projeções (ProjectionService::generate).
        $patrimonio = round($accumulatedAed + $reservesAed + $cryptoAed + $assetsAed, 2);

        // Budget vs Real do mês atual (para o painel de orçamentos)
        $budgets          = $this->budgetModel->allByUser($userId);
        $actualByCategory = $this->projService->expenseByCategoryForMonth($userId);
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

        // Despesas por categoria do mês selecionado (default = mês corrente)
        // Range: do primeiro mês com lançamento do usuário até o mês atual (sem futuro).
        $catFirstDate       = $this->expenseModel->firstStartDate($userId);
        $catAvailableMonths = $this->buildMonthOptions($catFirstDate);
        [$catSelectedYear, $catSelectedMonth] = $this->resolveMonthFilter($catAvailableMonths, 'cat_y', 'cat_m');

        $expensesByCategory = $this->projService->expenseByCategoryForMonth(
            $userId, $catSelectedYear, $catSelectedMonth
        );
        arsort($expensesByCategory);

        // Visão geral do mês — totais filtráveis por mês/ano (default = mês corrente).
        // Range engloba o primeiro lançamento entre receitas e despesas.
        $chartFirstCandidates = array_filter([
            $this->incomeModel->firstStartDate($userId),
            $this->expenseModel->firstStartDate($userId),
        ]);
        $chartFirstDate       = $chartFirstCandidates ? min($chartFirstCandidates) : null;
        $chartAvailableMonths = $this->buildMonthOptions($chartFirstDate);
        [$chartSelectedYear, $chartSelectedMonth] = $this->resolveMonthFilter($chartAvailableMonths, 'chart_y', 'chart_m');
        $chartMonth = $this->projService->monthTotals($userId, $chartSelectedYear, $chartSelectedMonth);

        // Receitas e despesas do mês corrente agrupadas por pessoa (AED)
        $incomeByPerson  = $this->projService->incomeByPersonForMonth($userId);
        $expenseByPerson = $this->projService->expenseByPersonForMonth($userId);
        arsort($incomeByPerson);
        arsort($expenseByPerson);

        // Breakdowns para os gráficos contextuais (clicar nos KPIs)
        $reservesByItem = [];
        foreach ($this->reserveModel->active($userId) as $r) {
            $reservesByItem[] = [
                'label' => (string)$r['name'],
                'aed'   => round($this->projService->toAed((float)$r['balance'], $r['currency']), 2),
            ];
        }
        usort($reservesByItem, fn($a, $b) => $b['aed'] <=> $a['aed']);

        $cryptosByCoin = [];
        foreach ($this->projService->cryptoBreakdown($userId) as $symbol => $row) {
            if ($row['aed'] <= 0) continue;
            $cryptosByCoin[] = [
                'label' => (string)$symbol,
                'aed'   => round((float)$row['aed'], 2),
            ];
        }
        usort($cryptosByCoin, fn($a, $b) => $b['aed'] <=> $a['aed']);

        $assetsByItem = [];
        foreach ($this->assetModel->active($userId) as $a) {
            $assetsByItem[] = [
                'label' => (string)$a['name'],
                'aed'   => round($this->projService->toAed((float)$a['value'], $a['currency']), 2),
            ];
        }
        usort($assetsByItem, fn($a, $b) => $b['aed'] <=> $a['aed']);

        // Display currency (session-based, default AED; values stay stored in AED)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';

        if ($displayCurrency !== 'AED') {
            $exchSvc = new ExchangeRateService();
            $cvt = fn(float $v): float => round($exchSvc->fromAed($v, $displayCurrency, $rate), 2);
            $month['income']  = $cvt($month['income']);
            $month['expense'] = $cvt($month['expense']);
            $month['saldo']   = $cvt($month['saldo']);
            $accumulatedAed   = $cvt($accumulatedAed);
            $reservesAed      = $cvt($reservesAed);
            $cryptoAed        = $cvt($cryptoAed);
            $cryptoUsd        = $cvt($cryptoUsd);
            $assetsAed        = $cvt($assetsAed);
            $patrimonio       = $cvt($patrimonio);
            foreach ($budgetSummary as &$bs) {
                $bs['actual_aed'] = $cvt($bs['actual_aed']);
                $bs['budget_aed'] = $cvt($bs['budget_aed']);
            }
            unset($bs);
            foreach ($expensesByCategory as $cat => $aed) {
                $expensesByCategory[$cat] = $cvt($aed);
            }
            foreach ($incomeByPerson as $person => $aed) {
                $incomeByPerson[$person] = $cvt($aed);
            }
            foreach ($expenseByPerson as $person => $aed) {
                $expenseByPerson[$person] = $cvt($aed);
            }
            foreach ($reservesByItem as &$row) { $row['aed'] = $cvt($row['aed']); }
            unset($row);
            foreach ($cryptosByCoin as &$row)  { $row['aed'] = $cvt($row['aed']); }
            unset($row);
            foreach ($assetsByItem as &$row)   { $row['aed'] = $cvt($row['aed']); }
            unset($row);
            $chartMonth['income']  = $cvt($chartMonth['income']);
            $chartMonth['expense'] = $cvt($chartMonth['expense']);
            $chartMonth['saldo']   = $cvt($chartMonth['saldo']);
        }

        // Onboarding tour — auto-start on first visit; graceful if migration not run
        try {
            $showOnboarding = (new User())->isOnboardingPending($userId);
        } catch (Throwable $e) {
            $showOnboarding = false;
        }

        $activePage = 'dashboard';
        $pageTitle  = __t('dashboard.title');
        require ROOT_PATH . '/views/dashboard/index.php';
    }

    /**
     * Lista de meses disponíveis num seletor mês/ano do dashboard.
     * Vai do mês mais antigo com lançamento até o mês corrente (sem futuro).
     * Quando o usuário não tem nada, retorna apenas o mês corrente.
     *
     * Cada entrada: ['year' => 2026, 'month' => 4, 'key' => '2026-04']
     */
    private function buildMonthOptions(?string $firstDate): array
    {
        $end   = new DateTime('first day of this month');
        $start = $firstDate ? new DateTime((new DateTime($firstDate))->format('Y-m-01')) : clone $end;
        if ($start > $end) {
            $start = clone $end;
        }

        $options = [];
        $cursor  = clone $end;
        while ($cursor >= $start) {
            $options[] = [
                'year'  => (int)$cursor->format('Y'),
                'month' => (int)$cursor->format('n'),
                'key'   => $cursor->format('Y-m'),
            ];
            $cursor->modify('-1 month');
        }
        return $options;
    }

    /**
     * Lê os parâmetros de ano/mês do request (via $yearKey/$monthKey),
     * validando contra a lista de opções. Default = mês corrente.
     */
    private function resolveMonthFilter(array $options, string $yearKey, string $monthKey): array
    {
        $defaultYear  = (int)date('Y');
        $defaultMonth = (int)date('n');

        $year  = isset($_GET[$yearKey])  ? (int)$_GET[$yearKey]  : $defaultYear;
        $month = isset($_GET[$monthKey]) ? (int)$_GET[$monthKey] : $defaultMonth;

        $key = sprintf('%04d-%02d', $year, $month);
        foreach ($options as $opt) {
            if ($opt['key'] === $key) {
                return [$year, $month];
            }
        }
        return [$defaultYear, $defaultMonth];
    }
}
