<?php
// =============================================================
// Money Planner v2 — ConsultantDataService
// Coleta os dados financeiros do usuário logado e formata
// como contexto textual para o system prompt do consultor.
// SEGURANÇA: todos os queries usam user_id — nenhum dado
// de outro usuário pode vazar.
// =============================================================

require_once ROOT_PATH . '/models/Person.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Budget.php';
require_once ROOT_PATH . '/models/Reserve.php';
require_once ROOT_PATH . '/models/BtcHolding.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/AccumulatedBalanceService.php';

class ConsultantDataService
{
    private int                       $userId;
    private ProjectionService         $projService;
    private AccumulatedBalanceService $accumulatedService;
    private Person                    $personModel;
    private Income                    $incomeModel;
    private Expense                   $expenseModel;
    private Budget                    $budgetModel;
    private Reserve                   $reserveModel;
    private BtcHolding                $btcModel;
    private Asset                     $assetModel;

    public function __construct(int $userId)
    {
        $this->userId             = $userId;
        $this->projService        = new ProjectionService();
        $this->accumulatedService = new AccumulatedBalanceService();
        $this->personModel        = new Person();
        $this->incomeModel        = new Income();
        $this->expenseModel       = new Expense();
        $this->budgetModel        = new Budget();
        $this->reserveModel       = new Reserve();
        $this->btcModel           = new BtcHolding();
        $this->assetModel         = new Asset();
    }

