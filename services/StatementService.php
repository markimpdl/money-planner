<?php
// =============================================================
// Money Planner v2 — StatementService
// Computes the financial statement for a selected month.
// All internal calculations use AED; display currency is
// applied at the end (display-only, original data untouched).
// =============================================================

require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';

class StatementService
{
    private Income              $incomeModel;
    private Expense             $expenseModel;
    private ExchangeRateService $rateService;
    private array               $rate;

    public function __construct()
    {
        $this->incomeModel  = new Income();
        $this->expenseModel = new Expense();
        $this->rateService  = new ExchangeRateService();
        $this->rate         = $this->rateService->getOrFetch() ?: [];
    }

    // ----------------------------------------------------------
    // Public API
    // ----------------------------------------------------------

    /**
     * Saldo acumulado em AED de todos os meses estritamente anteriores a
     * $year/$month (receitas − despesas, sem budgets, reservas ou ativos).
     * É o "saldo anterior" usado pelo extrato e pela projeção.
     */
    public function openingBalanceAed(int $userId, int $year, int $month): float
    {
        $monthStart = sprintf('%04d-%02d-01', $year, $month);

        return round($this->computeOpeningBalance(
            $this->incomeModel->forProjection($userId),
            $this->expenseModel->forProjection($userId),
            $monthStart
        ), 2);
    }

    /**
     * Returns the full statement for a given user / year / month.
     *
     * Result shape:
     *   opening_balance  float   (in display currency)
     *   total_in         float
     *   total_out        float
     *   closing_balance  float
     *   display_currency string
     *   rate_date        string|null
     *   movements        array   (see buildMovement())
     */
    public function getStatement(int $userId, int $year, int $month, string $displayCurrency): array
    {
        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $monthEnd   = date('Y-m-t', strtotime($monthStart));

        $allIncomes  = $this->incomeModel->forProjection($userId);
        $allExpenses = $this->expenseModel->forProjection($userId);

        // ── Opening balance (AED) ────────────────────────────
        $openingAed = $this->computeOpeningBalance($allIncomes, $allExpenses, $monthStart);

        // ── Movements of selected month (AED) ────────────────
        $movements = [];

        foreach ($allIncomes as $inc) {
            $occ = $this->occurrencesInMonth($inc, $monthStart, $monthEnd);
            if ($occ < 1) {
                continue;
            }
            $amountAed = $occ * $this->rateService->toAed(
                (float)$inc['amount'], $inc['currency'], $this->rate
            );
            $movements[] = $this->buildMovement(
                effectiveDate : $this->effectiveDate($inc, $year, $month),
                direction     : 'in',
                type          : 'income',
                description   : $inc['description'],
                category      : null,
                currency      : $inc['currency'],
                amountOrig    : (float)$inc['amount'] * $occ,
                amountAed     : $amountAed,
                auto          : (bool)$inc['auto_generated'],
                occurrences   : $occ,
            ) + ['person' => $inc['person_name'] ?? null, 'person_id' => isset($inc['person_id']) ? (int)$inc['person_id'] : null, 'source' => $inc['source'] ?? 'manual'];
        }

        foreach ($allExpenses as $exp) {
            $occ = $this->occurrencesInMonth($exp, $monthStart, $monthEnd);
            if ($occ < 1) {
                continue;
            }
            $amountAed = $occ * $this->rateService->toAed(
                (float)$exp['amount'], $exp['currency'], $this->rate
            );
            $movements[] = $this->buildMovement(
                effectiveDate : $this->effectiveDate($exp, $year, $month),
                direction     : 'out',
                type          : 'expense',
                description   : $exp['description'],
                category      : $exp['category'] ?? null,
                currency      : $exp['currency'],
                amountOrig    : (float)$exp['amount'] * $occ,
                amountAed     : $amountAed,
                auto          : (bool)$exp['auto_generated'],
                occurrences   : $occ,
            ) + ['person' => $exp['person_name'] ?? null, 'person_id' => isset($exp['person_id']) ? (int)$exp['person_id'] : null, 'source' => $exp['source'] ?? 'manual'];
        }

        // Sort chronologically
        usort($movements, fn($a, $b) => strcmp($a['date'], $b['date']));

        // ── Running balance (AED) ────────────────────────────
        $totalInAed  = 0.0;
        $totalOutAed = 0.0;
        $balance     = $openingAed;

        foreach ($movements as &$m) {
            if ($m['direction'] === 'in') {
                $totalInAed += $m['amount_aed'];
                $balance    += $m['amount_aed'];
            } else {
                $totalOutAed += $m['amount_aed'];
                $balance     -= $m['amount_aed'];
            }
            $m['running_balance_aed'] = round($balance, 2);
        }
        unset($m);

        $closingAed = $openingAed + $totalInAed - $totalOutAed;

        // ── Convert to display currency (display only) ───────
        if ($displayCurrency !== 'AED') {
            $cvt = fn(float $v): float => round(
                $this->rateService->fromAed($v, $displayCurrency, $this->rate), 2
            );
            $openingDisplay = $cvt($openingAed);
            $totalIn        = $cvt($totalInAed);
            $totalOut       = $cvt($totalOutAed);
            $closingDisplay = $cvt($closingAed);

            foreach ($movements as &$m) {
                $m['amount_display']          = $cvt($m['amount_aed']);
                $m['running_balance_display'] = $cvt($m['running_balance_aed']);
            }
            unset($m);
        } else {
            $openingDisplay = round($openingAed, 2);
            $totalIn        = round($totalInAed, 2);
            $totalOut       = round($totalOutAed, 2);
            $closingDisplay = round($closingAed, 2);

            foreach ($movements as &$m) {
                $m['amount_display']          = round($m['amount_aed'], 2);
                $m['running_balance_display'] = round($m['running_balance_aed'], 2);
            }
            unset($m);
        }

        return [
            'opening_balance'  => $openingDisplay,
            'total_in'         => $totalIn,
            'total_out'        => $totalOut,
            'closing_balance'  => $closingDisplay,
            'display_currency' => $displayCurrency,
            'rate_date'        => $this->rate['rate_date'] ?? null,
            'movements'        => $movements,
        ];
    }

