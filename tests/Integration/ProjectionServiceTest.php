<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/AccumulatedBalanceService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Budget.php';

/**
 * Projeção mês a mês a partir do mês corrente. Tudo em AED para o
 * resultado não depender de cotação.
 */
final class ProjectionServiceTest extends TestCase
{
    private PDO $pdo;
    private int $uid;

    protected function setUp(): void
    {
        try {
            $this->pdo = db();
            $this->pdo->query('SELECT 1 FROM incomes LIMIT 1');
        } catch (Throwable $e) {
            self::markTestSkipped('Banco local indisponível: ' . $e->getMessage());
        }
        $this->pdo->prepare(
            "INSERT INTO users (name, email, password_hash, preferred_language, preferred_display_currency, active, created_at, updated_at)
             VALUES ('Projeção PHPUnit', ?, 'x', 'pt', 'AED', 1, NOW(), NOW())"
        )->execute(['phpunit+proj' . bin2hex(random_bytes(4)) . '@local.test']);
        $this->uid = (int)$this->pdo->lastInsertId();
    }

    protected function tearDown(): void
    {
        if (isset($this->uid)) {
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$this->uid]);
        }
    }

    /** Dia 10 do mês corrente + $n meses. */
    private function month(int $n): string
    {
        return (new DateTime('first day of this month'))->modify("+{$n} month")->format('Y-m-10');
    }

    private function income(float $amount, string $type = 'recurring', int $start = 0, ?int $end = null): void
    {
        (new Income())->create($this->uid, EntryValidator::normalizeIncome([
            'description' => 'Receita', 'amount' => $amount, 'currency' => 'AED', 'entry_type' => $type,
            'start_date' => $this->month($start), 'end_date' => $end === null ? '' : $this->month($end),
        ]));
    }

    private function expense(float $amount, string $category, string $type = 'recurring', int $start = 0, ?int $end = null, int $every = 1): void
    {
        (new Expense())->create($this->uid, EntryValidator::normalizeExpense([
            'description' => 'Despesa', 'amount' => $amount, 'currency' => 'AED', 'category' => $category,
            'entry_type' => $type, 'expense_nature' => 'fixed', 'recurrence_unit' => 'month', 'recurrence_interval' => $every,
            'start_date' => $this->month($start), 'end_date' => $end === null ? '' : $this->month($end),
        ]));
    }

    private function generate(int $months, float $opening = 0.0): array
    {
        return (new ProjectionService())->generate($this->uid, $months, $opening);
    }

    public function testHorizonHasOneRowPerMonthStartingThisMonth(): void
    {
        foreach ([12, 24, 36] as $n) {
            $rows = $this->generate($n);
            self::assertCount($n, $rows);
            self::assertSame(date('Y-m'), $rows[0]['month']);
        }
    }

    public function testRecurringIncomeRepeatsEveryMonth(): void
    {
        $this->income(1000);
        self::assertSame(array_fill(0, 12, 1000.0), array_column($this->generate(12), 'income'));
    }

    public function testUniqueExpenseOnlyInItsMonth(): void
    {
        $this->expense(300, 'housing', 'unique', 2);
        $expenses = array_column($this->generate(6), 'expense');
        self::assertSame([0.0, 0.0, 300.0, 0.0, 0.0, 0.0], $expenses);
    }

    public function testRecurringEveryTwoMonthsAndStopsAtEndDate(): void
    {
        $this->expense(50, 'utilities', 'recurring', 0, 5, 2);
        $expenses = array_column($this->generate(8), 'expense');
        self::assertSame([50.0, 0.0, 50.0, 0.0, 50.0, 0.0, 0.0, 0.0], $expenses);
    }

    public function testBudgetsNeverEnterTheProjection(): void
    {
        (new Budget())->create($this->uid, ['category' => 'leisure', 'amount' => 200, 'currency' => 'AED']);
        $this->expense(80, 'leisure', 'unique', 1);
        $expenses = array_column($this->generate(3), 'expense');
        self::assertSame([0.0, 80.0, 0.0], $expenses, 'só lançamentos registrados');
    }

    public function testCurrentMonthMatchesDashboardDespiteBudgets(): void
    {
        (new Budget())->create($this->uid, ['category' => 'leisure', 'amount' => 200, 'currency' => 'AED']);
        $this->income(1000);
        $this->expense(400, 'housing');

        $opening = (new StatementService())->openingBalanceAed($this->uid, (int)date('Y'), (int)date('n'));
        $rows    = $this->generate(2, $opening);

        self::assertSame((new AccumulatedBalanceService())->calculateAed($this->uid), $rows[0]['accumulated']);
        self::assertSame((new ProjectionService())->currentMonthTotals($this->uid)['expense'], $rows[0]['expense']);
        self::assertSame(400.0, $rows[1]['expense']);
    }

    public function testAccumulatedStartsFromOpeningBalance(): void
    {
        $this->income(1000);
        $this->expense(400, 'housing');
        $rows = $this->generate(3, 500.0);
        self::assertSame([600.0, 600.0, 600.0], array_column($rows, 'saldo'));
        self::assertSame([1100.0, 1700.0, 2300.0], array_column($rows, 'accumulated'));
        self::assertSame(2300.0, $rows[2]['total'], 'sem reservas, cripto ou bens, total = acumulado');
    }

    // ── Histórico mês a mês ─────────────────────────────────────

    private function entry(string $kind, float $amount, string $type, string $start): void
    {
        $data = ['description' => 'H', 'amount' => $amount, 'currency' => 'AED', 'entry_type' => $type, 'start_date' => $start, 'end_date' => ''];
        if ($kind === 'income') {
            (new Income())->create($this->uid, EntryValidator::normalizeIncome($data));
            return;
        }
        (new Expense())->create($this->uid, EntryValidator::normalizeExpense($data + [
            'category' => 'housing', 'expense_nature' => 'fixed', 'recurrence_unit' => 'month', 'recurrence_interval' => 1,
        ]));
    }

    private function history(string $today): array
    {
        return (new ProjectionService())->history($this->uid, $today);
    }

    public function testHistoryIsEmptyWithoutPastEntries(): void
    {
        self::assertSame([], $this->history('2026-03-15'));
        $this->entry('income', 100, 'unique', '2026-03-20');
        self::assertSame([], $this->history('2026-03-15'), 'só lançamento futuro não abre histórico');
    }

    public function testHistoryRunsFromFirstEntryToTodayAcrossYearsWithEmptyMonths(): void
    {
        $this->entry('expense', 40, 'unique', '2025-11-30');
        $this->entry('income', 100, 'unique', '2026-01-31');
        $rows = $this->history('2026-02-10');
        self::assertSame(['2025-11', '2025-12', '2026-01', '2026-02'], array_column($rows, 'month'));
        self::assertSame([0.0, 0.0, 100.0, 0.0], array_column($rows, 'income'));
        self::assertSame([40.0, 0.0, 0.0, 0.0], array_column($rows, 'expense'));
        self::assertSame([-40.0, 0.0, 100.0, 0.0], array_column($rows, 'saldo'));
        self::assertSame([-40.0, -40.0, 60.0, 60.0], array_column($rows, 'accumulated'));
    }

    public function testHistoryCountsCurrentMonthOnlyUntilToday(): void
    {
        $this->entry('income', 1000, 'recurring', '2026-01-05');
        $this->entry('expense', 300, 'recurring', '2026-01-20');
        $rows = $this->history('2026-03-15');
        self::assertSame([1000.0, 1000.0, 1000.0], array_column($rows, 'income'));
        self::assertSame([300.0, 300.0, 0.0], array_column($rows, 'expense'));
        self::assertSame(2400.0, $rows[2]['accumulated']);
        self::assertSame(300.0, $this->history('2026-03-20')[2]['expense'], 'o próprio dia de hoje conta');
    }

    public function testHistoryIgnoresBudgetsAndOtherUsers(): void
    {
        (new Budget())->create($this->uid, ['category' => 'leisure', 'amount' => 200, 'currency' => 'AED']);
        $this->entry('income', 500, 'unique', '2026-01-10');
        self::assertSame([0.0, 0.0], array_column($this->history('2026-02-10'), 'expense'));
        self::assertSame([], (new ProjectionService())->history(0, '2026-02-10'));
    }
}
