<?php
use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/services/Billing/SubscriptionService.php';

/**
 * Eventos do Asaas aplicados sobre uma assinatura de cartão criada no
 * gateway simulado. O Asaas entrega "pelo menos uma vez" e fora de ordem:
 * o que vale é o status já gravado, nunca só o do payload.
 */
final class WebhookProcessorTest extends TestCase
{
    private PDO $pdo;
    private int $uid;
    private WebhookProcessor $proc;
    private array $sub;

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
             VALUES ('Webhook PHPUnit', ?, 'x', 'pt', 'AED', 1, NOW(), NOW())"
        )->execute(['phpunit+wh' . bin2hex(random_bytes(4)) . '@local.test']);
        $this->uid  = (int)$this->pdo->lastInsertId();
        $this->proc = new WebhookProcessor();
    }

    protected function tearDown(): void
    {
        if (isset($this->uid)) {
            $this->pdo->exec("DELETE FROM asaas_webhook_events WHERE event_id LIKE 'evt_phpunit_%'");
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$this->uid]);
        }
    }

    /** Assinatura de cartão aprovada (Premium ativo, 1ª cobrança paga hoje). */
    private function activeCardSubscription(): array
    {
        $svc = new SubscriptionService(new MockAsaasGateway());
        [$d] = $svc->validate(['name' => 'Bia', 'email' => 'bia@ex.com', 'residence' => 'abroad', 'country' => 'AE',
            'billing_type' => 'CREDIT_CARD', 'cc_number' => '4111111111111111', 'cc_name' => 'BIA',
            'cc_exp' => '12/' . ((int)date('y') + 2), 'cc_cvv' => '123', 'cc_cep' => '', 'cc_addr_number' => '', 'cc_phone' => '+971501234567']);
        return $this->sub = $svc->subscribe($this->uid, $d, '127.0.0.1');
    }

    private function send(string $event, array $payment, ?string $eventId = null): string
    {
        return $this->proc->handle([
            'id'      => $eventId ?? 'evt_phpunit_' . bin2hex(random_bytes(6)),
            'event'   => $event,
            'payment' => $payment + [
                'customer' => $this->sub['asaas_customer_id'] ?? null, 'subscription' => $this->sub['asaas_subscription_id'] ?? null,
                'billingType' => 'CREDIT_CARD', 'value' => 19.9,
            ],
        ]);
    }

    private function user(): array
    {
        return $this->pdo->query("SELECT plan_id, plan_status, plan_expires_at FROM users WHERE id = {$this->uid}")->fetch();
    }

    private function subStatus(): string
    {
        return (string)$this->pdo->query("SELECT status FROM subscriptions WHERE user_id = {$this->uid} ORDER BY id DESC LIMIT 1")->fetchColumn();
    }

    private function paymentStatus(string $id): string
    {
        $stmt = $this->pdo->prepare('SELECT status FROM payments WHERE asaas_payment_id = ?');
        $stmt->execute([$id]);
        return (string)$stmt->fetchColumn();
    }

    public function testSameEventTwiceIsAppliedOnce(): void
    {
        $this->activeCardSubscription();
        $evt = 'evt_phpunit_dup_' . bin2hex(random_bytes(4));
        $pay = ['id' => 'pay_phpunit_' . uniqid(), 'status' => 'CONFIRMED', 'dueDate' => date('Y-m-d', strtotime('+1 month'))];

        self::assertSame('processed', $this->send('PAYMENT_CONFIRMED', $pay, $evt));
        self::assertSame('duplicate', $this->send('PAYMENT_CONFIRMED', $pay, $evt));
    }

    public function testPaidPaymentNeverGoesBackToPendingWhenEventsArriveOutOfOrder(): void
    {
        $this->activeCardSubscription();
        $id = 'pay_phpunit_' . uniqid();
        $due = date('Y-m-d', strtotime('+1 month'));
        $this->send('PAYMENT_RECEIVED', ['id' => $id, 'status' => 'RECEIVED', 'dueDate' => $due]);
        $this->send('PAYMENT_CREATED', ['id' => $id, 'status' => 'PENDING', 'dueDate' => $due]);

        self::assertSame('RECEIVED', $this->paymentStatus($id));
        self::assertSame(2, (int)$this->user()['plan_id']);
    }

    public function testOverdueKeepsPremiumDuringGraceButFlagsUnpaid(): void
    {
        $this->activeCardSubscription();
        $this->send('PAYMENT_OVERDUE', ['id' => 'pay_phpunit_' . uniqid(), 'status' => 'OVERDUE', 'dueDate' => date('Y-m-d', strtotime('+1 month'))]);

        self::assertSame('overdue', $this->subStatus());
        self::assertSame(2, (int)$this->user()['plan_id']);
        self::assertSame('unpaid', $this->user()['plan_status']);
    }

    public function testPayingTheOverdueChargeReactivates(): void
    {
        $this->activeCardSubscription();
        $id = 'pay_phpunit_' . uniqid();
        $due = date('Y-m-d', strtotime('+1 month'));
        $this->send('PAYMENT_OVERDUE', ['id' => $id, 'status' => 'OVERDUE', 'dueDate' => $due]);
        $this->send('PAYMENT_RECEIVED', ['id' => $id, 'status' => 'RECEIVED', 'dueDate' => $due]);

        self::assertSame('active', $this->subStatus());
        self::assertSame('active', $this->user()['plan_status']);
    }

    public function testRefundOfCurrentPeriodRemovesPremium(): void
    {
        $sub = $this->activeCardSubscription();
        $first = $this->pdo->query("SELECT asaas_payment_id, due_date FROM payments WHERE subscription_id = {$sub['id']}")->fetch();
        $this->send('PAYMENT_REFUNDED', ['id' => $first['asaas_payment_id'], 'status' => 'REFUNDED', 'dueDate' => $first['due_date']]);

        self::assertSame(1, (int)$this->user()['plan_id']);
    }

    public function testRefundOfAnOldMonthKeepsPremiumWhenANewerOneIsPaid(): void
    {
        $sub = $this->activeCardSubscription();
        $first = $this->pdo->query("SELECT asaas_payment_id, due_date FROM payments WHERE subscription_id = {$sub['id']}")->fetch();
        $this->send('PAYMENT_RECEIVED', ['id' => 'pay_phpunit_' . uniqid(), 'status' => 'RECEIVED', 'dueDate' => date('Y-m-d', strtotime('+1 month'))]);
        $this->send('PAYMENT_REFUNDED', ['id' => $first['asaas_payment_id'], 'status' => 'REFUNDED', 'dueDate' => $first['due_date']]);

        self::assertSame(2, (int)$this->user()['plan_id']);
    }

    public function testPartialRefundDoesNotTouchThePlan(): void
    {
        $sub = $this->activeCardSubscription();
        $first = $this->pdo->query("SELECT asaas_payment_id, due_date FROM payments WHERE subscription_id = {$sub['id']}")->fetch();
        $this->send('PAYMENT_PARTIALLY_REFUNDED', ['id' => $first['asaas_payment_id'], 'status' => 'REFUNDED', 'dueDate' => $first['due_date']]);

        self::assertSame(2, (int)$this->user()['plan_id']);
    }

    public function testChargebackOfCurrentPeriodRemovesPremium(): void
    {
        $sub = $this->activeCardSubscription();
        $first = $this->pdo->query("SELECT asaas_payment_id, due_date FROM payments WHERE subscription_id = {$sub['id']}")->fetch();
        $this->send('PAYMENT_CHARGEBACK_REQUESTED', ['id' => $first['asaas_payment_id'], 'status' => 'CHARGEBACK_REQUESTED', 'dueDate' => $first['due_date']]);

        self::assertSame(1, (int)$this->user()['plan_id']);
    }

    public function testSubscriptionDeletedKeepsWhatWasPaid(): void
    {
        $sub = $this->activeCardSubscription();
        $result = $this->proc->handle(['id' => 'evt_phpunit_' . uniqid(), 'event' => 'SUBSCRIPTION_DELETED', 'subscription' => ['id' => $sub['asaas_subscription_id']]]);

        self::assertSame('processed', $result);
        self::assertSame('canceled', $this->subStatus());
        self::assertSame(2, (int)$this->user()['plan_id'], 'Premium segue até plan_expires_at');
        self::assertSame('canceled', $this->user()['plan_status']);
    }

    public function testOrphanSubscriptionIsAdoptedByExternalReference(): void
    {
        // Assinatura que existe no Asaas mas não no banco (checkout caiu no meio).
        $result = $this->proc->handle(['id' => 'evt_phpunit_' . uniqid(), 'event' => 'PAYMENT_CONFIRMED', 'payment' => [
            'id' => 'pay_phpunit_' . uniqid(), 'customer' => 'cus_phpunit', 'subscription' => 'sub_phpunit_' . uniqid(),
            'externalReference' => 'user:' . $this->uid, 'billingType' => 'CREDIT_CARD', 'value' => 19.9,
            'status' => 'CONFIRMED', 'dueDate' => date('Y-m-d'),
        ]]);

        self::assertSame('processed', $result);
        self::assertSame('active', $this->subStatus());
        self::assertSame(2, (int)$this->user()['plan_id']);
    }

    public function testPaymentFromAnotherIntegrationIsIgnored(): void
    {
        $result = $this->proc->handle(['id' => 'evt_phpunit_' . uniqid(), 'event' => 'PAYMENT_RECEIVED', 'payment' => [
            'id' => 'pay_phpunit_' . uniqid(), 'customer' => 'cus_desconhecido', 'subscription' => 'sub_desconhecida',
            'billingType' => 'PIX', 'value' => 50, 'status' => 'RECEIVED', 'dueDate' => date('Y-m-d'),
        ]]);

        self::assertSame('ignored', $result);
        self::assertSame(1, (int)$this->user()['plan_id']);
    }

    public function testRefusedFirstCardChargeFailsTheSubscription(): void
    {
        // Assinatura recém-criada, ainda sem nenhuma cobrança paga.
        $this->pdo->prepare(
            "INSERT INTO subscriptions (user_id, plan_id, environment, asaas_customer_id, asaas_subscription_id, billing_type, status, value, currency, country, created_at, updated_at)
             VALUES (?, 2, 'mock', 'cus_phpunit', ?, 'CREDIT_CARD', 'pending', 19.9, 'BRL', 'BR', NOW(), NOW())"
        )->execute([$this->uid, $subId = 'sub_phpunit_' . uniqid()]);
        $this->sub = ['asaas_customer_id' => 'cus_phpunit', 'asaas_subscription_id' => $subId];

        $this->send('PAYMENT_CREDIT_CARD_CAPTURE_REFUSED', ['id' => $pid = 'pay_phpunit_' . uniqid(), 'status' => 'PENDING', 'dueDate' => date('Y-m-d')]);

        self::assertSame('failed', $this->subStatus());
        self::assertSame(1, (int)$this->user()['plan_id']);
        $reason = $this->pdo->prepare('SELECT failure_reason FROM payments WHERE asaas_payment_id = ?');
        $reason->execute([$pid]);
        self::assertSame('card_refused', $reason->fetchColumn());
    }

    public function testPaymentUpdatedDropsTheStoredPixQr(): void
    {
        $sub = $this->activeCardSubscription();
        $id = 'pay_phpunit_' . uniqid();
        $this->send('PAYMENT_CREATED', ['id' => $id, 'billingType' => 'PIX', 'status' => 'PENDING', 'dueDate' => date('Y-m-d', strtotime('+1 month'))]);
        (new Payment())->savePixQr((int)(new Payment())->findByAsaasId($id)['id'], null, 'payload-antigo', null);

        $this->send('PAYMENT_UPDATED', ['id' => $id, 'billingType' => 'PIX', 'status' => 'PENDING', 'value' => 29.9, 'dueDate' => date('Y-m-d', strtotime('+1 month'))]);

        self::assertNull((new Payment())->findByAsaasId($id)['pix_payload']);
    }
}
