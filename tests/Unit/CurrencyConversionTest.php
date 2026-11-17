<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

require_once ROOT_PATH . '/services/ExchangeRateService.php';

/** Base do app é AED: tudo é guardado em AED e convertido só para exibir. */
final class CurrencyConversionTest extends TestCase
{
    private const RATE = [
        'usd_to_aed' => 3.6725, 'brl_to_aed' => 0.70, 'inr_to_aed' => 0.044,
        'eur_to_aed' => 4.00, 'gbp_to_aed' => 4.70,
    ];

    private ExchangeRateService $fx;

    protected function setUp(): void
    {
        $this->fx = new ExchangeRateService();
    }

    public function testAedIsIdentityBothWays(): void
    {
        self::assertSame(150.0, $this->fx->toAed(150.0, 'AED', self::RATE));
        self::assertSame(150.0, $this->fx->fromAed(150.0, 'AED', self::RATE));
    }

    public static function currencies(): array
    {
        return [['USD', 100.0, 367.25], ['BRL', 100.0, 70.0], ['EUR', 10.0, 40.0], ['GBP', 10.0, 47.0], ['INR', 1000.0, 44.0]];
    }

    #[DataProvider('currencies')]
    public function testToAedUsesTheRate(string $cur, float $amount, float $aed): void
    {
        self::assertEqualsWithDelta($aed, $this->fx->toAed($amount, $cur, self::RATE), 0.0001);
    }

    #[DataProvider('currencies')]
    public function testFromAedIsTheInverse(string $cur, float $amount, float $aed): void
    {
        self::assertEqualsWithDelta($amount, $this->fx->fromAed($aed, $cur, self::RATE), 0.0001);
    }

    #[DataProvider('currencies')]
    public function testRoundTripKeepsTheValue(string $cur, float $amount, float $aed): void
    {
        $back = $this->fx->fromAed($this->fx->toAed($amount, $cur, self::RATE), $cur, self::RATE);
        self::assertEqualsWithDelta($amount, $back, 0.0001);
    }

    /**
     * Sem cotação salva (tabela vazia, API fora), o app recebe um array de
     * cotações vazio. Converter não pode zerar o valor: usa a cotação de
     * reserva, como fromAed já faz.
     */
    #[DataProvider('currencies')]
    public function testMissingRateFallsBackInsteadOfZeroing(string $cur, float $amount, float $aed): void
    {
        $aed = $this->fx->toAed($amount, $cur, []);
        self::assertGreaterThan(0.0, $aed);
        self::assertEqualsWithDelta($amount, $this->fx->fromAed($aed, $cur, []), 0.0001, 'ida e volta com a cotação de reserva');
    }
}
