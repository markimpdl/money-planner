<?php
// =============================================================
// OrtoFin — AdminController (painel administrativo /admin/)
// Todas as rotas passam por require_admin() no entry-point.
// Toda ação sobre conta de usuário fica no audit_log da conta,
// com actor_id = administrador (aparece no detalhe da conta).
// =============================================================

require_once ROOT_PATH . '/models/AdminReport.php';
require_once ROOT_PATH . '/models/AppSetting.php';
require_once ROOT_PATH . '/models/LlmUsage.php';
require_once ROOT_PATH . '/models/ServiceEvent.php';
require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/models/WebhookEvent.php';
require_once ROOT_PATH . '/services/AuditService.php';
require_once ROOT_PATH . '/services/MailService.php';
require_once ROOT_PATH . '/services/OpenRouterService.php';
require_once ROOT_PATH . '/services/ConsultantActionService.php';
require_once ROOT_PATH . '/services/Billing/SubscriptionService.php';

class AdminController
{
    /** Chaves das ações do Orto no painel → app_settings. */
    public const ORTO_ACTIONS = ['create', 'assets', 'delete', 'balance', 'prefilter'];
    public const DEFAULT_DAILY_LIMIT = ['free' => 30, 'premium' => 300];

    private AdminReport $report;
    private AppSetting  $settings;

    public function __construct()
    {
        $this->report   = new AdminReport();
        $this->settings = new AppSetting();
    }

    // ----------------------------------------------------------
    // Visão geral
    // ----------------------------------------------------------

    public function overview(): void
    {
        $totals    = $this->report->totals();
        $revenue   = $this->report->recurringRevenue();
        $weeks     = $this->report->signupsPerWeek(12);
        $countries = $this->share($this->report->countries(), fn($k) => $k === '' ? __t('admin.country.unknown') : __t('admin.country.' . $k));
        $providers = $this->share($this->report->signupProviders(), fn($k) => __t('admin.provider.' . $k));
        $usage     = new LlmUsage();
        $orto      = $this->report->ortoEntriesToday() + ['messages' => $usage->messagesTodayAll()];
        $services  = $this->serviceHealth($usage->last24h());
        $isMock    = BillingFactory::isMock();

        $weeksTotal = array_sum(array_column($weeks, 'n'));
        $thisWeek   = end($weeks)['n'];
        $maxWeek    = max(array_column($weeks, 'n')) ?: 1;
        $warnings   = array_values(array_filter($services, fn($s) => $s['state'] === 'warn'));

        $activeAdmin = 'overview';
        $pageTitle   = __t('admin.overview.title');
        require ROOT_PATH . '/views/admin/overview.php';
    }

    /** Linha de saúde por serviço: state ok | warn | idle, último sinal e detalhe. */
    private function serviceHealth(array $llm): array
    {
        $rates   = $this->report->latestRates();
        $webhook = (new WebhookEvent())->latest();
        $smtp    = (new ServiceEvent())->summary('smtp');
        $now     = time();

        $rows = [];
        $rows[] = [
            'name'   => __t('admin.svc.openrouter'),
            'state'  => $llm['calls'] === 0 ? 'idle' : ($llm['error_pct'] > 20 ? 'warn' : 'ok'),
            'last'   => $llm['last_at'],
            'detail' => $llm['calls'] === 0
                ? __t('admin.svc.no_calls')
                : __t('admin.svc.llm_detail', [
                    'p50' => $llm['p50_ms'] !== null ? num_fmt($llm['p50_ms'] / 1000, 1) . ' s' : '—',
                    'err' => num_fmt($llm['error_pct'], 1) . '%',
                ]),
        ];
        $rows[] = [
            'name'   => __t('admin.svc.rates'),
            'state'  => $rates['fiat'] && $now - strtotime($rates['fiat']) < 2 * 86400 ? 'ok' : 'warn',
            'last'   => $rates['fiat'],
            'detail' => $rates['fiat'] ? __t('admin.svc.rates_detail') : __t('admin.svc.never'),
        ];
        $rows[] = [
            'name'   => 'CoinGecko',
            'state'  => $rates['crypto'] && $now - strtotime($rates['crypto']) < 2 * 86400 ? 'ok' : 'warn',
            'last'   => $rates['crypto'],
            'detail' => $rates['crypto'] ? __t('admin.svc.crypto_detail') : __t('admin.svc.never'),
        ];
        $rows[] = [
            'name'   => __t('admin.svc.asaas'),
            'state'  => BillingFactory::isMock() ? 'idle' : ($webhook && $webhook['error'] ? 'warn' : 'ok'),
            'last'   => $webhook['received_at'] ?? null,
            'detail' => BillingFactory::isMock()
                ? __t('admin.svc.asaas_mock')
                : ($webhook ? __t('admin.svc.asaas_last', ['event' => $webhook['event']]) : __t('admin.svc.asaas_none')),
        ];
        $rows[] = [
            'name'   => __t('admin.svc.smtp'),
            'state'  => $smtp['failures_today'] > 0 ? 'warn' : ($smtp['last'] ? 'ok' : 'idle'),
            'last'   => $smtp['last']['created_at'] ?? null,
            'detail' => $smtp['failures_today'] > 0
                ? __t('admin.svc.smtp_fail', ['n' => $smtp['failures_today']])
                : ($smtp['last'] ? __t('admin.svc.smtp_ok') : __t('admin.svc.no_sends')),
        ];
        return $rows;
    }

