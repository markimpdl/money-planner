<?php
// =============================================================
// OrtoFin — Aplica eventos do Asaas (webhook real ou simulado)
// Único lugar que liga e desliga o Premium a partir de pagamento:
// o checkout, o "Simular Pix recebido" e o webhook passam todos aqui.
//
// Webhooks podem chegar repetidos e fora de ordem: as transições usam o
// status já gravado da cobrança, nunca só o do payload.
// =============================================================

require_once ROOT_PATH . '/models/Subscription.php';
require_once ROOT_PATH . '/models/Payment.php';
require_once ROOT_PATH . '/models/WebhookEvent.php';
require_once ROOT_PATH . '/models/User.php';
require_once __DIR__ . '/BillingFactory.php';

class WebhookProcessor
{
    public const PREMIUM_PLAN_ID = 2;
    public const FREE_PLAN_ID    = 1;
    /** Dias de tolerância depois do vencimento antes de voltar ao Grátis. */
    public const GRACE_DAYS      = 3;
    /** Tentativas antes de desistir de um evento (evita o Asaas pausar a fila). */
    public const MAX_ATTEMPTS    = 5;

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
     * @return string 'processed' | 'duplicate' | 'ignored' | 'gave_up'
     * @throws Throwable erro transitório: o endpoint responde 500 e o Asaas reenvia
     */
    public function handle(array $payload): string
    {
        $event   = (string)($payload['event'] ?? '');
        $eventId = (string)($payload['id'] ?? '');
        if ($eventId === '') {
            // Versões antigas do webhook não mandam id: deriva um estável do conteúdo.
            $eventId = 'derived_' . hash('sha256', json_encode($payload));
        }

        $claim = $this->events->claim($eventId, $event, json_encode($payload, JSON_UNESCAPED_UNICODE));
        if ($claim === null) {
            return 'duplicate';
        }

        try {
            $result = match (true) {
                isset($payload['payment'])      => $this->onPayment($event, $payload['payment']),
                isset($payload['subscription']) => $this->onSubscription($event, $payload['subscription']),
                default                         => 'ignored',
            };
            $this->events->markProcessed($claim['id']);
            return $result;
        } catch (Throwable $e) {
            $error = substr($e->getMessage(), 0, 250);
            if ($claim['attempts'] >= self::MAX_ATTEMPTS) {
                // Erro que não passa com reenvio: registra e libera a fila do Asaas.
                $this->events->giveUp($claim['id'], $error);
                error_log('[webhook] desistiu do evento ' . $eventId . ': ' . $error);
                return 'gave_up';
            }
            $this->events->markFailed($claim['id'], $error);
            throw $e;
        }
    }

    /** Aplica um objeto payment do Asaas (também usado logo após criar a assinatura). */
    public function applyPayment(array $sub, array $p, ?string $failure = null): void
    {
        $userId = (int)$sub['user_id'];
        $this->payments->upsertFromAsaas($userId, (int)$sub['id'], $p, $failure);

        // Status que vale é o gravado (pago nunca volta a pendente/vencido).
        $stored = $this->payments->findByAsaasId((string)$p['id']);
        $status = (string)($stored['status'] ?? ($p['status'] ?? ''));
        $due    = $stored['due_date'] ?? ($p['dueDate'] ?? date('Y-m-d'));

        if (in_array($status, Payment::PAID, true)) {
            $nextDue = date('Y-m-d', strtotime('+1 month', strtotime($due)));
            $expires = date('Y-m-d 23:59:59', strtotime('+' . self::GRACE_DAYS . ' days', strtotime($nextDue)));
            $current = $this->users->findById($userId);
            // Cobrança antiga paga depois de outra mais nova não encurta o período.
            if ($current && (int)$current['plan_id'] === self::PREMIUM_PLAN_ID
                && $current['plan_expires_at'] && strtotime($current['plan_expires_at']) > strtotime($expires)) {
                $expires = $current['plan_expires_at'];
            }
            if (in_array($sub['status'], ['pending', 'active', 'overdue'], true)) {
                $this->subscriptions->updateStatus((int)$sub['id'], 'active', $nextDue);
                $this->subscriptions->abandonPending($userId, (int)$sub['id']);
            }
            $this->users->setPlan($userId, self::PREMIUM_PLAN_ID, 'active', $expires);
            return;
        }

        if ($status === 'OVERDUE') {
            $lastPaid = $this->payments->lastPaidDue((int)$sub['id']);
            $stale    = $lastPaid !== null && $lastPaid >= $due;
            if (!$stale && in_array($sub['status'], ['active', 'overdue'], true)) {
                $this->subscriptions->updateStatus((int)$sub['id'], 'overdue');
                // Mantém o Premium até plan_expires_at (tolerância); só sinaliza.
                $this->users->setPlanStatus($userId, 'unpaid');
            }
            return;
        }

        if (in_array($status, ['REFUNDED', 'CHARGEBACK_REQUESTED', 'CHARGEBACK_DISPUTE'], true)) {
            // Só tira o Premium se a cobrança estornada era a do período atual;
            // estorno de um mês antigo não derruba quem está em dia.
            $lastPaid = $this->payments->lastPaidDue((int)$sub['id']);
            if ($lastPaid === null || $lastPaid < $due) {
                $this->users->setPlan($userId, self::FREE_PLAN_ID, 'canceled', null);
            }
        }
    }

