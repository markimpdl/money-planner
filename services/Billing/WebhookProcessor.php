<?php
// =============================================================
// OrtoFin — Aplica eventos do Asaas (webhook real ou simulado)
// Único lugar que liga e desliga o Premium a partir de pagamento:
// o checkout, o "Simular Pix recebido" e o webhook passam todos aqui.
// =============================================================

require_once ROOT_PATH . '/models/Subscription.php';
require_once ROOT_PATH . '/models/Payment.php';
require_once ROOT_PATH . '/models/WebhookEvent.php';
require_once ROOT_PATH . '/models/User.php';

class WebhookProcessor
{
    public const PREMIUM_PLAN_ID = 2;
    public const FREE_PLAN_ID    = 1;
    /** Dias de tolerância depois do vencimento antes de voltar ao Grátis. */
    public const GRACE_DAYS      = 3;

    private Subscription $subscriptions;
    private Payment      $payments;
    private WebhookEvent $events;
    private User         $users;

    public function __construct()
    {
        $this->subscriptions = new Subscription();
        $this->payments      = new Payment();
        $this->events        = new WebhookEvent();
        $this->users         = new User();
    }

    /**
     * Processa um payload no formato do webhook do Asaas.
     * @return string 'processed' | 'duplicate' | 'ignored'
     */
    public function handle(array $payload): string
    {
        $event   = (string)($payload['event'] ?? '');
        $eventId = (string)($payload['id'] ?? '');
        if ($eventId === '') {
            // Versões antigas do webhook não mandam id: deriva um estável do conteúdo.
            $eventId = 'derived_' . hash('sha256', json_encode($payload));
        }

        $rowId = $this->events->claim($eventId, $event, json_encode($payload, JSON_UNESCAPED_UNICODE));
        if ($rowId === null) {
            return 'duplicate';
        }

        try {
            $result = match (true) {
                isset($payload['payment'])      => $this->onPayment($event, $payload['payment']),
                isset($payload['subscription']) => $this->onSubscription($event, $payload['subscription']),
                default                         => 'ignored',
            };
            $this->events->markProcessed($rowId);
            return $result;
        } catch (Throwable $e) {
            $this->events->markProcessed($rowId, substr($e->getMessage(), 0, 250));
            throw $e;
        }
    }

    /** Aplica um objeto payment do Asaas (também usado logo após criar a assinatura). */
    public function applyPayment(array $sub, array $p, ?string $failure = null): void
    {
        $userId = (int)$sub['user_id'];
        $status = (string)($p['status'] ?? '');
        $this->payments->upsertFromAsaas($userId, (int)$sub['id'], $p, $failure);

        if (in_array($status, Payment::PAID, true)) {
            $due     = $p['dueDate'] ?? date('Y-m-d');
            $nextDue = date('Y-m-d', strtotime('+1 month', strtotime($due)));
            $expires = date('Y-m-d 23:59:59', strtotime('+' . self::GRACE_DAYS . ' days', strtotime($nextDue)));
            $this->subscriptions->updateStatus((int)$sub['id'], 'active', $nextDue);
            $this->subscriptions->abandonPending($userId, (int)$sub['id']);
            $this->users->setPlan($userId, self::PREMIUM_PLAN_ID, 'active', $expires);
            return;
        }

        if ($status === 'OVERDUE') {
            $this->subscriptions->updateStatus((int)$sub['id'], 'overdue');
            // Mantém o Premium até plan_expires_at (tolerância); só sinaliza.
            $this->users->setPlanStatus($userId, 'unpaid');
            return;
        }

        if (in_array($status, ['REFUNDED', 'CHARGEBACK_REQUESTED', 'CHARGEBACK_DISPUTE'], true)) {
            $this->users->setPlan($userId, self::FREE_PLAN_ID, 'canceled', null);
        }
    }

    private function onPayment(string $event, array $p): string
    {
        $subId = (string)($p['subscription'] ?? '');
        $sub   = $subId !== '' ? $this->subscriptions->findByAsaasId($subId) : null;
        if (!$sub) {
            // Cobrança avulsa ou de outra integração: não é nossa.
            return 'ignored';
        }

        $failure = match ($event) {
            'PAYMENT_CREDIT_CARD_CAPTURE_REFUSED' => 'card_refused',
            'PAYMENT_REPROVED_BY_RISK_ANALYSIS'   => 'risk_refused',
            default                               => null,
        };
        if ($failure !== null && $this->payments->countPaid((int)$sub['id']) === 0) {
            // Primeira cobrança recusada: a assinatura não chegou a valer.
            $this->subscriptions->updateStatus((int)$sub['id'], 'failed');
        }
        if ($event === 'PAYMENT_DELETED') {
            $p['status'] = 'DELETED';
        }

        $this->applyPayment($sub, $p, $failure);
        return 'processed';
    }

    private function onSubscription(string $event, array $s): string
    {
        $sub = $this->subscriptions->findByAsaasId((string)($s['id'] ?? ''));
        if (!$sub) {
            return 'ignored';
        }
        if (in_array($event, ['SUBSCRIPTION_DELETED', 'SUBSCRIPTION_INACTIVATED'], true)) {
            $this->subscriptions->updateStatus((int)$sub['id'], 'canceled');
            $this->payments->closeOpen((int)$sub['id']);
            // O usuário mantém o que já pagou: o Premium vence em plan_expires_at.
            $this->users->setPlanStatus((int)$sub['user_id'], 'canceled');
        }
        return 'processed';
    }
}