    /** [['k','n']] → [['label','n','pct']] com o percentual do total. */
    private function share(array $rows, callable $label): array
    {
        $total = array_sum(array_column($rows, 'n')) ?: 1;
        return array_map(fn($r) => [
            'label' => $label((string)$r['k']),
            'n'     => (int)$r['n'],
            'pct'   => 100 * (int)$r['n'] / $total,
        ], $rows);
    }

    // ----------------------------------------------------------
    // Contas
    // ----------------------------------------------------------

    public function accounts(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->accountAction();
        }

        $q        = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 100));
        $plan     = in_array($_GET['plan'] ?? '', ['free', 'premium', 'inactive'], true) ? $_GET['plan'] : 'all';
        $list     = $this->report->accounts($q, $plan);
        $selected = null;
        $actions  = [];
        $selId    = (int)($_GET['id'] ?? ($list[0]['id'] ?? 0));
        if ($selId > 0) {
            $selected = $this->report->account($selId);
            $actions  = $selected ? $this->report->adminActions($selId) : [];
        }
        $counts = [
            'all'      => $this->report->countAccounts('all'),
            'premium'  => $this->report->countAccounts('premium'),
        ];
        $meId = auth_id();

        $activeAdmin = 'accounts';
        $pageTitle   = __t('admin.accounts.title');
        require ROOT_PATH . '/views/admin/accounts.php';
    }

    private function accountAction(): never
    {
        csrf_verify();
        $id     = (int)($_POST['id'] ?? 0);
        $action = (string)($_POST['do'] ?? '');
        $back   = '/admin/accounts?id=' . $id;
        $target = $id > 0 ? $this->report->account($id) : null;
        $meId   = auth_id();

        if (!$target) {
            flash('danger', __t('admin.accounts.not_found'));
            redirect('/admin/accounts');
        }

        $users = new User();
        switch ($action) {
            case 'grant_premium':
                // Vencimento opcional; vazio = Premium sem prazo (cortesia).
                $until = trim((string)($_POST['until'] ?? ''));
                if ($until !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || strtotime($until) < strtotime('today'))) {
                    flash('danger', __t('admin.accounts.err_date'));
                    redirect($back);
                }
                $users->setPlan($id, AdminReport::PREMIUM_PLAN_ID, 'active', $until !== '' ? $until . ' 23:59:59' : null);
                $label = $until !== ''
                    ? __t('admin.log.granted_until', ['date' => date_fmt($until)])
                    : __t('admin.log.granted');
                $msg = 'admin.accounts.granted';
                break;

            case 'revoke_premium':
                // Assinatura paga em curso é cancelada no Asaas antes; senão a próxima
                // cobrança devolveria o Premium e a pessoa seguiria sendo cobrada.
                try {
                    (new SubscriptionService())->cancel($id);
                } catch (GatewayException $e) {
                    error_log('[admin] revoke ' . $id . ': ' . $e->getMessage());
                    flash('danger', __t('admin.accounts.revoke_failed'));
                    redirect($back);
                }
                $users->setPlan($id, 1, 'active', null);
                $label = __t('admin.log.revoked');
                $msg   = 'admin.accounts.revoked';
                break;

            case 'send_reset':
                $token = bin2hex(random_bytes(32));
                $users->createPasswordReset($id, $token);
                $sent  = (new MailService())->sendPasswordReset($target['email'], $target['name'], $token);
                $label = __t('admin.log.reset_sent');
                $msg   = $sent ? 'admin.accounts.reset_sent' : 'admin.accounts.reset_failed';
                break;

            case 'deactivate':
            case 'activate':
                if ($id === $meId) {
                    flash('warning', __t('admin.accounts.not_self'));
                    redirect($back);
                }
                $this->report->setActive($id, $action === 'activate');
                $label = __t($action === 'activate' ? 'admin.log.activated' : 'admin.log.deactivated');
                $msg   = $action === 'activate' ? 'admin.accounts.activated' : 'admin.accounts.deactivated';
                break;

            default:
                redirect($back);
        }

        $after = $this->report->account($id);
        (new AuditService())->record(
            $id, 'account', AuditService::ACTION_UPDATE, $id, $label,
            $this->accountSnapshot($target), $this->accountSnapshot($after),
            AuditService::SOURCE_MANUAL, $meId,
        );
        flash(str_ends_with($msg, 'failed') ? 'danger' : 'success', __t($msg));
        redirect($back);
    }

    /** Só metadados — o histórico não guarda dados financeiros da conta. */
    private function accountSnapshot(?array $a): ?array
    {
        return $a ? array_intersect_key($a, array_flip(['plan_id', 'plan_status', 'plan_expires_at', 'active'])) : null;
    }

    // ----------------------------------------------------------
    // IA e Orto
    // ----------------------------------------------------------

    public function ai(): void
    {
        $testResult = null;
        $testMsg    = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            if (($_POST['do'] ?? '') === 'test') {
                $testMsg = trim(mb_substr((string)($_POST['message'] ?? ''), 0, 500));
                if ($testMsg !== '') {
                    $testResult = (new ConsultantActionService(auth_id()))->previewExtraction($testMsg);
                }
            } else {
                $this->saveAi();
            }
        }

        $models     = OpenRouterService::configuredModels();
        $primary    = $models[0] ?? '';
        $fallbacks  = array_slice($models, 1);
        $temp       = app_setting('llm.temperature');
        $maxTokens  = (int)app_setting('llm.max_tokens', OpenRouterService::MAX_TOKENS);
        $actions    = [];
        foreach (self::ORTO_ACTIONS as $a) {
            $actions[$a] = (bool)app_setting('llm.action.' . $a, '1');
        }
        $limits = [
            'free'    => (int)app_setting('llm.daily_limit.free', self::DEFAULT_DAILY_LIMIT['free']),
            'premium' => (int)app_setting('llm.daily_limit.premium', self::DEFAULT_DAILY_LIMIT['premium']),
        ];
        $instructions = (string)app_setting('llm.instructions', '');
        $metrics      = (new LlmUsage())->last24h();
        $lastSave     = $this->settings->lastUpdate('llm.');
        $hasKey       = OPENROUTER_API_KEY !== '';

        $activeAdmin = 'ai';
        $pageTitle   = __t('admin.ai.title');
        require ROOT_PATH . '/views/admin/ai.php';
    }

    private function saveAi(): never
    {
        $me     = auth_id();
        $valid  = '/^[a-z0-9][a-z0-9._\-]*\/[a-z0-9._\-:]+$/i';
        $primary = trim((string)($_POST['model'] ?? ''));
        $fallbacks = array_values(array_filter(array_map('trim', (array)($_POST['fallbacks'] ?? [])), fn($m) => $m !== ''));

        // Reordenar reservas: botão Subir/Descer manda o índice.
        if (isset($_POST['move'])) {
            [$dir, $i] = array_pad(explode(':', (string)$_POST['move']), 2, '');
            $i = (int)$i;
            $j = $dir === 'up' ? $i - 1 : $i + 1;
            if (isset($fallbacks[$i], $fallbacks[$j])) {
                [$fallbacks[$i], $fallbacks[$j]] = [$fallbacks[$j], $fallbacks[$i]];
            }
        }

        foreach (array_merge([$primary], $fallbacks) as $m) {
            if (!preg_match($valid, $m) || strlen($m) > 120) {
                flash('danger', __t('admin.ai.err_model'));
                redirect('/admin/ai');
            }
        }
        $temp   = (float)str_replace(',', '.', (string)($_POST['temperature'] ?? '0.2'));
        $tokens = (int)($_POST['max_tokens'] ?? OpenRouterService::MAX_TOKENS);
        $free   = (int)($_POST['limit_free'] ?? 0);
        $prem   = (int)($_POST['limit_premium'] ?? 0);
        if ($temp < 0 || $temp > 1 || $tokens < 200 || $tokens > 8000 || $free < 0 || $prem < 0 || $free > 10000 || $prem > 10000) {
            flash('danger', __t('admin.ai.err_numbers'));
            redirect('/admin/ai');
        }
        $instructions = trim(mb_substr((string)($_POST['instructions'] ?? ''), 0, 2000));

        $this->settings->set('llm.model', $primary, $me);
        $this->settings->set('llm.fallbacks', implode(',', array_unique($fallbacks)), $me);
        $this->settings->set('llm.temperature', (string)$temp, $me);
        $this->settings->set('llm.max_tokens', (string)$tokens, $me);
        $this->settings->set('llm.daily_limit.free', (string)$free, $me);
        $this->settings->set('llm.daily_limit.premium', (string)$prem, $me);
        $this->settings->set('llm.instructions', $instructions, $me);
        foreach (self::ORTO_ACTIONS as $a) {
            $this->settings->set('llm.action.' . $a, !empty($_POST['action_' . $a]) ? '1' : '0', $me);
        }

        flash('success', __t('admin.ai.saved'));
        redirect('/admin/ai');
    }

    // ----------------------------------------------------------
    // Planos e pagamentos
    // ----------------------------------------------------------

    public function billing(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->saveBilling();
        }

        $features = $this->report->features();
        $plan     = SubscriptionService::premiumPlan();
        $env      = BillingFactory::environment();
        $keys     = ['sandbox' => ASAAS_API_KEY_SANDBOX, 'production' => ASAAS_API_KEY_PRODUCTION];
        $webhook  = (new WebhookEvent())->latest();
        $payments = $this->report->recentPayments(20);
        $summary  = $this->report->paymentsSummary();
        $hasWebhookToken = ASAAS_WEBHOOK_TOKEN !== '';
        $tokenLen        = strlen(ASAAS_WEBHOOK_TOKEN);
        $pixMode         = SubscriptionService::pixMode();
        $whStatus        = json_decode((string)app_setting('asaas.webhook.status', ''), true) ?: null;
        $failedEvents    = (new WebhookEvent())->failed(20);

        $activeAdmin = 'billing';
        $pageTitle   = __t('admin.billing.title');
        require ROOT_PATH . '/views/admin/billing.php';
    }

    private function saveBilling(): never
    {
        csrf_verify();
        $me = auth_id();

        switch ($_POST['do'] ?? '') {
            case 'features':
                $price = (float)str_replace(',', '.', (string)($_POST['price'] ?? ''));
                if ($price < 1 || $price > 9999) {
                    flash('danger', __t('admin.billing.err_price'));
                    redirect('/admin/billing');
                }
                // Matriz completa enviada a cada salvar: checkbox ausente = desligado.
                $on = (array)($_POST['f'] ?? []);
                foreach ($this->report->features() as $f) {
                    foreach ([1, AdminReport::PREMIUM_PLAN_ID] as $planId) {
                        $this->report->setFeature((int)$f['id'], $planId, !empty($on[$f['id']][$planId]));
                    }
                }
                $this->report->setPremiumPrice($price);
                flash('success', __t('admin.billing.saved'));
                break;

            case 'pix_mode':
                $mode = ($_POST['pix_mode'] ?? '') === 'charge' ? 'charge' : 'automatic';
                $this->settings->set('asaas.pix_mode', $mode, $me);
                flash('success', __t('admin.billing.pix_mode_saved'));
                break;

            case 'webhook_setup':
            case 'webhook_check':
                $this->asaasWebhook(($_POST['do'] ?? '') === 'webhook_setup', $me);
                break;

            case 'reprocess':
                $result = (new WebhookProcessor())->reprocess((int)($_POST['event_id'] ?? 0));
                flash($result === 'failed' ? 'danger' : 'success', __t('admin.billing.reprocessed', ['result' => $result]));
                break;

            case 'environment':
                $env = (string)($_POST['environment'] ?? 'mock');
                $key = ['sandbox' => ASAAS_API_KEY_SANDBOX, 'production' => ASAAS_API_KEY_PRODUCTION][$env] ?? null;
                if (!in_array($env, ['mock', 'sandbox', 'production'], true) || ($env !== 'mock' && $key === '')) {
                    flash('danger', __t('admin.billing.err_env_key'));
                    redirect('/admin/billing');
                }
                $this->settings->set('asaas.environment', $env, $me);
                flash('success', __t('admin.billing.env_saved', ['env' => __t('admin.billing.env.' . $env)]));
                break;
        }
        redirect('/admin/billing');
    }

    /**
     * Confere (e, com $setup, cria ou atualiza) o webhook do OrtoFin no Asaas
     * do ambiente vigente. Chamadas só quando o admin clica: nada de consulta
     * a cada abertura do painel.
     */
    private function asaasWebhook(bool $setup, int $me): void
    {
        $env = BillingFactory::environment();
        if ($env === 'mock') {
            flash('warning', __t('admin.billing.wh_mock'));
            return;
        }
        $len = strlen(ASAAS_WEBHOOK_TOKEN);
        if ($setup && ($len < 32 || $len > 255)) {
            flash('danger', __t('admin.billing.wh_token_short'));
            return;
        }

        $url = APP_URL . '/asaas_webhook';
        try {
            $gw    = BillingFactory::gatewayFor($env);
            $found = null;
            foreach ($gw->webhooks() as $wh) {
                if (rtrim((string)($wh['url'] ?? ''), '/') === $url) {
                    $found = $wh;
                    break;
                }
            }
            if ($setup) {
                $body = [
                    'name'        => 'OrtoFin',
                    'url'         => $url,
                    'email'       => (string)(auth()['email'] ?? ''),
                    'enabled'     => true,
                    'interrupted' => false,
                    'apiVersion'  => 3,
                    'authToken'   => ASAAS_WEBHOOK_TOKEN,
                    'sendType'    => 'SEQUENTIALLY',
                    'events'      => WebhookProcessor::EVENTS,
                ];
                $found = $found ? $gw->updateWebhook((string)$found['id'], $body) : $gw->createWebhook($body);
            }
        } catch (GatewayException $e) {
            error_log('[admin] webhook Asaas: ' . $e->getMessage());
            flash('danger', __t('admin.billing.wh_failed'));
            return;
        }

        $status = $found ? [
            'id'          => (string)($found['id'] ?? ''),
            'enabled'     => (bool)($found['enabled'] ?? false),
            'interrupted' => (bool)($found['interrupted'] ?? false),
            'sendType'    => (string)($found['sendType'] ?? ''),
            'env'         => $env,
            'checked_at'  => date('Y-m-d H:i:s'),
        ] : ['missing' => true, 'env' => $env, 'checked_at' => date('Y-m-d H:i:s')];
        $this->settings->set('asaas.webhook.status', json_encode($status), $me);
        flash('success', __t($setup ? 'admin.billing.wh_saved' : 'admin.billing.wh_checked'));
    }
}
