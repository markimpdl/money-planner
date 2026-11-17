<?php
// =============================================================
// OrtoFin — Assinatura Premium (Asaas, cobrança recorrente mensal)
//
// Regras:
//   - Brasil: Pix Automático (autoriza uma vez no banco; as próximas
//     mensalidades são debitadas sozinhas) ou cartão com CPF do titular.
//   - Fora do Brasil: só cartão, sem CPF (cliente foreignCustomer). A
//     assinatura do Asaas não passa por 3DS.
//   - Cartão por checkout transparente: número, validade e CVV passam
//     por aqui só em memória e seguem direto para o Asaas. Nada disso é
//     gravado nem registrado em log (só bandeira, 4 últimos e token).
//   - O Premium liga pelo WebhookProcessor quando a cobrança é paga. O
//     status vem do webhook; não consultamos o Asaas em loop.
//   - Cancelar mantém o Premium até o fim do período pago.
// =============================================================

require_once __DIR__ . '/BillingFactory.php';
require_once __DIR__ . '/WebhookProcessor.php';
require_once __DIR__ . '/Countries.php';
require_once ROOT_PATH . '/models/Subscription.php';
require_once ROOT_PATH . '/models/Payment.php';
require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/models/User.php';

class SubscriptionService
{
    /** Validade do QR Code do 1º Pix (autorização + 1ª mensalidade). */
    public const PIX_QR_SECONDS = 3600;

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

    /** 'automatic' (Pix Automático) ou 'charge' (cobrança Pix mensal com QR). Painel administrativo. */
    public static function pixMode(): string
    {
        return app_setting('asaas.pix_mode', 'automatic') === 'charge' ? 'charge' : 'automatic';
    }

    /** Mesmo dia no mês seguinte, ajustado ao fim do mês (31/01 → 28/02). */
    public static function nextMonth(string $date): string
    {
        $d    = new DateTimeImmutable($date);
        $next = $d->modify('first day of next month');
        $day  = min((int)$d->format('j'), (int)$next->format('t'));
        return $next->format('Y-m-') . sprintf('%02d', $day);
    }

    /**
     * Valida o formulário do checkout. Devolve [dados normalizados, erros por campo].
     * Os campos do cartão só são lidos quando a forma é cartão.
     */
    public function validate(array $in): array
    {
        $abroad  = ($in['residence'] ?? 'BR') === 'abroad';
        $country = $abroad ? strtoupper(trim((string)($in['country'] ?? ''))) : 'BR';
        $method  = (string)($in['billing_type'] ?? '');
        $d = [
            'name'    => trim((string)($in['name'] ?? '')),
            'email'   => strtolower(trim((string)($in['email'] ?? ''))),
            'cpf'     => $abroad ? null : preg_replace('/\D/', '', (string)($in['cpf'] ?? '')),
            'country' => $country,
            'abroad'  => $abroad,
            'method'  => $method,
        ];
        $errors = [];

        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $errors['name'] = __t('checkout.err.name');
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __t('validation.email');
        }
        if (!$abroad && !self::validCpf((string)$d['cpf'])) {
            $errors['cpf'] = __t('checkout.err.cpf');
        }
        if ($abroad && ($country === 'BR' || !Countries::isValid($country))) {
            $errors['country'] = __t('checkout.err.country');
        }
        if (!in_array($method, self::methodsFor($country ?: 'BR'), true)) {
            $errors['billing_type'] = __t('checkout.err.method_country');
        }

