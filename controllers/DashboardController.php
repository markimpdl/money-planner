<?php
// =============================================================
// OrtoFin — DashboardController (Visão geral)
// Todos os valores saem do ProjectionService (mesma regra de
// ocorrência do extrato, das projeções e do Orto) e são guardados
// em AED; a view converte para a moeda de exibição via $fmt/$cvt.
// =============================================================

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/AccumulatedBalanceService.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/Asset.php';

class DashboardController
{
    private const CURRENCIES    = ['AED', 'BRL', 'USD', 'EUR', 'GBP', 'INR'];
    private const UPCOMING_DAYS = 30;

    private ProjectionService         $projService;
    private AccumulatedBalanceService $accumulatedService;
    private Budget                    $budgetModel;
    private Income                    $incomeModel;
    private Expense                   $expenseModel;

    public function __construct()
    {
        $this->projService        = new ProjectionService();
        $this->accumulatedService = new AccumulatedBalanceService();
        $this->budgetModel        = new Budget();
        $this->incomeModel        = new Income();
        $this->expenseModel       = new Expense();
    }

    public function index(): void
    {
        $userId = auth_id();
        $rate   = $this->projService->getRate();

        // ── Moeda de exibição (valores ficam em AED; só a exibição converte)
        $displayCurrency = $_SESSION['display_currency'] ?? 'AED';
        if (!in_array($displayCurrency, self::CURRENCIES, true)) {
            $displayCurrency = 'AED';
        }
        $currencies = self::CURRENCIES;
        $exchSvc    = new ExchangeRateService();
        $cvt = fn(float $aed): float => $displayCurrency === 'AED'
            ? round($aed, 2)
            : round($exchSvc->fromAed($aed, $displayCurrency, $rate), 2);
        $fmt = fn(float $aed): string => money($cvt($aed), $displayCurrency);

        // ── Mês exibido (default = corrente; aceita ym, y/m e os antigos chart_y/chart_m)
        $firstCandidates = array_filter([
            $this->incomeModel->firstStartDate($userId),
            $this->expenseModel->firstStartDate($userId),
        ]);
        $monthOptions = $this->buildMonthOptions($firstCandidates ? min($firstCandidates) : null);
        [$selYear, $selMonth] = $this->resolveMonth($monthOptions);
        $isCurrentMonth = ($selYear === (int)date('Y') && $selMonth === (int)date('n'));

        // "Mostrar valores de hoje" (?today=1): só no mês corrente; corta
        // lançamentos com data futura dentro do mês.
        $todayMode = $isCurrentMonth && (($_GET['today'] ?? '') === '1');
        $asOf      = $todayMode ? date('Y-m-d') : null;

        // ── Totais do mês exibido e do anterior (mesma fonte do extrato e do Orto)
        $month     = $this->projService->monthTotals($userId, $selYear, $selMonth, $asOf);
        $prevRef   = (new DateTime(sprintf('%04d-%02d-01', $selYear, $selMonth)))->modify('-1 month');
        $prevYear  = (int)$prevRef->format('Y');
        $prevMonth = (int)$prevRef->format('n');
        $prev      = $this->projService->monthTotals($userId, $prevYear, $prevMonth);

        // ── Últimos 12 meses terminando no mês exibido
        $series = [];
        $cursor = (new DateTime(sprintf('%04d-%02d-01', $selYear, $selMonth)))->modify('-11 months');
        for ($i = 0; $i < 12; $i++) {
            $y = (int)$cursor->format('Y');
            $m = (int)$cursor->format('n');
            $t = match ($i) {
                11      => $month,
                10      => $prev,
                default => $this->projService->monthTotals($userId, $y, $m),
            };
            $series[] = ['year' => $y, 'month' => $m, 'income' => $t['income'], 'expense' => $t['expense'], 'saldo' => $t['saldo']];
            $cursor->modify('+1 month');
        }
        $charts = [];
        foreach (['income', 'expense', 'saldo'] as $key) {
            $charts[$key] = $this->buildChart(array_map(fn($s) => $cvt($s[$key]), $series));
        }

        // ── Patrimônio (agora): saldo acumulado + reservas + cripto + bens.
        // Mesma definição do ProjectionService::generate. No modo "hoje" a
        // parcela do mês corrente é trocada pela versão limitada a hoje.
        $accumulatedAed = $this->accumulatedService->calculateAed($userId);
        if ($todayMode) {
            $monthFull      = $this->projService->currentMonthTotals($userId);
            $accumulatedAed = round($accumulatedAed - $monthFull['saldo'] + $month['saldo'], 2);
        }
        $reservesAed  = $this->projService->reservesAed($userId);
        $cryptoLocked = !can_use('crypto_module');
        $cryptoAed    = $this->projService->cryptosAed($userId);
        $assetsAed    = $this->projService->assetsAed($userId);
        $patrimonyAed = round($accumulatedAed + $reservesAed + $cryptoAed + $assetsAed, 2);

        // ── As duas casas: gastos do mês pela moeda de cada despesa
        $entries = $this->projService->expenseEntriesForMonth($userId, $selYear, $selMonth, $asOf);
        $houses  = $this->buildHouses($entries, (float)$month['expense']);

        // ── Detalhes do mês: moedas originais, categorias, orçamentos, pessoas
        $byCurrency = $this->projService->monthTotalsByCurrency($userId, $selYear, $selMonth, $asOf);
        $byCurrency['saldo'] = $byCurrency['income'];
        foreach ($byCurrency['expense'] as $cur => $v) {
            $byCurrency['saldo'][$cur] = round(($byCurrency['saldo'][$cur] ?? 0.0) - $v, 2);
        }
        $accumulatedByCurrency = $this->projService->accumulatedByCurrency($userId, $asOf);
        $reservesByCurrency    = [];
        foreach ((new Reserve())->totalByCurrency($userId) as $row) {
            $reservesByCurrency[(string)$row['currency']] = round((float)$row['total'], 2);
        }

        $categories = $this->buildCategories($userId, $selYear, $selMonth, (float)$month['expense']);
        $budgets    = $this->buildBudgets($userId, $selYear, $selMonth);
        $canPeople  = can_use('member_reports');
        $people     = $canPeople ? $this->buildPeople($userId, $selYear, $selMonth) : [];

        // ── Composição do patrimônio e maiores itens
        $wealthParts = [
            ['key' => 'acc',      'label' => __t('dash.k_accumulated'), 'aed' => $accumulatedAed],
            ['key' => 'reserves', 'label' => __t('dash.k_reserves'),    'aed' => $reservesAed],
            ['key' => 'crypto',   'label' => __t('dash.k_crypto'),      'aed' => $cryptoAed],
            ['key' => 'assets',   'label' => __t('dash.k_assets'),      'aed' => $assetsAed],
        ];
        $wealthItems = $this->buildWealthItems($userId);

        // ── Vencimentos: despesas fixas com data entre hoje e +30 dias
        $upcoming     = $this->buildUpcoming($userId);
        $upcomingDays = self::UPCOMING_DAYS;

        // ── Ponto de atenção do mês (frase do cabeçalho)
        $attention = $this->buildAttention($userId, $isCurrentMonth, $upcoming, $month, $prev, $prevMonth, $fmt);

        // ── Convite Premium de Projeção (preço vem da tabela plans)
        $showProjInvite = !can_use('advanced_projections');
        $premiumPrice   = null;
        if ($showProjInvite) {
            foreach ((new Plan())->active() as $plan) {
                if ((float)$plan['price'] > 0) {
                    $premiumPrice = money((float)$plan['price'], (string)$plan['currency']);
                }
            }
        }

        $canOrto = can_use('ai_consultor');

        // ── Nota de cotação (rodapé)
        $rateDate = $rate['rate_date'] ?? null;
        $rateBrl  = $exchSvc->fromAed(1.0, 'BRL', $rate);
        $rateDisp = !in_array($displayCurrency, ['AED', 'BRL'], true)
            ? $exchSvc->fromAed(1.0, $displayCurrency, $rate) : null;
        $rateList = [];
        foreach (array_diff(self::CURRENCIES, ['AED']) as $cur) {
            $rateList[$cur] = $exchSvc->fromAed(1.0, $cur, $rate);
        }

        $activePage = 'dashboard';
        $pageTitle  = __t('nav.dashboard');
        $pageCss    = ['dashboard'];
        require ROOT_PATH . '/views/dashboard/index.php';
    }

