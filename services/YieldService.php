<?php
// =============================================================
// Money Planner v2 — YieldService
//
// Calculates estimated yield for a reserve using compound interest.
//
// Rules:
//   - Yield is estimated only — never modifies real balances
//   - Compound cycle = 1 calendar month
//   - Deposits in month M start yielding in month M+1
//   - Withdrawals in month M reduce base from M+1 onwards
//   - Movements before yield_start_date are used to derive opening balance
//   - Result is in the same currency as the reserve (no conversion)
// =============================================================

require_once ROOT_PATH . '/services/FinancialIndexService.php';

class YieldService
{
    private FinancialIndexService $indexService;

    public function __construct()
    {
        $this->indexService = new FinancialIndexService();
    }

    // ----------------------------------------------------------
    // Public interface
    // ----------------------------------------------------------

    /**
     * Calculate estimated yield for a reserve up to today.
     *
     * @param array $reserve   Reserve row from DB (with yield_ fields)
     * @param array $movements All movements for this reserve (any order — will be sorted)
     * @return array {
     *   principal:        float  (actual reserve balance — unchanged)
     *   estimated_yield:  float  (estimated yield earned since start_date)
     *   projected_total:  float  (principal + estimated_yield)
     *   monthly_rate:     float  (decimal, e.g. 0.0087 = 0.87%/month)
     *   annual_rate_pct:  float  (display annual rate, e.g. 10.9)
     *   yield_type:       string
     * }
     */
    public function calculate(array $reserve, array $movements): array
    {
        $principal = (float)$reserve['balance'];
        $base      = [
            'principal'       => $principal,
            'estimated_yield' => 0.0,
            'projected_total' => $principal,
            'monthly_rate'    => 0.0,
            'annual_rate_pct' => 0.0,
            'yield_type'      => $reserve['yield_type'] ?? '',
        ];

        if (empty($reserve['yield_enabled'])) {
            return $base;
        }

        $indexes     = $this->indexService->getLatest();
        $monthlyRate = $this->getMonthlyRate($reserve, $indexes);

        if ($monthlyRate <= 0) {
            return $base;
        }

        // Annual rate for display: (1 + monthly)^12 - 1
        $annualRatePct = (pow(1 + $monthlyRate, 12) - 1) * 100;

        // Determine yield start date (first day of its month)
        $startDateStr = !empty($reserve['yield_start_date'])
            ? $reserve['yield_start_date']
            : date('Y-m-d', strtotime($reserve['created_at'] ?? 'today'));

        $startDate = new DateTime($startDateStr);
        $startDate->modify('first day of this month');

        $today = new DateTime('today');

        if ($startDate > $today) {
            return array_merge($base, [
                'monthly_rate'    => $monthlyRate,
                'annual_rate_pct' => round($annualRatePct, 4),
            ]);
        }

        // Sort movements ascending by date
        $sorted = $movements;
        usort($sorted, fn($a, $b) => strcmp($a['movement_date'], $b['movement_date']));

        // Group movements by year-month
        $movsByMonth = [];
        foreach ($sorted as $mov) {
            $ym = date('Y-m', strtotime($mov['movement_date']));
            $movsByMonth[$ym][] = $mov;
        }

        // Compute balance at start_date by replaying movements before start
        $startYm    = $startDate->format('Y-m');
        $yieldBase  = (float)$reserve['original_balance'];

        foreach ($sorted as $mov) {
            $movYm = date('Y-m', strtotime($mov['movement_date']));
            if ($movYm >= $startYm) {
                break;
            }
            if ($mov['type'] === 'deposit') {
                $yieldBase += (float)$mov['amount'];
            } else {
                $yieldBase = max(0.0, $yieldBase - (float)$mov['amount']);
            }
        }

        // Compound yield month by month
        $totalYield  = 0.0;
        $cursor      = clone $startDate;
        $todayYm     = $today->format('Y-m');

        while ($cursor->format('Y-m') <= $todayYm) {
            $ym = $cursor->format('Y-m');

            // Yield on opening balance
            $cycleYield  = $yieldBase * $monthlyRate;
            $totalYield += $cycleYield;
            $yieldBase  += $cycleYield;

            // Apply movements (affect the NEXT cycle's base)
            foreach ($movsByMonth[$ym] ?? [] as $mov) {
                if ($mov['type'] === 'deposit') {
                    $yieldBase += (float)$mov['amount'];
                } else {
                    $yieldBase = max(0.0, $yieldBase - (float)$mov['amount']);
                }
            }

            $cursor->modify('+1 month');
        }

        $estimatedYield = round(max(0.0, $totalYield), 2);

        return [
            'principal'       => $principal,
            'estimated_yield' => $estimatedYield,
            'projected_total' => round($principal + $estimatedYield, 2),
            'monthly_rate'    => $monthlyRate,
            'annual_rate_pct' => round($annualRatePct, 4),
            'yield_type'      => $reserve['yield_type'] ?? '',
        ];
    }

    // ----------------------------------------------------------
    // Private helpers
    // ----------------------------------------------------------

    /**
     * Returns monthly rate as a decimal (e.g., 0.0087 for 0.87%/month).
     */
    private function getMonthlyRate(array $reserve, array $indexes): float
    {
        $type      = $reserve['yield_type']       ?? 'fixed';
        $rateValue = (float)($reserve['yield_rate_value'] ?? 0);
        $frequency = $reserve['yield_frequency']  ?? 'monthly';

        if ($rateValue <= 0) {
            return 0.0;
        }

        switch ($type) {
            case 'fixed':
                if ($frequency === 'monthly') {
                    // User entered monthly %, use directly
                    return $rateValue / 100;
                }
                // Annual → effective monthly: (1 + annual/100)^(1/12) - 1
                return pow(1 + $rateValue / 100, 1 / 12) - 1;

            case 'cdi':
                // rateValue = percentage of CDI (e.g., 110 = 110% of CDI)
                $cdiAnnual = (float)($indexes['CDI'] ?? 10.40);
                $effective = $cdiAnnual * ($rateValue / 100);
                return pow(1 + $effective / 100, 1 / 12) - 1;

            case 'selic':
                $selicAnnual = (float)($indexes['SELIC'] ?? 10.50);
                $effective   = $selicAnnual * ($rateValue / 100);
                return pow(1 + $effective / 100, 1 / 12) - 1;

            case 'ipca_plus':
                // rateValue = additional spread over IPCA (e.g., 6 = IPCA + 6%)
                $ipcaAnnual = (float)($indexes['IPCA'] ?? 4.83);
                $effective  = $ipcaAnnual + $rateValue;
                return pow(1 + $effective / 100, 1 / 12) - 1;

            default:
                return 0.0;
        }
    }
}
