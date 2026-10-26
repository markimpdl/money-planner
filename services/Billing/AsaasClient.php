<?php
// =============================================================
// OrtoFin — Cliente HTTP da API v3 do Asaas (sandbox e produção)
// Só é instanciado quando ASAAS_ENVIRONMENT não é 'mock'
// (ver BillingFactory). Nunca registra em log dados de cartão.
// =============================================================

require_once __DIR__ . '/PaymentGateway.php';

class AsaasClient implements PaymentGateway
{
    private const BASE_URLS = [
        'sandbox'    => 'https://api-sandbox.asaas.com/v3',
        'production' => 'https://api.asaas.com/v3',
    ];
    private const TIMEOUT = 20;

    public function __construct(
        private readonly string $env,
        private readonly string $apiKey,
    ) {
        if (!isset(self::BASE_URLS[$env])) {
            throw new InvalidArgumentException('Ambiente Asaas inválido: ' . $env);
        }
        if ($apiKey === '') {
            throw new GatewayException('unavailable', 'Chave de API do Asaas não configurada para ' . $env);
        }
    }

    public function environment(): string
    {
        return $this->env;
    }

    public function createCustomer(array $customer): array
    {
        return $this->request('POST', '/customers', $customer);
    }

    public function createSubscription(array $subscription): array
    {
        return $this->request('POST', '/subscriptions', $subscription);
    }

    public function subscriptionPayments(string $subscriptionId): array
    {
        return $this->request('GET', '/subscriptions/' . rawurlencode($subscriptionId) . '/payments')['data'] ?? [];
    }

    public function pixQrCode(string $paymentId): array
    {
        return $this->request('GET', '/payments/' . rawurlencode($paymentId) . '/pixQrCode');
    }

    public function cancelSubscription(string $subscriptionId): void
    {
        $this->request('DELETE', '/subscriptions/' . rawurlencode($subscriptionId), null, [404]);
    }

    /** @param int[] $okCodes códigos de erro tratados como sucesso (ex.: 404 no DELETE) */
    private function request(string $method, string $path, ?array $body = null, array $okCodes = []): array
    {
        $ch = curl_init(self::BASE_URLS[$this->env] . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'User-Agent: OrtoFin',
                'access_token: ' . $this->apiKey,
            ],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);

        if ($raw === false) {
            throw new GatewayException('unavailable', "Asaas {$method} {$path}: {$err}");
        }

        $data = json_decode((string)$raw, true);
        if ($code >= 200 && $code < 300 && is_array($data)) {
            return $data;
        }
        if (in_array($code, $okCodes, true)) {
            return [];
        }

        // O Asaas responde 400 com errors[{code, description}]; recusa de cartão
        // vem como invalid_creditCard. Só o código vai para o log.
        $codes  = array_column(is_array($data['errors'] ?? null) ? $data['errors'] : [], 'code');
        $reason = in_array('invalid_creditCard', $codes, true) ? 'card_refused'
                : ($code === 400 ? 'invalid_data' : 'unavailable');
        throw new GatewayException($reason, "Asaas {$method} {$path} → HTTP {$code} " . implode(',', $codes));
    }
}
