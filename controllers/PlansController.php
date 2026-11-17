<?php
// =============================================================
// OrtoFin — PlansController: assinatura Premium (Asaas)
//
// GET  /plans.php                    checkout, Pix aguardando ou gestão da assinatura
// POST /plans.php action=subscribe   cria a assinatura (Pix ou cartão)
// POST /plans.php action=cancel      cancela a renovação
// POST /plans.php action=simulate_pix  só no ambiente mock
// GET  /plans.php?action=status      JSON {paid} — a tela do Pix consulta
// =============================================================

require_once ROOT_PATH . '/services/Billing/SubscriptionService.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/Billing/Countries.php';
require_once ROOT_PATH . '/models/Subscription.php';
require_once ROOT_PATH . '/models/Payment.php';
require_once ROOT_PATH . '/models/User.php';

class PlansController
{
    private Subscription $subscriptions;

    public function __construct()
    {
        $this->subscriptions = new Subscription();
    }

    public function index(): void
    {
        $userId  = auth_id();
        $user    = (new User())->findById($userId);
        $plan    = SubscriptionService::premiumPlan();
        $current = $this->subscriptions->current($userId);
        $isMock  = BillingFactory::isMock();

        // Pix gerado e ainda não pago → tela de espera.
        if ($current && $current['status'] === 'pending' && $current['billing_type'] === 'PIX') {
            $pix = (new SubscriptionService())->openPayment($userId, $current);
            if ($pix) {
                $pageTitle = __t('checkout.pix_title');
                require ROOT_PATH . '/views/plans/pix.php';
                return;
            }
        }

        $isPremium = (int)$user['plan_id'] === WebhookProcessor::PREMIUM_PLAN_ID;
        if ($isPremium || ($current && $current['status'] !== 'pending')) {
            $latest     = $this->subscriptions->latest($userId);
            $payments   = (new Payment())->forUser($userId);
            // Renovação em aberto (Pix do mês ou cartão recusado): mostra como pagar aqui.
            $openPay    = $current && in_array($current['status'], ['active', 'overdue'], true)
                ? (new SubscriptionService())->openPayment($userId, $current)
                : null;
            $justPaid   = isset($_GET['paid']);
            $activePage = 'profile';
            $pageTitle  = __t('subscription.title');
            require ROOT_PATH . '/views/plans/manage.php';
            return;
        }

        // Checkout
        $errors    = $_SESSION['checkout_errors'] ?? [];
        unset($_SESSION['checkout_errors']);
        $lang      = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
        $userCtry  = (string)($user['country'] ?? '');
        $residence = $_SESSION['old']['residence'] ?? ($userCtry !== '' && $userCtry !== 'BR' ? 'abroad' : 'BR');
        $country   = $_SESSION['old']['country'] ?? ($userCtry !== 'BR' ? $userCtry : '');
        $countries = Countries::abroad($lang);
        $method    = $_SESSION['old']['billing_type'] ?? 'PIX';
        if (!in_array($method, SubscriptionService::methodsFor($residence === 'BR' ? 'BR' : 'XX'), true)) {
            $method = 'CREDIT_CARD';
        }
        $lastCpf   = $this->subscriptions->latest($userId)['cpf_cnpj'] ?? '';
        $renewDay  = (int)date('j');
        $pixAuto   = SubscriptionService::pixMode() === 'automatic';

        // Preço em reais; para quem mora fora, uma conversão aproximada na
        // moeda de exibição da pessoa (AED se ela usa reais).
        $rateSvc   = new ExchangeRateService();
        $rate      = $rateSvc->getOrFetch() ?: [];
        $dispCur   = (string)($user['preferred_display_currency'] ?? 'AED');
        $dispCur   = $dispCur === 'BRL' || $dispCur === '' ? 'AED' : $dispCur;
        $priceDisp = $rate ? $rateSvc->fromAed($rateSvc->toAed((float)$plan['price'], 'BRL', $rate), $dispCur, $rate) : null;

        $pageTitle  = __t('checkout.title');
        $publicNote = __t('checkout.processed_by');
        require ROOT_PATH . '/views/plans/checkout.php';
        clear_old();
    }

    public function subscribe(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/plans');
        }
        csrf_verify();

        $userId  = auth_id();
        // Timeout recente: a assinatura pode ter sido criada no Asaas. Esperar o
        // webhook evita cobrar duas vezes.
        if (($_SESSION['checkout_uncertain_until'] ?? 0) > time()) {
            flash('warning', __t('checkout.err.uncertain'));
            redirect('/plans');
        }

        $service = new SubscriptionService();
        [$data, $errors] = $service->validate($_POST);
        $old = [
            'name' => $data['name'], 'email' => $data['email'], 'cpf' => (string)$data['cpf'],
            'residence' => $data['abroad'] ? 'abroad' : 'BR', 'country' => $data['abroad'] ? $data['country'] : '',
            'billing_type' => $data['method'],
        ];

        if ($errors) {
            // Nunca devolve dados do cartão para a sessão.
            flash_old($old);
            $_SESSION['checkout_errors'] = $errors;
            redirect('/plans#pagar');
        }

        try {
            $sub = $service->subscribe($userId, $data, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        } catch (GatewayException $e) {
            error_log('[checkout] user ' . $userId . ': ' . $e->reason . ' — ' . $e->getMessage());
            flash_old($old);
            if ($e->reason === 'uncertain') {
                $_SESSION['checkout_uncertain_until'] = time() + 600;
            }
            $key = match ($e->reason) {
                'uncertain'          => 'checkout.err.uncertain',
                'card_refused'       => 'checkout.err.card_refused',
                'invalid_data'       => 'checkout.err.invalid_data',
                'already_subscribed' => 'checkout.err.already',
                default              => 'checkout.err.unavailable',
            };
            flash('danger', __t($key));
            redirect('/plans');
        }

        ga_queue_event('subscribe_started', ['method' => strtolower($data['method'])]);
        redirect($sub['status'] === 'active' ? '/plans?paid=1' : '/plans');
    }

    public function simulatePix(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/plans');
        }
        csrf_verify();
        if ((new SubscriptionService())->simulatePixReceived(auth_id())) {
            redirect('/plans?paid=1');
        }
        redirect('/plans');
    }

    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/plans');
        }
        csrf_verify();
        $wasPending = ($this->subscriptions->current(auth_id())['status'] ?? '') === 'pending';
        try {
            $ok = (new SubscriptionService())->cancel(auth_id());
            if ($wasPending) {
                redirect('/plans');
            }
            flash($ok ? 'success' : 'warning', __t($ok ? 'subscription.canceled' : 'subscription.none'));
        } catch (GatewayException $e) {
            error_log('[checkout] cancel user ' . auth_id() . ': ' . $e->getMessage());
            flash('danger', __t('checkout.err.unavailable'));
        }
        redirect('/plans');
    }

    /** Consultado a cada poucos segundos pela tela do Pix. */
    public function status(): void
    {
        $user = (new User())->findById(auth_id());
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode(['paid' => (int)$user['plan_id'] === WebhookProcessor::PREMIUM_PLAN_ID]);
        exit;
    }
}
