<?php
// =============================================================
// OrtoFin — Assinatura Premium (Asaas, cobrança recorrente mensal)
//
// Regras:
//   - Pix e cartão para quem mora no Brasil; fora do Brasil só cartão.
//   - Cartão por checkout transparente: número, validade e CVV passam
//     por aqui só em memória e seguem direto para o Asaas. Nada disso é
//     gravado nem registrado em log (só bandeira, 4 últimos e token).
//   - O Premium liga pelo WebhookProcessor quando a cobrança é paga.
//   - Cancelar mantém o Premium até o fim do período pago.
// =============================================================

require_once __DIR__ . '/BillingFactory.php';
require_once __DIR__ . '/WebhookProcessor.php';
require_once ROOT_PATH . '/models/Subscription.php';
require_once ROOT_PATH . '/models/Payment.php';
require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/models/User.php';

class SubscriptionService
{
    public const COUNTRIES = ['BR', 'AE'];

    private PaymentGateway   $gateway;
    private bool             $injected;
    private Subscription     $subscriptions;
    private Payment          $payments;
    private WebhookProcessor $processor;

    public function __construct(?PaymentGateway $gateway = null)
    {
        $this->gateway       = $gateway ?? BillingFactory::gateway();
        $this->injected      = $gateway !== null;
        $this->subscriptions = new Subscription();
        $this->payments      = new Payment();
        $this->processor     = new WebhookProcessor();
    }

    /** Plano Premium (preço vem do banco; editável no painel administrativo). */
    public static function premiumPlan(): array
    {
        return (new Plan())->find(WebhookProcessor::PREMIUM_PLAN_ID)
            ?? ['id' => 2, 'name' => 'Premium', 'price' => 19.90, 'currency' => 'BRL'];
    }

    /** Formas de pagamento aceitas para o país de residência. */
    public static function methodsFor(string $country): array
    {
        return $country === 'BR' ? ['PIX', 'CREDIT_CARD'] : ['CREDIT_CARD'];
    }

    /**
     * Valida o formulário do checkout. Devolve [dados normalizados, erros por campo].
     * Os campos do cartão só são lidos quando a forma é cartão.
     */
    public function validate(array $in): array
    {
        $country = strtoupper(trim((string)($in['country'] ?? '')));
        $method  = (string)($in['billing_type'] ?? '');
        $d = [
            'name'    => trim((string)($in['name'] ?? '')),
            'email'   => strtolower(trim((string)($in['email'] ?? ''))),
            'cpf'     => preg_replace('/\D/', '', (string)($in['cpf'] ?? '')),
            'country' => $country,
            'method'  => $method,
        ];
        $errors = [];

        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $errors['name'] = __t('checkout.err.name');
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __t('validation.email');
        }
        if (!self::validCpf($d['cpf'])) {
            $errors['cpf'] = __t('checkout.err.cpf');
        }
        if (!in_array($country, self::COUNTRIES, true)) {
            $errors['country'] = __t('checkout.err.country');
        }
        if (!in_array($method, self::methodsFor($country ?: 'BR'), true)) {
            $errors['billing_type'] = __t('checkout.err.method_country');
        }

        if ($method === 'CREDIT_CARD') {
            $number = preg_replace('/\D/', '', (string)($in['cc_number'] ?? ''));
            $exp    = preg_replace('/\D/', '', (string)($in['cc_exp'] ?? ''));
            $d['card'] = [
                'holder' => trim((string)($in['cc_name'] ?? '')),
                'number' => $number,
                'month'  => substr($exp, 0, 2),
                'year'   => strlen($exp) === 4 ? '20' . substr($exp, 2, 2) : substr($exp, 2, 4),
                'cvv'    => preg_replace('/\D/', '', (string)($in['cc_cvv'] ?? '')),
                'cep'    => preg_replace('/\D/', '', (string)($in['cc_cep'] ?? '')),
                'addr_n' => trim((string)($in['cc_addr_number'] ?? '')),
                'phone'  => preg_replace('/[^\d+]/', '', (string)($in['cc_phone'] ?? '')),
            ];
            $c = $d['card'];
            if (strlen($c['number']) < 13 || strlen($c['number']) > 19 || !self::luhn($c['number'])) {
                $errors['cc_number'] = __t('checkout.err.cc_number');
            }
            if ($c['holder'] === '') {
                $errors['cc_name'] = __t('checkout.err.cc_name');
            }
            $m = (int)$c['month'];
            $y = (int)$c['year'];
            if ($m < 1 || $m > 12 || $y < (int)date('Y') || ($y === (int)date('Y') && $m < (int)date('n'))) {
                $errors['cc_exp'] = __t('checkout.err.cc_exp');
            }
            if (!preg_match('/^\d{3,4}$/', $c['cvv'])) {
                $errors['cc_cvv'] = __t('checkout.err.cc_cvv');
            }
            if (!preg_match('/^\d{8}$/', $c['cep'])) {
                $errors['cc_cep'] = __t('checkout.err.cc_cep');
            }
            if ($c['addr_n'] === '' || mb_strlen($c['addr_n']) > 10) {
                $errors['cc_addr_number'] = __t('checkout.err.cc_addr_number');
            }
            if (strlen(preg_replace('/\D/', '', $c['phone'])) < 10) {
                $errors['cc_phone'] = __t('checkout.err.cc_phone');
            }
        }