    /**
     * Agrupa as despesas do mês por país, deduzido da moeda:
     * BRL → Brasil, AED → Emirados, demais → Outras moedas.
     */
    private function buildHouses(array $entries, float $monthExpenseAed): array
    {
        $defs = [
            'ae'    => ['label' => __t('dash.house_ae'),    'tz' => 'Asia/Dubai'],
            'br'    => ['label' => __t('dash.house_br'),    'tz' => 'America/Sao_Paulo'],
            'other' => ['label' => __t('dash.house_other'), 'tz' => null],
        ];
        $groups = [];
        foreach ($entries as $e) {
            $key = match ((string)$e['currency']) { 'AED' => 'ae', 'BRL' => 'br', default => 'other' };
            $groups[$key][] = $e;
        }

        $houses = [];
        foreach ($defs as $key => $def) {
            $items = $groups[$key] ?? [];
            if (!$items && $key === 'other') {
                continue;
            }
            usort($items, fn($a, $b) => $b['aed'] <=> $a['aed']);
            $total = round(array_sum(array_column($items, 'aed')), 2);
            $houses[] = [
                'key'   => $key,
                'label' => $def['label'],
                'time'  => $def['tz'] ? (new DateTime('now', new DateTimeZone($def['tz'])))->format('H:i') : null,
                'aed'   => $total,
                'share' => $monthExpenseAed > 0 ? (int)round($total / $monthExpenseAed * 100) : 0,
                'items' => array_map(fn($e) => [
                    'description' => (string)$e['description'],
                    'amount'      => (float)$e['amount_month'],
                    'currency'    => (string)$e['currency'],
                ], array_slice($items, 0, 4)),
                'more'  => max(0, count($items) - 4),
            ];
        }
        return $houses;
    }

