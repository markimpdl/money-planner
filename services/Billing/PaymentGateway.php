<?php
// =============================================================
// OrtoFin — Contrato do gateway de pagamento (Asaas)
// As respostas seguem o formato da API v3 do Asaas, para que o
// gateway simulado (mock) e o real sejam trocáveis sem mudar quem usa.
// =============================================================

class GatewayException extends RuntimeException
{
    /**
     * @param string $reason  código estável para a UI: card_refused, invalid_data,
     *                        unavailable, uncertain (timeout: pode ter sido criado)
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
     * @param array $customer name, email, cpfCnpj (ou foreignCustomer=true), externalReference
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

    /**
     * POST /pix/automatic/authorizations — autorização do Pix Automático.
     * O QR Code devolvido junta o 1º pagamento e o consentimento para as
     * próximas mensalidades, que o Asaas debita sozinho.
     */
    public function createPixAutomaticAuthorization(array $authorization): array;

    /** GET /pix/automatic/authorizations/{id} */
    public function pixAutomaticAuthorization(string $id): array;

    /** DELETE /pix/automatic/authorizations/{id} — já cancelada/inexistente conta como sucesso. */
    public function cancelPixAutomaticAuthorization(string $id): void;

    /** GET /webhooks → lista de webhooks da conta. */
    public function webhooks(): array;

    /** POST /webhooks */
    public function createWebhook(array $webhook): array;

    /** PUT /webhooks/{id} */
    public function updateWebhook(string $id, array $webhook): array;
}
