<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/Billing/SubscriptionService.php';

final class BillingValidationTest extends TestCase
{
    private function card(array $over = []): array
    {
        return $over + [
            'cc_number' => '4111 1111 1111 1111', 'cc_name' => 'BIA TESTE',
            'cc_exp' => '12/' . ((int)date('y') + 2), 'cc_cvv' => '123',
            'cc_cep' => '', 'cc_addr_number' => '', 'cc_phone' => '+971 50 123 4567',
        ];
    }

    private function validate(array $in): array
    {
        return (new SubscriptionService(new MockAsaasGateway()))->validate($in + ['name' => 'Bia Teste', 'email' => 'bia@ex.com']);
    }

    public function testCpfAndLuhn(): void
    {
        self::assertTrue(SubscriptionService::validCpf('52998224725'));
        self::assertFalse(SubscriptionService::validCpf('11111111111'));
        self::assertFalse(SubscriptionService::validCpf('52998224724'));
        self::assertTrue(SubscriptionService::luhn('4111111111111111'));
        self::assertFalse(SubscriptionService::luhn('4111111111111112'));
    }

    public function testNextMonthClampsToEndOfMonth(): void
    {
        self::assertSame('2027-02-28', SubscriptionService::nextMonth('2027-01-31'));
        self::assertSame('2026-12-17', SubscriptionService::nextMonth('2026-11-17'));
    }

    public function testCountries(): void
    {
        self::assertTrue(Countries::isValid('AE'));
        self::assertFalse(Countries::isValid('XX'));
        self::assertArrayNotHasKey('BR', Countries::abroad('pt'));
    }

    public function testBrazilPixNeedsValidCpf(): void
    {
        [$d, $e] = $this->validate(['residence' => 'BR', 'cpf' => '529.982.247-25', 'billing_type' => 'PIX']);
        self::assertSame([], $e);
        self::assertSame('BR', $d['country']);

        [, $e] = $this->validate(['residence' => 'BR', 'cpf' => '123', 'billing_type' => 'PIX']);
        self::assertArrayHasKey('cpf', $e);
    }

    public function testBrazilCardNeedsCpfCepAndAddressNumber(): void
    {
        [, $e] = $this->validate(['residence' => 'BR', 'cpf' => '', 'billing_type' => 'CREDIT_CARD'] + $this->card());
        self::assertArrayHasKey('cpf', $e);
        self::assertArrayHasKey('cc_cep', $e);
        self::assertArrayHasKey('cc_addr_number', $e);
    }

    public function testAbroadCardWithoutCpfOrPostalCode(): void
    {
        [$d, $e] = $this->validate(['residence' => 'abroad', 'country' => 'AE', 'billing_type' => 'CREDIT_CARD'] + $this->card());
        self::assertSame([], $e);
        self::assertNull($d['cpf']);
        self::assertTrue($d['abroad']);
    }

    public function testAbroadRejectsPixAndBrazilAsCountry(): void
    {
        [, $e] = $this->validate(['residence' => 'abroad', 'country' => 'AE', 'billing_type' => 'PIX']);
        self::assertArrayHasKey('billing_type', $e);

        [, $e] = $this->validate(['residence' => 'abroad', 'country' => 'BR', 'billing_type' => 'CREDIT_CARD'] + $this->card());
        self::assertArrayHasKey('country', $e);
    }
}