    /** Gasto do mês por categoria (todas as despesas), maior primeiro. */
    private function buildCategories(int $userId, int $year, int $month, float $totalAed): array
    {
        $labels = Expense::categories();
        $rows   = [];
        foreach ($this->projService->expenseByCategoryForMonth($userId, $year, $month) as $cat => $aed) {
            if ($aed <= 0) {
                continue;
            }
            $rows[] = [
                'label' => __t($labels[$cat] ?? 'expense.cat.uncategorized'),
                'aed'   => (float)$aed,
                'pct'   => $totalAed > 0 ? round($aed / $totalAed * 100, 1) : 0.0,
            ];
        }
        usort($rows, fn($a, $b) => $b['aed'] <=> $a['aed']);
        return $rows;
    }

    /** Orçamento × gasto variável do mês (mesma regra da tela de Orçamentos). */
    private function buildBudgets(int $userId, int $year, int $month): array
    {
        $variable = [];
        foreach ($this->projService->expenseOccurrencesForMonth($userId, $year, $month) as $o) {
            if (($o['row']['expense_nature'] ?? 'variable') === 'fixed') {
                continue;
            }
            $cat = (string)($o['row']['category'] ?? '');
            $variable[$cat] = ($variable[$cat] ?? 0.0) + $o['aed'];
        }
        $labels = Expense::categories();
        $rows   = [];
        foreach ($this->budgetModel->allByUser($userId) as $b) {
            $budgetAed = $this->projService->toAed((float)$b['amount'], $b['currency']);
            $actualAed = round($variable[$b['category']] ?? 0.0, 2);
            $rows[] = [
                'label'  => __t($labels[$b['category']] ?? 'expense.cat.uncategorized'),
                'budget' => $budgetAed,
                'actual' => $actualAed,
                'pct'    => $budgetAed > 0 ? (int)round($actualAed / $budgetAed * 100) : 0,
            ];
        }
        usort($rows, fn($a, $b) => $b['pct'] <=> $a['pct']);
        return $rows;
    }

    /** Receitas e despesas do mês por pessoa. */
    private function buildPeople(int $userId, int $year, int $month): array
    {
        $in  = $this->projService->incomeByPersonForMonth($userId, $year, $month);
        $out = $this->projService->expenseByPersonForMonth($userId, $year, $month);
        $rows = [];
        foreach (array_unique(array_merge(array_keys($in), array_keys($out))) as $name) {
            $name   = (string)$name;
            $rows[] = [
                'name'    => $name !== '' ? $name : __t('dashboard.no_person'),
                'income'  => (float)($in[$name] ?? 0.0),
                'expense' => (float)($out[$name] ?? 0.0),
            ];
        }
        usort($rows, fn($a, $b) => ($b['income'] + $b['expense']) <=> ($a['income'] + $a['expense']));
        return $rows;
    }

