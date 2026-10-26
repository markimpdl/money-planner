<?php
// =============================================================
// OrtoFin — Escolhe o gateway pelo ambiente configurado
// =============================================================

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/MockAsaasGateway.php';
require_once __DIR__ . '/AsaasClient.php';

final class BillingFactory
{
    /** Ambiente vigente: mock, sandbox ou production. */
    public static function environment(): string
    {
        $env = ASAAS_ENVIRONMENT;
        // Configuração salva pelo painel administrativo tem precedência sobre o .env.
        if (function_exists('app_setting')) {
            $env = (string)app_setting('asaas.environment', $env);
        }
        return in_array($env, ['mock', 'sandbox', 'production'], true) ? $env : 'mock';
    }

    /** Gateway do ambiente vigente (assinaturas novas). */
    public static function gateway(): PaymentGateway
    {
        return self::gatewayFor(self::environment());
    }

    /**
     * Gateway de um ambiente específico. Assinatura existente sempre fala com o
     * ambiente em que foi criada, mesmo que o admin troque o ambiente depois.
     */
    public static function gatewayFor(string $env): PaymentGateway
    {
        return match ($env) {
            'sandbox'    => new AsaasClient('sandbox', ASAAS_API_KEY_SANDBOX),
            'production' => new AsaasClient('production', ASAAS_API_KEY_PRODUCTION),
            default      => new MockAsaasGateway(),
        };
    }

    public static function isMock(): bool
    {
        return self::environment() === 'mock';
    }
}
