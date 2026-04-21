<?php
// =============================================================
// Money Planner v2 — AccumulatedBalanceService
// Calcula o saldo acumulado do usuário até HOJE (fiat only).
// Soma todas as receitas − despesas com start_date/recurrence
// efetiva <= data corrente, convertido em AED.
// Não inclui reservas, crypto ou ativos patrimoniais.
// =============================================================

require_once ROOT_PATH . '/services/StatementService.php';

class AccumulatedBalanceService
{
    private StatementService $statementService;

    public function __construct()
    {
        $this->statementService = new StatementService();
    }

    /**
     * Retorna o saldo acumulado em AED até a data corrente (inclusive).
     *
     * Reutiliza a lógica canônica do StatementService:
     *   opening_balance_do_mês_atual (AED)
     *   + movimentos do mês atual cujo effective_date <= hoje
     */
    public function calculateAed(int $userId, ?string $today = null): float
    {
        $today ??= date('Y-m-d');
        $year  = (int)substr($today, 0, 4);
        $month = (int)substr($today, 5, 2);

        $stmt = $this->statementService->getStatement($userId, $year, $month, 'AED');

        $balance = (float)$stmt['opening_balance'];

        foreach ($stmt['movements'] as $mv) {
            if ($mv['date'] > $today) {
                continue;
            }
            $balance += ($mv['direction'] === 'in')
                ? (float)$mv['amount_aed']
                : -(float)$mv['amount_aed'];
        }

        return round($balance, 2);
    }
}