    /** Maiores itens do patrimônio: reservas, bens e moedas cripto. */
    private function buildWealthItems(int $userId): array
    {
        $items = [];
        foreach ((new Reserve())->active($userId) as $r) {
            $items[] = ['label' => (string)$r['name'], 'type' => __t('dash.k_reserves'),
                        'aed' => $this->projService->toAed((float)$r['balance'], $r['currency'])];
        }
        foreach ((new Asset())->active($userId) as $a) {
            $items[] = ['label' => (string)$a['name'], 'type' => __t('dash.k_assets'),
                        'aed' => $this->projService->toAed((float)$a['value'], $a['currency'])];
        }
        if (can_use('crypto_module')) {
            foreach ($this->projService->cryptoBreakdown($userId) as $symbol => $c) {
                $items[] = ['label' => (string)$symbol, 'type' => __t('dash.k_crypto'), 'aed' => (float)$c['aed']];
            }
        }
        $items = array_filter($items, fn($i) => $i['aed'] > 0);
        usort($items, fn($a, $b) => $b['aed'] <=> $a['aed']);
        return array_slice($items, 0, 6);
    }

    /** Despesas fixas (não automáticas) com vencimento de hoje até +30 dias. */
    private function buildUpcoming(int $userId): array
    {
        $today    = new DateTime('today');
        $todayStr = $today->format('Y-m-d');
        $limitStr = (clone $today)->modify('+' . self::UPCOMING_DAYS . ' days')->format('Y-m-d');

        $rows   = [];
        $cursor = new DateTime('first day of this month');
        for ($i = 0; $i < 2; $i++) {
            $entries = $this->projService->expenseEntriesForMonth($userId, (int)$cursor->format('Y'), (int)$cursor->format('n'));
            foreach ($entries as $e) {
                if (($e['expense_nature'] ?? 'variable') !== 'fixed' || !empty($e['auto_generated']) || !$e['due_date']) {
                    continue;
                }
                if ($e['due_date'] < $todayStr || $e['due_date'] > $limitStr) {
                    continue;
                }
                $rows[] = [
                    'date'        => $e['due_date'],
                    'days'        => (int)$today->diff(new DateTime($e['due_date']))->days,
                    'description' => (string)$e['description'],
                    'person'      => (string)($e['person_name'] ?? ''),
                    'amount'      => (float)$e['amount'],
                    'currency'    => (string)$e['currency'],
                    'aed'         => (float)$e['aed'],
                    'this_month'  => $i === 0,
                ];
            }
            $cursor->modify('+1 month');
        }
        usort($rows, fn($a, $b) => [$a['date'], $b['aed']] <=> [$b['date'], $a['aed']]);
        return $rows;
    }

    /**
     * Frase do ponto de atenção: orçamento estourado > contas fixas que ainda
     * vencem no mês > variação de gastos contra o mês anterior.
     * Retorna ['key' => chave __t, 'params' => [...texto puro...]] ou null.
     */
    private function buildAttention(int $userId, bool $isCurrentMonth, array $upcoming, array $month, array $prev, int $prevMonth, callable $fmt): ?array
    {
        if ($isCurrentMonth) {
            $actual = $this->projService->expenseByCategoryForMonth($userId);
            $cats   = Expense::categories();
            $over   = [];
            foreach ($this->budgetModel->allByUser($userId) as $b) {
                $budgetAed = $this->projService->toAed((float)$b['amount'], $b['currency']);
                $diff      = ($actual[$b['category']] ?? 0.0) - $budgetAed;
                if ($budgetAed > 0 && $diff > 0.005) {
                    $over[] = ['cat' => __t($cats[$b['category']] ?? 'expense.cat.uncategorized'), 'diff' => $diff];
                }
            }
            if ($over) {
                usort($over, fn($a, $b) => $b['diff'] <=> $a['diff']);
                return count($over) === 1
                    ? ['key' => 'dash.att_budget_one',  'params' => ['cat' => $over[0]['cat'], 'amount' => $fmt($over[0]['diff'])]]
                    : ['key' => 'dash.att_budget_many', 'params' => ['n' => (string)count($over), 'cat' => $over[0]['cat'], 'amount' => $fmt($over[0]['diff'])]];
            }

            $thisMonth = array_values(array_filter($upcoming, fn($u) => $u['this_month']));
            if ($thisMonth) {
                $sum = array_sum(array_column($thisMonth, 'aed'));
                return count($thisMonth) === 1
                    ? ['key' => 'dash.att_due_one',  'params' => ['name' => $thisMonth[0]['description'], 'amount' => $fmt($sum)]]
                    : ['key' => 'dash.att_due_many', 'params' => ['n' => (string)count($thisMonth), 'amount' => $fmt($sum)]];
            }
        }

        $delta = round($month['expense'] - $prev['expense'], 2);
        if ($prev['expense'] > 0 && abs($delta) >= 0.01) {
            return [
                'key'    => $delta > 0 ? 'dash.att_spent_more' : 'dash.att_spent_less',
                'params' => ['amount' => $fmt(abs($delta)), 'month' => __t('month.long.' . $prevMonth)],
            ];
        }
        return null;
    }

