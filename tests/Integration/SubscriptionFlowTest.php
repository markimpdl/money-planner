<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/Billing/SubscriptionService.php';

/**
 * Fluxos de assinatura com o gateway simulado e o banco local (.env).
 * Cada teste usa um usuário próprio, apagado no fim (cascata limpa
 * assinaturas e cobranças).
 */
final class SubscriptionFlowTest extends TestCase
{
    private PDO $pdo;
    private int $uid;
    private SubscriptionService $svc;
    private WebhookProcessor $proc;

    protected function setUp(): void
    {
        try {
            $this->pdo = db();
            $this->pdo->query('SELECT 1 FROM subscriptions LIMIT 1');
        } catch (Throwable $e) {
            self::markTestSkipped('Banco local indisponível: ' . $e->getMessage());
        }
        $this->pdo->prepare(
            "INSERT INTO users (name, email, password_hash, preferred_language, preferred_display_currency, active, created_at, updated_at)
             VALUES ('Teste PHPUnit', ?, 'x', 'pt', 'AED', 1, NOW(), NOW())"
        )->execute(['phpunit+' . bin2hex(random_bytes(4)) . '@local.test']);
        $this->uid  = (int)$this->pdo->lastInsertId();
        $this->svc  = new SubscriptionService(new MockAsaasGateway());
        $this->proc = new WebhookProcessor();
    }

    protected function tearDown(): void
    {
        if (isset($this->uid)) {
            $this->pdo->prepare("DELETE FROM asaas_webhook_events WHERE event_id LIKE 'evt_phpunit_%'")->execute();
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$this->uid]);
        }
    }

    private function user(): array
    {
        return $this->pdo->query("SELECT plan_id, plan_status, country FROM users WHERE id = {$this->uid}")->fetch();
    }

    private function sub(): array
    {
        return $this->pdo->query("SELECT * FROM subscriptions WHERE user_id = {$this->uid} ORDER BY id DESC LIMIT 1")->fetch();
    }

    private function payments(): array
    {
        return $this->pdo->query("SELECT asaas_payment_id, status FROM payments WHERE user_id = {$this->uid} ORDER BY id")->fetchAll();
    }

    private function brPix(): array
    {
        [$d, $e] = $this->svc->validate(['name' => 'Bia', 'email' => 'bia@ex.com', 'residence' => 'BR', 'cpf' => '529.982.247-25', 'billing_type' => 'PIX']);
        self::assertSame([], $e);
        return $d;
    }

    public function testPixAutomaticFirstPaymentActivatesPremium(): void
    {
        $s = $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');
        self::assertSame('pending', $s['status']);
        self::assertStringStartsWith('pixauth_mock_', (string)$s['pix_authorization_id']);
        self::assertStringStartsWith(Payment::PLACEHOLDER_PREFIX, $this->payments()[0]['asaas_payment_id']);

        $this->svc->simulatePixReceived($this->uid);

        self::assertSame(2, (int)$this->user()['plan_id']);
        $sub = $this->sub();
        self::assertSame('active', $sub['status']);
        self::assertSame(SubscriptionService::nextMonth(date('Y-m-d')), $sub['next_due_date']);
        $pays = $this->payments();
        self::assertCount(1, $pays, 'a linha provisória vira a cobrança real');
        self::assertSame('RECEIVED', $pays[0]['status']);
    }

    public function testRenewalIsAutomaticDebitWithoutQr(): void
    {
        $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');
        $this->svc->simulatePixReceived($this->uid);
        $sub = $this->sub();

        $result = $this->proc->handle(['id' => 'evt_phpunit_' . uniqid(), 'event' => 'PAYMENT_CREATED', 'payment' => [
            'id' => 'pay_phpunit_' . uniqid(), 'customer' => $sub['asaas_customer_id'], 'subscription' => $sub['asaas_subscription_id'],
            'billingType' => 'PIX', 'value' => 19.9, 'status' => 'PENDING', 'dueDate' => $sub['next_due_date'],
        ]]);

        self::assertSame('processed', $result);
        self::assertNotEmpty($this->svc->openPayment($this->uid, $this->sub())['automatic']);
    }

    public function testRefusedAuthorizationWithoutPaymentFails(): void
    {
        $s = $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');
        $this->proc->handle(['id' => 'evt_phpunit_' . uniqid(), 'event' => 'PIX_AUTOMATIC_RECURRING_AUTHORIZATION_REFUSED',
            'authorization' => ['id' => $s['pix_authorization_id'], 'status' => 'REFUSED']]);

        self::assertSame('failed', $this->sub()['status']);
        self::assertSame(1, (int)$this->user()['plan_id']);
    }

    public function testNewPixCancelsPendingOneAndReusesCustomer(): void
    {
        $first  = $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');
        $second = $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');

        $status = $this->pdo->query('SELECT status FROM subscriptions WHERE id = ' . (int)$first['id'])->fetchColumn();
        self::assertSame('failed', $status);
        self::assertSame('pending', $second['status']);
        self::assertSame($first['asaas_customer_id'], $second['asaas_customer_id']);
    }

    public function testAbroadCardSubscribesWithoutCpf(): void
    {
        [$d, $e] = $this->svc->validate(['name' => 'Bia', 'email' => 'bia@ex.com', 'residence' => 'abroad', 'country' => 'AE',
            'billing_type' => 'CREDIT_CARD', 'cc_number' => '4111111111111111', 'cc_name' => 'BIA', 'cc_exp' => '12/' . ((int)date('y') + 2),
            'cc_cvv' => '123', 'cc_cep' => '', 'cc_addr_number' => '', 'cc_phone' => '+971501234567']);
        self::assertSame([], $e);

        $s = $this->svc->subscribe($this->uid, $d, '127.0.0.1');

        self::assertSame('active', $s['status']);
        self::assertSame(1, (int)$s['foreign_customer']);
        self::assertNull($s['cpf_cnpj']);
        self::assertSame('AE', $this->user()['country']);
        self::assertSame(2, (int)$this->user()['plan_id']);
    }

    public function testProcessingErrorIsStoredNotThrown(): void
    {
        $this->svc->subscribe($this->uid, $this->brPix(), '127.0.0.1');
        $this->svc->simulatePixReceived($this->uid);
        $sub = $this->sub();
        $id  = 'evt_phpunit_err_' . uniqid();

        // Id de cobrança maior que a coluna: o banco recusa a gravação.
        $result = $this->proc->handle(['id' => $id, 'event' => 'PAYMENT_RECEIVED', 'payment' => [
            'id' => str_repeat('x', 200), 'customer' => $sub['asaas_customer_id'], 'subscription' => $sub['asaas_subscription_id'],
            'billingType' => 'PIX', 'value' => 1, 'status' => 'RECEIVED', 'dueDate' => date('Y-m-d'),
        ]]);

        self::assertSame('failed', $result);
        $row = $this->pdo->query("SELECT processed_at, error FROM asaas_webhook_events WHERE event_id = '{$id}'")->fetch();
        self::assertNull($row['processed_at']);
        self::assertNotEmpty($row['error']);
    }
}
