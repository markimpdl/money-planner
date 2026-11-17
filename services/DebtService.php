<?php
// =============================================================
// OrtoFin — DebtService: situação de uma dívida
// Total = principal + juros totais, dividido em parcelas mensais
// iguais (a última absorve o arredondamento). Pagamentos abatem as
// parcelas em ordem de vencimento.
// =============================================================

class DebtService
{
    private const EPS = 0.005;

    /** Data da parcela $index (0 = primeira), mantendo o dia e ajustando ao fim do mês. */
    public static function dueDate(string $firstDue, int $index): string
    {
        $base = new DateTimeImmutable($firstDue);
        $day  = (int)$base->format('j');
        $m    = (int)$base->format('n') - 1 + $index;
        $y    = (int)$base->format('Y') + intdiv($m, 12);
        $m    = $m % 12 + 1;
        $last = (int)(new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        return sprintf('%04d-%02d-%02d', $y, $m, min($day, $last));
    }

    /** Cronograma: [['n', 'due', 'amount', 'cumulative']] */
    public static function schedule(array $debt): array
    {
        $n      = max(1, (int)$debt['installments']);
        $total  = round((float)$debt['principal'] + (float)$debt['total_interest'], 2);
        $each   = floor($total / $n * 100) / 100;
        $rows   = [];
        $cum    = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $amount = $i === $n - 1 ? round($total - $cum, 2) : $each;
            $cum    = round($cum + $amount, 2);
            $rows[] = ['n' => $i + 1, 'due' => self::dueDate($debt['first_due_date'], $i), 'amount' => $amount, 'cumulative' => $cum];
        }
        return $rows;
    }

    /**
     * Situação na data $today (Y-m-d). $paid = soma dos pagamentos.
     * status: settled | closed | overdue | on_track
     */
    public static function summarize(array $debt, float $paid, ?string $today = null): array
    {
        $today    = $today ?? date('Y-m-d');
        $schedule = self::schedule($debt);
        $total    = round((float)$debt['principal'] + (float)$debt['total_interest'], 2);
        $paid     = round($paid, 2);

        $expected   = 0.0;
        $dueCount   = 0;
        $paidCount  = 0;
        $next       = null;
        foreach ($schedule as $row) {
            if ($row['due'] <= $today) {
                $expected = $row['cumulative'];
                $dueCount++;
            }
            if ($row['cumulative'] <= $paid + self::EPS) {
                $paidCount++;
            } elseif ($next === null) {
                $next = [
                    'n'         => $row['n'],
                    'due'       => $row['due'],
                    'amount'    => $row['amount'],
                    'remaining' => round($row['cumulative'] - $paid, 2),
                ];
            }
        }

        $remaining = max(0.0, round($total - $paid, 2));
        $overdue   = max(0.0, round($expected - $paid, 2));

        // Parcelas vencidas e não cobertas pelo que já foi pago.
        $overdueCount = max(0, $dueCount - $paidCount);

        if ($remaining <= self::EPS) {
            $status = 'settled';
        } elseif (!empty($debt['closed_at'])) {
            $status = 'closed';
        } elseif ($overdue > self::EPS) {
            $status = 'overdue';
        } else {
            $status = 'on_track';
        }

        return [
            'total'          => $total,
            'installment'    => $schedule[0]['amount'],
            'installments'   => count($schedule),
            'paid'           => $paid,
            'remaining'      => $remaining,
            'overpaid'       => max(0.0, round($paid - $total, 2)),
            'expected'       => $expected,
            'overdue'        => $overdue,
            'overdue_count'  => $overdueCount,
            'paid_count'     => $paidCount,
            'progress'       => $total > 0 ? min(1.0, $paid / $total) : 1.0,
            'next'           => $status === 'settled' || $status === 'closed' ? null : $next,
            'status'         => $status,
            'schedule'       => $schedule,
        ];
    }

    /** Pagamentos com o saldo devedor depois de cada um. */
    public static function ledger(float $total, array $payments): array
    {
        $balance = $total;
        $out     = [];
        foreach ($payments as $p) {
            $balance = round($balance - (float)$p['amount'], 2);
            $out[]   = $p + ['balance_after' => $balance];
        }
        return $out;
    }
}