    /**
     * Geometria do gráfico de linha: x/y em 0..1000 × 0..200 (SVG sem
     * proporção fixa) e linhas de grade com rótulo. Inclui o zero.
     */
    private function buildChart(array $values): array
    {
        $max  = max(0.0, ...$values);
        $min  = min(0.0, ...$values);
        $span = $max - $min;
        if ($span <= 0) {
            $span = 4.0;
        }
        $rawStep = $span / 4;
        $pow     = 10 ** floor(log10($rawStep));
        $step    = 10 * $pow;
        foreach ([1, 2, 2.5, 5, 10] as $mult) {
            if ($mult * $pow >= $rawStep) {
                $step = $mult * $pow;
                break;
            }
        }
        $bottom = floor($min / $step) * $step;
        $top    = ceil($max / $step) * $step;
        if ($top - $bottom <= 0) {
            $top = $bottom + $step;
        }
        $y = fn(float $v): float => round(194 - ($v - $bottom) / ($top - $bottom) * 186, 2);
        $n = count($values);

        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = ['x' => round(($i + 0.5) / $n * 1000, 2), 'y' => $y($v), 'v' => $v];
        }
        $grid = [];
        $lines = (int)round(($top - $bottom) / $step);
        for ($k = 0; $k <= $lines; $k++) {
            $g   = $bottom + $k * $step;
            $abs = abs($g);
            $label = $abs >= 1000
                ? __t('dash.thousand', ['n' => num_fmt($abs / 1000, fmod($abs, 1000) == 0.0 ? 0 : 1)])
                : num_fmt($abs, 0);
            $grid[] = ['y' => $y($g), 'label' => ($g < 0 ? '-' : '') . $label];
        }
        $path = '';
        foreach ($pts as $i => $p) {
            $path .= ($i ? 'L' : 'M') . $p['x'] . ' ' . $p['y'] . ' ';
        }
        return ['pts' => $pts, 'grid' => $grid, 'path' => trim($path)];
    }

    /** Meses do primeiro lançamento até o corrente (mais recente primeiro). */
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
            $options[] = ['year' => (int)$cursor->format('Y'), 'month' => (int)$cursor->format('n'), 'key' => $cursor->format('Y-m')];
            $cursor->modify('-1 month');
        }
        return $options;
    }

    /** Lê ?ym=AAAA-MM (ou y/m, chart_y/chart_m) validando contra as opções. */
    private function resolveMonth(array $options): array
    {
        $key = (string)($_GET['ym'] ?? '');
        if ($key === '' && isset($_GET['y'], $_GET['m'])) {
            $key = sprintf('%04d-%02d', (int)$_GET['y'], (int)$_GET['m']);
        } elseif ($key === '' && isset($_GET['chart_y'], $_GET['chart_m'])) {
            $key = sprintf('%04d-%02d', (int)$_GET['chart_y'], (int)$_GET['chart_m']);
        }
        foreach ($options as $opt) {
            if ($opt['key'] === $key) {
                return [$opt['year'], $opt['month']];
            }
        }
        return [(int)date('Y'), (int)date('n')];
    }
}
