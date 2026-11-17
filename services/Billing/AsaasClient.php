<?php
// =============================================================
// OrtoFin — Cliente HTTP da API v3 do Asaas (sandbox e produção)
// Só é instanciado quando o ambiente não é 'mock' (ver BillingFactory).
// Nunca registra em log dados de cartão.
//
// O Asaas pede timeout de pelo menos 60 s na criação de assinatura com
// cartão e avisa: depois de um timeout, não repita a chamada (criaria
// assinatura em dobro). Timeout em POST vira o motivo 'uncertain'.
// =============================================================

require_once __DIR__ . '/PaymentGateway.php';

class AsaasClient implements PaymentGateway
{
    private const BASE_URLS = [
        'sandbox'    => 'https://api-sandbox.asaas.com/v3',
        'production' => 'https://api.asaas.com/v3',
    ];
    private const TIMEOUT         = 65;
    private const CONNECT_TIMEOUT = 10;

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

    public function createPixAutomaticAuthorization(array $authorization): array
    {
        return $this->request('POST', '/pix/automatic/authorizations', $authorization);
    }

    public function pixAutomaticAuthorization(string $id): array
    {
        return $this->request('GET', '/pix/automatic/authorizations/' . rawurlencode($id));
    }

    public function cancelPixAutomaticAuthorization(string $id): void
    {
        // 400 aparece quando a autorização já foi cancelada/recusada.
        $this->request('DELETE', '/pix/automatic/authorizations/' . rawurlencode($id), null, [404, 400]);
    }

    public function webhooks(): array
    {
        return $this->request('GET', '/webhooks')['data'] ?? [];
    }

    public function createWebhook(array $webhook): array
    {
        return $this->request('POST', '/webhooks', $webhook);
    }

    public function updateWebhook(string $id, array $webhook): array
    {
        return $this->request('PUT', '/webhooks/' . rawurlencode($id), $webhook);
    }

    /** @param int[] $okCodes códigos de erro tratados como sucesso (ex.: 404 no DELETE) */
    private function request(string $method, string $path, ?array $body = null, array $okCodes = []): array
    {
        $ch = curl_init(self::BASE_URLS[$this->env] . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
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

        $raw   = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $err   = curl_error($ch);

        if ($raw === false) {
            // Timeout depois de conectar num POST: o Asaas pode ter criado o recurso.
            $uncertain = $errno === CURLE_OPERATION_TIMEDOUT && $method === 'POST' && $code === 0
                && curl_getinfo($ch, CURLINFO_CONNECT_TIME) > 0;
            throw new GatewayException($uncertain ? 'uncertain' : 'unavailable', "Asaas {$method} {$path}: [{$errno}] {$err}");
        }

        $data = json_decode((string)$raw, true);
        if ($code >= 200 && $code < 300 && is_array($data)) {
            return $data;
        }
        if (in_array($code, $okCodes, true)) {
            return [];
        }

        // O Asaas responde 400 com errors[{code, description}]; recusa de cartão
        // vem como invalid_creditCard. Só código e descrição vão para o log.
        $errors = is_array($data['errors'] ?? null) ? $data['errors'] : [];
        $codes  = array_column($errors, 'code');
        $desc   = implode(' | ', array_map(fn($e) => mb_substr((string)($e['description'] ?? ''), 0, 160), $errors));
        $reason = in_array('invalid_creditCard', $codes, true) ? 'card_refused'
                : ($code === 400 ? 'invalid_data' : 'unavailable');
        $extra  = $code === 429 ? ' (limite de requisições; RateLimit-Reset no header)' : '';
        throw new GatewayException($reason, "Asaas {$method} {$path} → HTTP {$code}{$extra} " . implode(',', $codes) . ($desc !== '' ? " — {$desc}" : ''));
    }
}