        return [$d, $errors];
    }

    /**
     * Cria cliente + assinatura no Asaas e grava localmente.
     * @throws GatewayException
     */
    public function subscribe(int $userId, array $d, string $remoteIp): array
    {
        // Pix gerado e não pago: encerra antes de abrir outra assinatura,
        // senão o Asaas continuaria gerando cobranças da antiga.
        $open = $this->subscriptions->current($userId);
        if ($open && $open['status'] === 'pending') {
            if ($open['asaas_subscription_id']) {
                $this->gatewayOf($open)->cancelSubscription($open['asaas_subscription_id']);
            }
            $this->subscriptions->updateStatus((int)$open['id'], 'failed');
            $this->payments->closeOpen((int)$open['id']);
        } elseif ($open) {
            throw new GatewayException('already_subscribed', 'Usuário já tem assinatura ativa');
        }

        $plan   = self::premiumPlan();
        $today  = date('Y-m-d');
        $isCard = $d['method'] === 'CREDIT_CARD';

        $customer = $this->gateway->createCustomer([
            'name'              => $d['name'],
            'email'             => $d['email'],
            'cpfCnpj'           => $d['cpf'],
            'externalReference' => 'user:' . $userId,
            'notificationDisabled' => false,
        ]);

        $request = [
            'customer'          => $customer['id'],
            'billingType'       => $d['method'],
            'value'             => (float)$plan['price'],
            'nextDueDate'       => $today,
            'cycle'             => 'MONTHLY',
            'description'       => 'OrtoFin Premium',
            'externalReference' => 'user:' . $userId,
        ];
        if ($isCard) {
            $c = $d['card'];
            $request['creditCard'] = [
                'holderName'  => $c['holder'],
                'number'      => $c['number'],
                'expiryMonth' => $c['month'],
                'expiryYear'  => $c['year'],
                'ccv'         => $c['cvv'],
            ];
            $request['creditCardHolderInfo'] = [
                'name'          => $d['name'],
                'email'         => $d['email'],
                'cpfCnpj'       => $d['cpf'],
                'postalCode'    => $c['cep'],
                'addressNumber' => $c['addr_n'],
                'mobilePhone'   => $c['phone'],
            ];
            $request['remoteIp'] = $remoteIp;
        }

        $remote = $this->gateway->createSubscription($request);
        unset($request, $d['card']);

        // Grava já: daqui em diante a assinatura existe no Asaas (e o cartão pode
        // ter sido cobrado). Se algo falhar depois, o webhook completa o estado.
        $card  = $remote['creditCard'] ?? null;
        $subId = $this->subscriptions->create([
            'user_id'               => $userId,
            'plan_id'               => (int)$plan['id'],
            'environment'           => $this->gateway->environment(),
            'asaas_customer_id'     => $customer['id'],
            'asaas_subscription_id' => $remote['id'],
            'billing_type'          => $d['method'],
            'status'                => 'pending',
            'value'                 => (float)$plan['price'],
            'currency'              => $plan['currency'] ?? 'BRL',
            'country'               => $d['country'],
            'cpf_cnpj'              => $d['cpf'],
            'card_brand'            => $card['creditCardBrand'] ?? null,
            'card_last4'            => $card['creditCardNumber'] ?? null,
            'card_token'            => $card['creditCardToken'] ?? null,
            'next_due_date'         => $remote['nextDueDate'] ?? null,
        ]);
        (new User())->updateCountry($userId, $d['country']);

        $sub = $this->subscriptions->find($subId, $userId);
        try {
            foreach ($this->gateway->subscriptionPayments($remote['id']) as $p) {
                $this->processor->applyPayment($sub, $p);
            }
        } catch (GatewayException $e) {
            // Sem a lista agora: a cobrança chega pelo webhook (PAYMENT_CREATED/CONFIRMED).
            error_log('[billing] subscriptionPayments ' . $remote['id'] . ': ' . $e->getMessage());
        }

        return $this->subscriptions->find($subId, $userId);
    }

    /**
     * Cobrança em aberto (pendente ou vencida) da assinatura. Sendo Pix, vem
     * com QR Code (buscado no Asaas uma vez e guardado; renovado ao expirar).
     */
    public function openPayment(int $userId, array $sub): ?array
    {
        $payment = $this->payments->openPayment($userId, (int)$sub['id']);
        if (!$payment || $payment['billing_type'] !== 'PIX') {
            return $payment;
        }
        $expired = $payment['pix_expires_at'] !== null && strtotime($payment['pix_expires_at']) < time();
        if ($payment['pix_payload'] === null || $expired) {
            try {
                $qr = $this->gatewayOf($sub)->pixQrCode($payment['asaas_payment_id']);
                $this->payments->savePixQr(
                    (int)$payment['id'],
                    $qr['encodedImage'] ?? null,
                    (string)$qr['payload'],
                    !empty($qr['expirationDate']) ? date('Y-m-d H:i:s', strtotime($qr['expirationDate'])) : null
                );
                $payment = $this->payments->openPayment($userId, (int)$sub['id']);
            } catch (GatewayException $e) {
                error_log('[billing] pixQrCode: ' . $e->getMessage());
            }
        }
        return $payment;
    }

    /** Cancela a renovação; o Premium vale até o fim do período já pago. */
    public function cancel(int $userId): bool
    {
        $sub = $this->subscriptions->current($userId);
        if (!$sub) {
            return false;
        }
        if ($sub['asaas_subscription_id']) {
            $this->gatewayOf($sub)->cancelSubscription($sub['asaas_subscription_id']);
        }
        if ($sub['status'] === 'pending') {
            // Pix nunca pago: só desiste da cobrança, o plano não muda.
            $this->subscriptions->updateStatus((int)$sub['id'], 'failed');
            $this->payments->closeOpen((int)$sub['id']);
            return true;
        }
        $this->subscriptions->updateStatus((int)$sub['id'], 'canceled');
        $this->payments->closeOpen((int)$sub['id']);
        (new User())->setPlanStatus($userId, 'canceled');
        return true;
    }

    /**
     * Só no ambiente mock: gera o mesmo webhook que o Asaas mandaria quando
     * o Pix cai, e o aplica pelo caminho normal.
     */
    public function simulatePixReceived(int $userId): bool
    {
        $sub = $this->subscriptions->current($userId);
        // Só assinatura criada no mock: trocar o ambiente depois não libera Pix real de graça.
        if (!$sub || $sub['environment'] !== 'mock') {
            return false;
        }
        $payment = $this->payments->openPayment($userId, (int)$sub['id']);
        if (!$payment || $payment['billing_type'] !== 'PIX') {
            return false;
        }
        $this->processor->handle([
            'id'      => 'evt_mock_' . bin2hex(random_bytes(6)),
            'event'   => 'PAYMENT_RECEIVED',
            'payment' => [
                'id'           => $payment['asaas_payment_id'],
                'subscription' => $sub['asaas_subscription_id'],
                'billingType'  => 'PIX',
                'value'        => (float)$payment['value'],
                'status'       => 'RECEIVED',
                'dueDate'      => $payment['due_date'],
                'paymentDate'  => date('Y-m-d'),
            ],
        ]);
        return true;
    }

    /** Gateway do ambiente em que a assinatura foi criada. */
    private function gatewayOf(array $sub): PaymentGateway
    {
        return $this->injected ? $this->gateway : BillingFactory::gatewayFor((string)$sub['environment']);
    }

    // ----------------------------------------------------------
    // Validações
    // ----------------------------------------------------------

    public static function validCpf(string $cpf): bool
    {
        if (!preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int)$cpf[$i] * (($t + 1) - $i);
            }
            if ((int)$cpf[$t] !== ((10 * $sum) % 11) % 10) {
                return false;
            }
        }
        return true;
    }

    public static function luhn(string $number): bool
    {
        $sum = 0;
        $alt = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $n = (int)$number[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    }
}