        if ($method === 'CREDIT_CARD') {
            $number = preg_replace('/\D/', '', (string)($in['cc_number'] ?? ''));
            $exp    = preg_replace('/\D/', '', (string)($in['cc_exp'] ?? ''));
            $postal = $abroad
                ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($in['cc_cep'] ?? '')))
                : preg_replace('/\D/', '', (string)($in['cc_cep'] ?? ''));
            $d['card'] = [
                'holder' => trim((string)($in['cc_name'] ?? '')),
                'number' => $number,
                'month'  => substr($exp, 0, 2),
                'year'   => strlen($exp) === 4 ? '20' . substr($exp, 2, 2) : substr($exp, 2, 4),
                'cvv'    => preg_replace('/\D/', '', (string)($in['cc_cvv'] ?? '')),
                'cep'    => $postal,
                'addr_n' => trim((string)($in['cc_addr_number'] ?? '')),
                'phone'  => preg_replace('/[^\d+]/', '', (string)($in['cc_phone'] ?? '')),
            ];
            $c = $d['card'];
            if (strlen($c['number']) < 13 || strlen($c['number']) > 19 || !self::luhn($c['number'])) {
                $errors['cc_number'] = __t('checkout.err.cc_number');
            }
            if ($c['holder'] === '' || mb_strlen($c['holder']) > 100) {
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
            if ($abroad) {
                // Fora do Brasil o código postal é opcional (os Emirados não têm).
                if (strlen($c['cep']) > 10) {
                    $errors['cc_cep'] = __t('checkout.err.cc_postal');
                }
                if (mb_strlen($c['addr_n']) > 10) {
                    $errors['cc_addr_number'] = __t('checkout.err.cc_addr_number');
                }
            } else {
                if (!preg_match('/^\d{8}$/', $c['cep'])) {
                    $errors['cc_cep'] = __t('checkout.err.cc_cep');
                }
                if ($c['addr_n'] === '' || mb_strlen($c['addr_n']) > 10) {
                    $errors['cc_addr_number'] = __t('checkout.err.cc_addr_number');
                }
            }
            $digits = strlen(preg_replace('/\D/', '', $c['phone']));
            if ($digits < ($abroad ? 7 : 10) || $digits > 15) {
                $errors['cc_phone'] = __t('checkout.err.cc_phone');
            }
        }

        return [$d, $errors];
    }

    /**
     * Cria (ou reaproveita) o cliente e a assinatura no Asaas e grava localmente.
     * @throws GatewayException
     */
    public function subscribe(int $userId, array $d, string $remoteIp): array
    {
        // Pix gerado e não pago: encerra antes de abrir outra assinatura,
        // senão o Asaas continuaria gerando cobranças da antiga.
        $open = $this->subscriptions->current($userId);
        if ($open && $open['status'] === 'pending') {
            $this->cancelRemote($open);
            $this->subscriptions->updateStatus((int)$open['id'], 'failed');
            $this->payments->closeOpen((int)$open['id']);
        } elseif ($open) {
            throw new GatewayException('already_subscribed', 'Usuário já tem assinatura ativa');
        }

        $plan       = self::premiumPlan();
        $customerId = $this->customerFor($userId, $d);

        if ($d['method'] === 'PIX' && self::pixMode() === 'automatic') {
            return $this->subscribePixAutomatic($userId, $d, $plan, $customerId);
        }

        $isCard  = $d['method'] === 'CREDIT_CARD';
        $request = [
            'customer'          => $customerId,
            'billingType'       => $d['method'],
            'value'             => (float)$plan['price'],
            'nextDueDate'       => date('Y-m-d'),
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
            $holder = [
                'name'  => $d['name'],
                'email' => $d['email'],
                'phone' => $c['phone'],
            ];
            if (!$d['abroad']) {
                $holder['cpfCnpj'] = $d['cpf'];
            }
            if ($c['cep'] !== '') {
                $holder['postalCode'] = $c['cep'];
            }
            if ($c['addr_n'] !== '') {
                $holder['addressNumber'] = $c['addr_n'];
            }
            $request['creditCardHolderInfo'] = $holder;
            $request['remoteIp'] = $remoteIp;
        }

        $remote = $this->gateway->createSubscription($request);
        unset($request, $d['card']);

        // Grava já: daqui em diante a assinatura existe no Asaas (e o cartão pode
        // ter sido cobrado). Se algo falhar depois, o webhook completa o estado.
        $card  = $remote['creditCard'] ?? null;
        $subId = $this->subscriptions->create($this->row($userId, $d, $plan, $customerId) + [
            'asaas_subscription_id' => $remote['id'],
            'card_brand'            => $card['creditCardBrand'] ?? null,
            'card_last4'            => $card['creditCardNumber'] ?? null,
            'card_token'            => $card['creditCardToken'] ?? null,
            'next_due_date'         => $remote['nextDueDate'] ?? null,
        ]);
        (new User())->updateCountry($userId, $d['country']);

        // Uma leitura só, logo após criar: cartão aprovado já libera o Premium
        // sem esperar o webhook. Depois disso, tudo chega por webhook.
        $sub = $this->subscriptions->find($subId, $userId);
        try {
            foreach ($this->gateway->subscriptionPayments($remote['id']) as $p) {
                $this->processor->applyPayment($sub, $p);
            }
        } catch (GatewayException $e) {
            error_log('[billing] subscriptionPayments ' . $remote['id'] . ': ' . $e->getMessage());
        }

        return $this->subscriptions->find($subId, $userId);
    }

    /**
     * Pix Automático: um QR Code paga a 1ª mensalidade e registra a
     * autorização. A recorrência começa no mês seguinte e o Asaas gera e
     * debita as mensalidades (paymentCreationMode = SUBSCRIPTION).
     */
    private function subscribePixAutomatic(int $userId, array $d, array $plan, string $customerId): array
    {
        $price = (float)$plan['price'];
        $start = self::nextMonth(date('Y-m-d'));

        $auth = $this->gateway->createPixAutomaticAuthorization([
            'customerId'          => $customerId,
            'frequency'           => 'MONTHLY',
            'contractId'          => substr('ORTOFIN-' . $userId . '-' . time(), 0, 35),
            'startDate'           => $start,
            'value'               => $price,
            'description'         => 'OrtoFin Premium',
            'paymentCreationMode' => 'SUBSCRIPTION',
            'retryPolicy'         => 'ALLOW_THREE_IN_SEVEN_DAYS',
            'immediateQrCode'     => [
                'expirationSeconds' => self::PIX_QR_SECONDS,
                'originalValue'     => $price,
                'description'       => 'OrtoFin Premium',
            ],
        ]);

        // A criação pode voltar sem o QR preenchido; uma leitura resolve.
        if (empty($auth['payload'])) {
            try {
                $auth = array_merge($auth, array_filter($this->gateway->pixAutomaticAuthorization((string)$auth['id']), fn($v) => $v !== null));
            } catch (GatewayException $e) {
                error_log('[billing] pixAutomaticAuthorization ' . $auth['id'] . ': ' . $e->getMessage());
            }
        }

        $subId = $this->subscriptions->create($this->row($userId, $d, $plan, $customerId) + [
            'asaas_subscription_id' => !empty($auth['subscriptionId']) ? (string)$auth['subscriptionId'] : null,
            'pix_authorization_id'  => (string)$auth['id'],
            'next_due_date'         => $start,
        ]);
        (new User())->updateCountry($userId, $d['country']);

        $expires = $auth['immediateQrCode']['expirationDate'] ?? null;
        $this->payments->createPlaceholder($userId, $subId, Payment::PLACEHOLDER_PREFIX . $auth['id'], $price, date('Y-m-d'),
            !empty($auth['payload']) ? (string)$auth['payload'] : null,
            !empty($auth['encodedImage']) ? (string)$auth['encodedImage'] : null,
            $expires ? date('Y-m-d H:i:s', strtotime($expires)) : date('Y-m-d H:i:s', time() + self::PIX_QR_SECONDS));

        return $this->subscriptions->find($subId, $userId);
    }

    /**
     * Cobrança em aberto (pendente ou vencida) da assinatura. Pix comum vem
     * com QR Code (buscado no Asaas uma vez e guardado; renovado ao expirar).
     * No Pix Automático só o 1º pagamento tem QR; as renovações são débito.
     */
    public function openPayment(int $userId, array $sub): ?array
    {
        $payment = $this->payments->openPayment($userId, (int)$sub['id']);
        if (!$payment || $payment['billing_type'] !== 'PIX') {
            return $payment;
        }
        if (Payment::isPlaceholder($payment) || !empty($sub['pix_authorization_id'])) {
            return $payment + ['automatic' => !Payment::isPlaceholder($payment)];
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
        $this->cancelRemote($sub);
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
     * Só no ambiente mock: gera os mesmos webhooks que o Asaas mandaria quando
     * o Pix cai, e os aplica pelo caminho normal.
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
        $isAuto = !empty($sub['pix_authorization_id']);
        $this->processor->handle([
            'id'      => 'evt_mock_' . bin2hex(random_bytes(6)),
            'event'   => 'PAYMENT_RECEIVED',
            'payment' => [
                'id'           => Payment::isPlaceholder($payment) ? 'pay_mock_' . bin2hex(random_bytes(6)) : $payment['asaas_payment_id'],
                'customer'     => $sub['asaas_customer_id'],
                'subscription' => $isAuto ? null : $sub['asaas_subscription_id'],
                'billingType'  => 'PIX',
                'value'        => (float)$payment['value'],
                'status'       => 'RECEIVED',
                'dueDate'      => $payment['due_date'],
                'paymentDate'  => date('Y-m-d'),
            ],
        ]);
        if ($isAuto) {
            $this->processor->handle([
                'id'            => 'evt_mock_' . bin2hex(random_bytes(6)),
                'event'         => 'PIX_AUTOMATIC_RECURRING_AUTHORIZATION_ACTIVATED',
                'authorization' => [
                    'id'             => $sub['pix_authorization_id'],
                    'status'         => 'ACTIVE',
                    'customerId'     => $sub['asaas_customer_id'],
                    'subscriptionId' => $sub['asaas_subscription_id'],
                    'startDate'      => $sub['next_due_date'],
                ],
            ]);
        }
        return true;
    }

    // ----------------------------------------------------------
    // Internos
    // ----------------------------------------------------------

    /** Cliente do Asaas: reaproveita o de uma assinatura anterior com os mesmos dados. */
    private function customerFor(int $userId, array $d): string
    {
        $reuse = $this->subscriptions->reusableCustomer($userId, $this->gateway->environment(), $d['abroad'] ? null : $d['cpf']);
        if ($reuse !== null) {
            return $reuse;
        }
        $customer = [
            'name'                 => $d['name'],
            'email'                => $d['email'],
            'externalReference'    => 'user:' . $userId,
            'notificationDisabled' => false,
        ];
        if ($d['abroad']) {
            $customer['foreignCustomer'] = true;
        } else {
            $customer['cpfCnpj'] = $d['cpf'];
        }
        return (string)$this->gateway->createCustomer($customer)['id'];
    }

    private function row(int $userId, array $d, array $plan, string $customerId): array
    {
        return [
            'user_id'           => $userId,
            'plan_id'           => (int)$plan['id'],
            'environment'       => $this->gateway->environment(),
            'asaas_customer_id' => $customerId,
            'billing_type'      => $d['method'],
            'status'            => 'pending',
            'value'             => (float)$plan['price'],
            'currency'          => $plan['currency'] ?? 'BRL',
            'country'           => $d['country'],
            'cpf_cnpj'          => $d['abroad'] ? null : $d['cpf'],
            'foreign_customer'  => $d['abroad'] ? 1 : 0,
        ];
    }

    /** Encerra no Asaas a autorização do Pix Automático e/ou a assinatura. */
    private function cancelRemote(array $sub): void
    {
        $gw = $this->gatewayOf($sub);
        if (!empty($sub['pix_authorization_id'])) {
            $gw->cancelPixAutomaticAuthorization((string)$sub['pix_authorization_id']);
        }
        if (!empty($sub['asaas_subscription_id'])) {
            $gw->cancelSubscription((string)$sub['asaas_subscription_id']);
        }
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
