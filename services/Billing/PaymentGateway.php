<?php
// =============================================================
// OrtoFin — Contrato do gateway de pagamento (Asaas)
// As respostas seguem o formato da API v3 do Asaas, para que o
// gateway simulado (mock) e o real sejam trocáveis sem mudar quem usa.
// =============================================================

class GatewayException extends RuntimeException
{
    /**
     * @param string $reason  código estável para a UI: card_refused, invalid_data, unavailable
     * @param string $detail  mensagem técnica (só para log; nunca mostrar ao usuário)
     */
    public function __construct(public readonly string $reason, string $detail = '')
    {
        parent::__construct($detail !== '' ? $detail : $reason);
    }
}

interface PaymentGateway
{
    /** 'mock', 'sandbox' ou 'production'. */
    public function environment(): string;

    /**
     * POST /customers
     * @param array $customer name, email, cpfCnpj, mobilePhone?, externalReference
     * @return array resposta do Asaas (contém 'id')
     */
    public function createCustomer(array $customer): array;

    /**
     * POST /subscriptions. Para cartão, $subscription traz creditCard +
     * creditCardHolderInfo + remoteIp (checkout transparente: os dados passam
     * pelo servidor só em memória).
     * @return array assinatura criada (contém 'id')
     */
    public function createSubscription(array $subscription): array;

    /** GET /subscriptions/{id}/payments → lista de cobranças (formato do Asaas). */
    public function subscriptionPayments(string $subscriptionId): array;

    /** GET /payments/{id}/pixQrCode → encodedImage, payload, expirationDate */
    public function pixQrCode(string $paymentId): array;

    /** DELETE /subscriptions/{id} — assinatura que já não existe conta como cancelada. */
    public function cancelSubscription(string $subscriptionId): void;
}
