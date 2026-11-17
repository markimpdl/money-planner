<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/DebtService.php';

final class DebtServiceTest extends TestCase
{
    private const DEBT = ['principal' => 1000, 'total_interest' => 200, 'installments' => 7, 'first_due_date' => '2026-09-10', 'closed_at' => null];

    public function testDueDateKeepsDayAndClampsToEndOfMonth(): void
    {
        self::assertSame('2026-02-28', DebtService::dueDate('2026-01-31', 1));
        self::assertSame('2027-02-28', DebtService::dueDate('2026-01-31', 13));
        self::assertSame('2027-01-15', DebtService::dueDate('2026-11-15', 2));
    }

    public function testScheduleSplitsTotalAndLastInstallmentAbsorbsRounding(): void
    {
        $amounts = array_column(DebtService::schedule(self::DEBT), 'amount');
        self::assertSame([171.42, 171.42, 171.42, 171.42, 171.42, 171.42, 171.48], $amounts);
        self::assertEqualsWithDelta(1200.0, array_sum($amounts), 0.001);
    }

    public function testOverdueWhenPaidLessThanDue(): void
    {
        $s = DebtService::summarize(self::DEBT, 300, '2026-11-17');
        self::assertSame('overdue', $s['status']);
        self::assertSame(900.0, $s['remaining']);
        self::assertSame(214.26, $s['overdue']);
        self::assertSame(2, $s['overdue_count']);
        self::assertSame(1, $s['paid_count']);
        self::assertSame(['n' => 2, 'due' => '2026-10-10', 'amount' => 171.42, 'remaining' => 42.84], $s['next']);
    }

    public function testOnTrackSettledClosedAndOverpaid(): void
    {
        self::assertSame('on_track', DebtService::summarize(self::DEBT, 514.26, '2026-11-17')['status']);

        $settled = DebtService::summarize(self::DEBT, 1250, '2026-11-17');
        self::assertSame('settled', $settled['status']);
        self::assertNull($settled['next']);
        self::assertSame(50.0, $settled['overpaid']);

        $closed = DebtService::summarize(['closed_at' => '2026-11-01 10:00:00'] + self::DEBT, 100, '2026-11-17');
        self::assertSame('closed', $closed['status']);
        self::assertNull($closed['next']);
    }

    public function testLedgerRunningBalance(): void
    {
        $ledger = DebtService::ledger(1200, [['amount' => 200], ['amount' => 300.5]]);
        self::assertSame([1000.0, 699.5], array_column($ledger, 'balance_after'));
    }
}