    // ----------------------------------------------------------
    // Private helpers
    // ----------------------------------------------------------

    /**
     * Builds a normalized movement row.
     */
    private function buildMovement(
        string  $effectiveDate,
        string  $direction,
        string  $type,
        string  $description,
        ?string $category,
        string  $currency,
        float   $amountOrig,
        float   $amountAed,
        bool    $auto,
        int     $occurrences,
    ): array {
        return [
            'date'        => $effectiveDate,
            'direction'   => $direction,   // 'in' | 'out'
            'type'        => $type,        // 'income' | 'expense'
            'description' => $description,
            'category'    => $category,
            'currency'    => $currency,
            'amount_orig' => round($amountOrig, 2),
            'amount_aed'  => round($amountAed, 2),
            'auto'        => $auto,
            'occurrences' => $occurrences,
            // display fields filled later
            'amount_display'          => 0.0,
            'running_balance_display' => 0.0,
        ];
    }

    /**
     * Computes the running balance in AED for all months strictly
     * before $monthStart, iterating month by month from the earliest
     * record. Safe for any dataset size typical of a personal finance app.
     */
    private function computeOpeningBalance(array $incomes, array $expenses, string $monthStart): float
    {
        // Find earliest start_date across all records
        $all       = array_merge($incomes, $expenses);
        $earliest  = $monthStart;

        foreach ($all as $entry) {
            if ($entry['start_date'] < $earliest) {
                $earliest = $entry['start_date'];
            }
        }

        // No records before selected month
        if ($earliest >= $monthStart) {
            return 0.0;
        }

        $balance      = 0.0;
        $date         = new DateTime(substr($earliest, 0, 7) . '-01');
        $selectedDate = new DateTime($monthStart);

        while ($date < $selectedDate) {
            $mStart = $date->format('Y-m-01');
            $mEnd   = $date->format('Y-m-t');

            foreach ($incomes as $inc) {
                $occ = $this->occurrencesInMonth($inc, $mStart, $mEnd);
                if ($occ > 0) {
                    $balance += $occ * $this->rateService->toAed(
                        (float)$inc['amount'], $inc['currency'], $this->rate
                    );
                }
            }

            foreach ($expenses as $exp) {
                $occ = $this->occurrencesInMonth($exp, $mStart, $mEnd);
                if ($occ > 0) {
                    $balance -= $occ * $this->rateService->toAed(
                        (float)$exp['amount'], $exp['currency'], $this->rate
                    );
                }
            }

            $date->modify('+1 month');
        }

        return $balance;
    }

    /**
     * Returns the effective date of an entry in the context of the
     * selected month. For unique entries: start_date. For recurring:
     * day of start_date applied to the selected year/month (capped at
     * last day of month to handle e.g. Jan 31 → Feb 28).
     */
    private function effectiveDate(array $entry, int $year, int $month): string
    {
        if ($entry['entry_type'] === 'unique') {
            return $entry['start_date'];
        }

        $day     = (int)date('d', strtotime($entry['start_date']));
        $lastDay = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
        $day     = min($day, $lastDay);

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /**
     * Returns how many times an entry occurs in [monthStart, monthEnd].
     * Mirrors the logic in ProjectionService::occurrencesInMonth().
     */
    private function occurrencesInMonth(array $entry, string $monthStart, string $monthEnd): int
    {
        $startDate = $entry['start_date'];
        $endDate   = $entry['end_date'] ?: null;

        if ($entry['entry_type'] === 'unique') {
            return ($startDate >= $monthStart && $startDate <= $monthEnd) ? 1 : 0;
        }

        if ($startDate > $monthEnd) {
            return 0;
        }
        if ($endDate !== null && $endDate < $monthStart) {
            return 0;
        }

        $interval = max(1, (int)($entry['recurrence_interval'] ?? 1));
        $unit     = $entry['recurrence_unit'] ?? 'month';

        if ($unit === 'month') {
            $startDT    = new DateTime($startDate);
            $monthDT    = new DateTime($monthStart);
            $diffMonths = ((int)$monthDT->format('Y') - (int)$startDT->format('Y')) * 12
                        + ((int)$monthDT->format('n')  - (int)$startDT->format('n'));

            if ($diffMonths < 0 || $diffMonths % $interval !== 0) {
                return 0;
            }
            return 1;
        }

        // Weekly
        $current      = new DateTime($startDate);
        $monthStartDT = new DateTime($monthStart);
        $monthEndDT   = new DateTime($monthEnd);
        $endDT        = $endDate ? new DateTime($endDate) : null;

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
