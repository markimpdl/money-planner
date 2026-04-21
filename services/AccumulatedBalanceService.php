<?php
// =============================================================
// Money Planner v2 — AccumulatedBalanceService
// Calcula o saldo acumulado projetado até o FIM DO MÊS atual
// (fiat only). Soma todas as receitas − despesas com start_date
// até o último dia do mês corrente, convertido em AED.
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
     * Retorna o saldo acumulado em AED projetado até o fim do mês atual.
     *
     * Reutiliza a lógica canônica do StatementService: o closing_balance
     * do mês corrente já corresponde a opening_balance + entradas −
     * saídas do mês inteiro, refletindo a mesma previsão usada pelos
     * cards mensais do dashboard.
     */
    public function calculateAed(int $userId, ?string $referenceDate = null): float
    {
        $referenceDate ??= date('Y-m-d');
        $year  = (int)substr($referenceDate, 0, 4);
        $month = (int)substr($referenceDate, 5, 2);

        $stmt = $this->statementService->getStatement($userId, $year, $month, 'AED');

        return round((float)$stmt['closing_balance'], 2);
    }
}
