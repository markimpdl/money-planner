<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/ProjectionService.php';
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

    public function testBudgetFillsOnlyMonthsWithoutExpenseInTheCategory(): void
    {
        (new Budget())->create($this->uid, ['category' => 'leisure', 'amount' => 200, 'currency' => 'AED']);
        $this->expense(80, 'leisure', 'unique', 1);
        $expenses = array_column($this->generate(3), 'expense');
        self::assertSame([200.0, 80.0, 200.0], $expenses, 'com despesa real no mês, o orçamento não entra');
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
}