    /**
     * Retorna o contexto financeiro completo do usuário formatado
     * como texto estruturado para inserção no system prompt.
     */
    public function buildContext(): string
    {
        $uid            = $this->userId;
        $rate           = $this->projService->getRate();
        $month          = $this->projService->currentMonthTotals($uid);
        $accumulatedAed = $this->accumulatedService->calculateAed($uid);
        $reservesAed    = $this->projService->reservesAed($uid);
        $btcAed      = $this->projService->btcAed($uid);
        $btcUsd      = $this->projService->btcUsd($uid);
        $btcQty      = $this->projService->totalBtcQty($uid);
        $assetsAed   = $this->projService->assetsAed($uid);
        $patrimonio  = round($reservesAed + $btcAed + $assetsAed, 2);

        $lines = [];
        $lines[] = '═══════════════════════════════════════════════════════';
        $lines[] = 'DADOS FINANCEIROS DO USUÁRIO (atualizados em tempo real)';
        $lines[] = 'Data: ' . date('d/m/Y') . ' | Moeda base: AED';
        $lines[] = '═══════════════════════════════════════════════════════';

        // ── Resumo do mês ─────────────────────────────────────
        $lines[] = '';
        $lines[] = '## RESUMO DO MÊS (' . date('m/Y') . ')';
        $lines[] = '  Receitas:  ' . $this->fmt($month['income'])  . ' AED';
        $lines[] = '  Despesas:  ' . $this->fmt($month['expense']) . ' AED';
        $lines[] = '  Saldo:     ' . ($month['saldo'] >= 0 ? '+' : '') . $this->fmt($month['saldo']) . ' AED';

        // ── Saldo acumulado projetado ao fim do mês (fiat only) ──
        $lines[] = '';
        $lines[] = '## SALDO ACUMULADO (projetado ao fim de ' . date('m/Y') . ')';
        $lines[] = '  ' . ($accumulatedAed >= 0 ? '+' : '') . $this->fmt($accumulatedAed) . ' AED';
        $lines[] = '  (receitas − despesas fiat até o último dia do mês; não inclui reservas, cripto ou patrimônio)';

        // ── Patrimônio total ──────────────────────────────────
        $lines[] = '';
        $lines[] = '## PATRIMÔNIO CONSOLIDADO';
        $lines[] = '  Reservas:  ' . $this->fmt($reservesAed) . ' AED';
        $lines[] = '  BTC:       ' . $this->fmt($btcAed) . ' AED'
                 . ($btcQty > 0 ? ' (' . number_format($btcQty, 8) . ' BTC = $' . $this->fmt($btcUsd) . ')' : '');
        $lines[] = '  Ativos:    ' . $this->fmt($assetsAed) . ' AED';
        $lines[] = '  TOTAL:     ' . $this->fmt($patrimonio) . ' AED';

        // ── Cotações ──────────────────────────────────────────
        if ($rate) {
            $lines[] = '';
            $lines[] = '## COTAÇÕES (' . ($rate['rate_date'] ?? date('Y-m-d')) . ')';
            $lines[] = '  USD → AED: ' . number_format((float)$rate['usd_to_aed'], 4);
            $lines[] = '  BRL → AED: ' . number_format((float)$rate['brl_to_aed'], 4);
            $lines[] = '  INR → AED: ' . number_format((float)($rate['inr_to_aed'] ?? 0), 4);
            $lines[] = '  EUR → AED: ' . number_format((float)($rate['eur_to_aed'] ?? 0), 4);
            $lines[] = '  GBP → AED: ' . number_format((float)($rate['gbp_to_aed'] ?? 0), 4);
            $lines[] = '  BTC → USD: $' . number_format((float)$rate['btc_to_usd'], 2);
            $lines[] = '  BTC → AED: ' . number_format((float)$rate['btc_to_aed'], 2) . ' AED';
        }

        // ── Pessoas ───────────────────────────────────────────
        $people = $this->personModel->active($uid);
        $lines[] = '';
        $lines[] = '## PESSOAS (' . count($people) . ')';
        if (empty($people)) {
            $lines[] = '  (nenhuma cadastrada)';
        } else {
            foreach ($people as $p) {
                $lines[] = '  - ' . $p['name'];
            }
        }

        // ── Receitas ──────────────────────────────────────────
        $incomes = $this->incomeModel->manual($uid);
        $lines[] = '';
        $lines[] = '## RECEITAS CADASTRADAS (' . count($incomes) . ')';
        if (empty($incomes)) {
            $lines[] = '  (nenhuma cadastrada)';
        } else {
            foreach ($incomes as $i) {
                $person = $i['person_name'] ? ' | ' . $i['person_name'] : '';
                $type   = $i['entry_type'] === 'recurring'
                    ? 'Recorrente (mensal) | término: ' . ($i['end_date'] ?? '–')
                    : 'Única';
                $lines[] = '  - ' . $i['description']
                         . $person
                         . ' | ' . $this->fmt((float)$i['amount']) . ' ' . $i['currency']
                         . ' | ' . $type
                         . ' | início: ' . $i['start_date'];
            }
        }

        // ── Despesas ──────────────────────────────────────────
        $expenses   = $this->expenseModel->manual($uid);
        $categories = Expense::categories();
        $lines[]    = '';
        $lines[]    = '## DESPESAS CADASTRADAS (' . count($expenses) . ')';
        if (empty($expenses)) {
            $lines[] = '  (nenhuma cadastrada)';
        } else {
            foreach ($expenses as $e) {
                $catKey   = $e['category'] ?? 'other';
                $catLabel = $this->catLabel($catKey);
                $nature   = ($e['expense_nature'] ?? 'variable') === 'fixed' ? 'Fixa' : 'Variável';
                $person   = $e['person_name'] ? ' | ' . $e['person_name'] : '';

                if ($e['entry_type'] === 'recurring') {
                    $interval = (int)($e['recurrence_interval'] ?? 1);
                    $unit     = ($e['recurrence_unit'] ?? 'month') === 'week' ? 'semana(s)' : 'mês(es)';
                    $recur    = "A cada {$interval} {$unit} | término: " . ($e['end_date'] ?? '–');
                } else {
                    $recur = 'Única';
                }

                $lines[] = '  - ' . $e['description']
                         . ' | ' . $catLabel
                         . ' | ' . $nature
                         . $person
                         . ' | ' . $this->fmt((float)$e['amount']) . ' ' . $e['currency']
                         . ' | ' . $recur
                         . ' | início: ' . $e['start_date'];
            }
        }

        // ── Orçamentos ────────────────────────────────────────
        $budgets           = $this->budgetModel->allByUser($uid);
        $expByCategory     = $this->projService->expenseByCategoryForMonth($uid);
        $lines[]           = '';
        $lines[]           = '## ORÇAMENTOS MENSAIS (' . count($budgets) . ')';
        if (empty($budgets)) {
            $lines[] = '  (nenhum cadastrado)';
        } else {
            foreach ($budgets as $b) {
                $catLabel  = $this->catLabel($b['category']);
                $budgetAed = $this->projService->toAed((float)$b['amount'], $b['currency']);
                $actualAed = $expByCategory[$b['category']] ?? 0.0;
                $pct       = $budgetAed > 0 ? round(($actualAed / $budgetAed) * 100) : 0;
                $lines[]   = '  - ' . $catLabel
                           . ' | Limite: ' . $this->fmt((float)$b['amount']) . ' ' . $b['currency']
                           . ' (' . $this->fmt($budgetAed) . ' AED)'
                           . ' | Gasto no mês: ' . $this->fmt($actualAed) . ' AED'
                           . ' | Uso: ' . $pct . '%';
            }
        }

        // ── Reservas ──────────────────────────────────────────
        $reserves = $this->reserveModel->active($uid);
        $lines[]  = '';
        $lines[]  = '## RESERVAS (' . count($reserves) . ')';
        if (empty($reserves)) {
            $lines[] = '  (nenhuma cadastrada)';
        } else {
            foreach ($reserves as $r) {
                $balAed  = $this->projService->toAed((float)$r['balance'], $r['currency']);
                $lines[] = '  - ' . $r['name']
                         . ' | Tipo: ' . ($r['reserve_type'] ?? '')
                         . ' | Saldo: ' . $this->fmt((float)$r['balance']) . ' ' . $r['currency']
                         . ' (' . $this->fmt($balAed) . ' AED)';
            }
        }

        // ── BTC ───────────────────────────────────────────────
        $btcHoldings = $this->btcModel->all($uid);
        $lines[]     = '';
        $lines[]     = '## BTC HOLDINGS (' . count($btcHoldings) . ')';
        if (empty($btcHoldings)) {
            $lines[] = '  (nenhum cadastrado)';
        } else {
            foreach ($btcHoldings as $h) {
                $lines[] = '  - ' . number_format((float)($h['amount_btc'] ?? 0), 8) . ' BTC'
                         . ' | Comprado a $' . $this->fmt((float)($h['buy_price_usd'] ?? 0))
                         . ' | Data: ' . ($h['purchase_date'] ?? '')
                         . (!empty($h['notes']) ? ' | ' . $h['notes'] : '');
            }
            $lines[] = '  Total: ' . number_format($btcQty, 8) . ' BTC'
                     . ' = $' . $this->fmt($btcUsd)
                     . ' = ' . $this->fmt($btcAed) . ' AED';
        }

        // ── Ativos patrimoniais ───────────────────────────────
        $assets  = $this->assetModel->active($uid);
        $lines[] = '';
        $lines[] = '## ATIVOS PATRIMONIAIS (' . count($assets) . ')';
        if (empty($assets)) {
            $lines[] = '  (nenhum cadastrado)';
        } else {
            foreach ($assets as $a) {
                $valAed  = $this->projService->toAed((float)$a['value'], $a['currency']);
                $lines[] = '  - ' . $a['name']
                         . ' | Tipo: ' . ($a['asset_type'] ?? '')
                         . ' | Valor: ' . $this->fmt((float)$a['value']) . ' ' . $a['currency']
                         . ' (' . $this->fmt($valAed) . ' AED)';
            }
        }

        $lines[] = '';
        $lines[] = '═══════════════════════════════════════════════════════';

        return implode("\n", $lines);
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    private function fmt(float $v): string
    {
        return number_format($v, 2, ',', '.');
    }

    private function catLabel(string $key): string
    {
        $map = [
            'housing'        => 'Moradia',
            'food'           => 'Alimentação',
            'transport'      => 'Transporte',
            'health'         => 'Saúde',
            'education'      => 'Educação',
            'leisure'        => 'Lazer',
            'clothing'       => 'Vestuário',
            'utilities'      => 'Utilidades',
            'insurance'      => 'Seguros',
            'credit_card'    => 'Cartão de Crédito',
            'family_support' => 'Suporte Familiar',
            'other'          => 'Outros',
        ];
        return $map[$key] ?? $key;
    }
}