    private function onPayment(string $event, array $p): string
    {
        if (empty($p['id'])) {
            return 'ignored';
        }
        $subId = (string)($p['subscription'] ?? '');
        $sub   = $subId !== '' ? ($this->subscriptions->findByAsaasId($subId) ?? $this->adoptOrphan($p)) : null;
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
            // Primeira cobrança recusada: a assinatura não chegou a valer. Encerra
            // também no Asaas, senão ele tentaria cobrar de novo no mês seguinte.
            $this->subscriptions->updateStatus((int)$sub['id'], 'failed');
            try {
                BillingFactory::gatewayFor((string)$sub['environment'])->cancelSubscription($subId);
            } catch (Throwable $e) {
                error_log('[webhook] cancelar assinatura recusada ' . $subId . ': ' . $e->getMessage());
            }
            $sub['status'] = 'failed';
        }
        if ($event === 'PAYMENT_DELETED') {
            $p['status'] = 'DELETED';
        }

        $this->applyPayment($sub, $p, $failure);
        return 'processed';
    }

    /**
     * Assinatura que existe no Asaas mas não no banco (ex.: o checkout caiu
     * depois do Asaas criar a assinatura). O externalReference "user:ID" diz
     * de quem é; recria a linha local para o pagamento não se perder.
     */
    private function adoptOrphan(array $p): ?array
    {
        if (!preg_match('/^user:(\d+)$/', (string)($p['externalReference'] ?? ''), $m)) {
            return null;
        }
        $user = $this->users->findById((int)$m[1]);
        if (!$user) {
            return null;
        }
        $id = $this->subscriptions->create([
            'user_id'               => (int)$user['id'],
            'plan_id'               => self::PREMIUM_PLAN_ID,
            'environment'           => BillingFactory::environment(),
            'asaas_customer_id'     => $p['customer'] ?? null,
            'asaas_subscription_id' => (string)$p['subscription'],
            'billing_type'          => ($p['billingType'] ?? '') === 'CREDIT_CARD' ? 'CREDIT_CARD' : 'PIX',
            'status'                => 'pending',
            'value'                 => (float)($p['value'] ?? 0),
            'country'               => $user['country'] ?: 'BR',
            'cpf_cnpj'              => '',
        ]);
        error_log('[webhook] assinatura órfã adotada: ' . $p['subscription'] . ' → user ' . $user['id']);
        return $this->subscriptions->find($id, (int)$user['id']);
    }

    private function onSubscription(string $event, array $s): string
    {
        $sub = $this->subscriptions->findByAsaasId((string)($s['id'] ?? ''));
        if (!$sub || !in_array($event, ['SUBSCRIPTION_DELETED', 'SUBSCRIPTION_INACTIVATED'], true)) {
            return $sub ? 'processed' : 'ignored';
        }

        if ($sub['status'] === 'pending') {
            // Pix nunca pago que foi encerrado: não mexe no plano de ninguém.
            $this->subscriptions->updateStatus((int)$sub['id'], 'failed');
            $this->payments->closeOpen((int)$sub['id']);
        } elseif (in_array($sub['status'], ['active', 'overdue'], true)) {
            $this->subscriptions->updateStatus((int)$sub['id'], 'canceled');
            $this->payments->closeOpen((int)$sub['id']);
            // O usuário mantém o que já pagou: o Premium vence em plan_expires_at.
            $this->users->setPlanStatus((int)$sub['user_id'], 'canceled');
        }
        return 'processed';
    }
}
