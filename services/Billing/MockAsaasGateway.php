<?php
// =============================================================
// OrtoFin — Gateway simulado (ASAAS_ENVIRONMENT=mock)
// Não faz nenhuma chamada de rede. Devolve respostas no formato da
// API do Asaas para o checkout funcionar de ponta a ponta:
//   - Pix: cobrança PENDING com copia e cola fictício; o botão
//     "Simular Pix recebido" dispara um webhook simulado.
//   - Cartão: aprovado na hora (CONFIRMED). Cartão terminado em 0002
//     é recusado, para testar o caminho de erro.
// =============================================================

require_once __DIR__ . '/PaymentGateway.php';

class MockAsaasGateway implements PaymentGateway
{
    public const REFUSED_SUFFIX = '0002';

    /** Cobranças geradas nesta requisição, por assinatura (o mock não tem estado entre requests). */
    private array $payments = [];

    public function environment(): string
    {
        return 'mock';
    }

    public function createCustomer(array $customer): array
    {
        return ['id' => 'cus_mock_' . bin2hex(random_bytes(6)), 'object' => 'customer'] + $customer;
    }

    public function createSubscription(array $subscription): array
    {
        $isCard = $subscription['billingType'] === 'CREDIT_CARD';
        $card   = [];

        if ($isCard) {
            $number = preg_replace('/\D/', '', (string)($subscription['creditCard']['number'] ?? ''));
            if (str_ends_with($number, self::REFUSED_SUFFIX)) {
                throw new GatewayException('card_refused', 'Mock: cartão de teste recusado');
            }
            $card = [
                'creditCardNumber' => substr($number, -4),
                'creditCardBrand'  => str_starts_with($number, '5') ? 'MASTERCARD' : 'VISA',
                'creditCardToken'  => 'tok_mock_' . bin2hex(random_bytes(8)),
            ];
        }

        $subId   = 'sub_mock_' . bin2hex(random_bytes(6));
        $today   = date('Y-m-d');
        $payment = [
            'object'       => 'payment',
            'id'           => 'pay_mock_' . bin2hex(random_bytes(6)),
            'subscription' => $subId,
            'customer'     => $subscription['customer'],
            'billingType'  => $subscription['billingType'],
            'value'        => (float)$subscription['value'],
            'netValue'     => round((float)$subscription['value'] * 0.97, 2),
            'status'       => $isCard ? 'CONFIRMED' : 'PENDING',
            'dueDate'      => $subscription['nextDueDate'] ?? $today,
            'confirmedDate'=> $isCard ? $today : null,
            'invoiceUrl'   => null,
            'externalReference' => $subscription['externalReference'] ?? null,
        ];

        $this->payments[$subId] = [$payment];

        return [
            'object'      => 'subscription',
            'id'          => $subId,
            'customer'    => $subscription['customer'],
            'billingType' => $subscription['billingType'],
            'value'       => (float)$subscription['value'],
            'cycle'       => 'MONTHLY',
            'nextDueDate' => date('Y-m-d', strtotime('+1 month', strtotime($payment['dueDate']))),
            'status'      => 'ACTIVE',
            'creditCard'  => $card ?: null,
        ];
    }

    public function subscriptionPayments(string $subscriptionId): array
    {
        return $this->payments[$subscriptionId] ?? [];
    }

    public function pixQrCode(string $paymentId): array
    {
        // Copia e cola fictício (não é um BR Code válido) — deixa claro que é teste.
        return [
            'encodedImage'   => null,
            'payload'        => '00020101021226860014br.gov.bcb.pix2564pix.asaas.mock/qr/' . $paymentId . '5204000053039865802BR5907ORTOFIN6009SAO PAULO6304MOCK',
            'expirationDate' => date('Y-m-d H:i:s', time() + 30 * 60),
        ];
    }

    public function cancelSubscription(string $subscriptionId): void
    {
        // Nada a fazer: a assinatura simulada só existe no nosso banco.
    }

    public function createPixAutomaticAuthorization(array $authorization): array
    {
        $id = 'pixauth_mock_' . bin2hex(random_bytes(6));
        return [
            'id'                  => $id,
            'status'              => 'CREATED',
            'frequency'           => $authorization['frequency'] ?? 'MONTHLY',
            'value'               => $authorization['value'] ?? null,
            'startDate'           => $authorization['startDate'] ?? null,
            'contractId'          => $authorization['contractId'] ?? null,
            'customerId'          => $authorization['customerId'] ?? null,
            'paymentCreationMode' => $authorization['paymentCreationMode'] ?? 'MANUAL',
            'subscriptionId'      => 'sub_mock_' . bin2hex(random_bytes(6)),
            'encodedImage'        => null,
            'payload'             => '00020101021226860014br.gov.bcb.pix2564pix.asaas.mock/rec/' . $id . '5204000053039865802BR5907ORTOFIN6009SAO PAULO6304MOCK',
            'immediateQrCode'     => [
                'conciliationIdentifier' => 'mock' . bin2hex(random_bytes(4)),
                'expirationDate'         => date('Y-m-d H:i:s', time() + (int)($authorization['immediateQrCode']['expirationSeconds'] ?? 3600)),
            ],
        ];
    }

    public function pixAutomaticAuthorization(string $id): array
    {
        return ['id' => $id, 'status' => 'CREATED', 'subscriptionId' => null, 'payload' => null, 'encodedImage' => null];
    }

    public function cancelPixAutomaticAuthorization(string $id): void
    {
    }

    public function webhooks(): array
    {
        return [];
    }

    public function createWebhook(array $webhook): array
    {
        return ['id' => 'wh_mock'] + $webhook;
    }

    public function updateWebhook(string $id, array $webhook): array
    {
        return ['id' => $id] + $webhook;
    }
}
