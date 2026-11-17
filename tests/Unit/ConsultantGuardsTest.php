<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

require_once ROOT_PATH . '/services/ConsultantActionService.php';
require_once ROOT_PATH . '/controllers/ConsultantController.php';

final class ConsultantGuardsTest extends TestCase
{
    public static function intents(): array
    {
        return [
            ['create-expense', 'create_expense'], ['Create_Expense', 'create_expense'],
            ['add_expense', 'create_expense'], ['expense_create', 'create_expense'],
            ['create_expenses', 'create_expense'], ['delete_assets', 'delete_asset'],
            ['remove_income', 'delete_income'], ['chat', 'chat'],
        ];
    }

    #[DataProvider('intents')]
    public function testNormalizeIntent(string $in, string $out): void
    {
        self::assertSame($out, ConsultantActionService::normalizeIntent($in));
    }

    public function testLooksLikeCreate(): void
    {
        self::assertTrue(ConsultantActionService::looksLikeCreate('Inclua uma despesa Amazon hoje de 16 aed'));
        self::assertTrue(ConsultantActionService::looksLikeCreate('gastei 30 no mercado'));
        self::assertFalse(ConsultantActionService::looksLikeCreate('como faço para adicionar uma despesa de 10?'));
        self::assertFalse(ConsultantActionService::looksLikeCreate('adiciona uma despesa'));
    }

    public static function claims(): array
    {
        return [
            ['Pronto! Cadastrei a despesa Amazon de 16 AED.', true],
            ['A despesa foi registrada com sucesso.', true],
            ["I've added the expense.", true],
            ['The expense has been recorded.', true],
            ['O Premium inclui o Orto.', false],
            ['Para cadastrar, diga "despesa X de 10 reais".', false],
            ['Seus gastos com lazer foram de 300 AED.', false],
            ['✅ Dica: monte uma reserva.', false],
            ['Despesas registradas no mês: 12.', false],
        ];
    }

    #[DataProvider('claims')]
    public function testClaimsSavedAction(string $reply, bool $expected): void
    {
        self::assertSame($expected, ConsultantController::claimsSavedAction($reply));
    }
}
