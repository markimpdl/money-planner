<?php
// =============================================================
// OrtoFin — ConsultantController (Orto, o assistente)
// Chat com o Orto (OpenRouter) + ações confirmadas por card.
// Histórico guardado em sessão — sem persistência em DB (v1).
// =============================================================

require_once ROOT_PATH . '/services/OpenRouterService.php';
require_once ROOT_PATH . '/services/ConsultantDataService.php';
require_once ROOT_PATH . '/services/ConsultantActionService.php';
require_once ROOT_PATH . '/services/ProjectionService.php';
require_once ROOT_PATH . '/services/ExchangeRateService.php';
require_once ROOT_PATH . '/services/EntryValidator.php';
require_once ROOT_PATH . '/models/Income.php';
require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/models/LlmUsage.php';

class ConsultantController
{
    /** Máximo de mensagens guardadas na sessão (10 pares user/assistant) */
    private const MAX_HISTORY = 20;

    /** Comprimento máximo de cada mensagem do usuário */
    private const MAX_MSG_LEN = 1000;

    // ----------------------------------------------------------
    // Ações públicas
    // ----------------------------------------------------------

    /** GET / padrão — renderiza a página do Orto */
    public function index(): void
    {
        $userId          = auth_id();
        $actions         = new ConsultantActionService($userId);
        $history         = $_SESSION['consultant_history'] ?? [];
        $pendingProposal = $this->decorateProposal($actions->pendingProposal(), $actions->pendingSummary());
        $pendingOptions  = $this->optionsFor($actions->pendingSummary());
        $side            = $this->sideData($userId);
        $firstName       = trim(explode(' ', (string)(auth()['name'] ?? ''))[0] ?? '');
        $prefill         = mb_substr(trim((string)($_GET['q'] ?? '')), 0, self::MAX_MSG_LEN);
        $chips           = array_map(fn($i) => __t("orto.chip.{$i}"), range(1, 5));
        $activePage      = 'consultant';
        $pageTitle       = __t('consultant.title');
        $pageCss         = ['orto'];
        require ROOT_PATH . '/views/consultant/index.php';
    }

    /** GET action=token — CSRF novo para a fila offline reenviar um pedido guardado. */
    public function token(): void
    {
        $this->jsonResponse(['csrf' => csrf_token()]);
    }

    /** POST action=send — endpoint AJAX, retorna JSON */
    public function send(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError(405, 'Method not allowed');
        }

        csrf_verify();

        $raw     = trim($_POST['message'] ?? '');
        $message = mb_substr($raw, 0, self::MAX_MSG_LEN);

        if ($message === '') {
            $this->jsonResponse(['reply' => '', 'csrf' => csrf_token()]);
        }

        // ── Camada 1: blocklist PHP (zero custo de API) ──────
        if ($this->isOffTopic($message)) {
            $reply = __t('consultant.off_topic');
            $this->remember($message, $reply);
            $this->jsonResponse(['reply' => $reply, 'csrf' => csrf_token()]);
        }

        $userId  = auth_id();
        $history = $_SESSION['consultant_history'] ?? [];

        // Limite diário por plano (painel administrativo; 0 = sem limite).
        $limit = $this->dailyLimit();
        try {
            $usedToday = (new LlmUsage())->messagesToday($userId);
        } catch (Throwable $e) {
            $usedToday = 0; // tabela da migration 020 ausente: não bloqueia o Orto
        }
        if ($limit > 0 && $usedToday >= $limit) {
            $this->jsonResponse(['reply' => __t('consultant.daily_limit', ['n' => $limit]), 'csrf' => csrf_token()]);
        }
        LlmUsage::recordMessage($userId);

        // ── Camada 2: ações (cadastrar/remover) ──────────────
        $actions = new ConsultantActionService($userId);
        $result  = $actions->shouldHandle($message) ? $actions->handle($message, $history) : null;

        if ($result !== null) {
            $summary            = $actions->pendingSummary();
            $result['proposal'] = $this->decorateProposal($result['proposal'] ?? null, $summary);
            $result['options']  = empty($result['proposal']) ? $this->optionsFor($summary) : [];
            $this->remember($message, $result['reply']);
            $this->jsonResponse($result + ['csrf' => csrf_token()]);
        }

        // ── Camada 3: OpenRouter com contexto do usuário ─────
        $history[] = ['role' => 'user', 'content' => $message];

        $lang        = $this->detectLanguage($message);
        $userContext = $userId ? (new ConsultantDataService($userId))->buildContext() : '';
        $reply       = (new OpenRouterService())->chat($history, $lang, $userContext);

        // Só a camada 2 grava. Modelos free às vezes respondem "pronto,
        // cadastrei" mesmo assim; nesse caso a resposta é trocada.
        if (self::claimsSavedAction($reply)) {
            error_log('[Consultant] chat livre afirmou ter gravado; resposta substituída. Msg: ' . mb_substr($message, 0, 120));
            $reply = __t('consultant.action.not_done');
        }

        $this->remember($message, $reply);
        $this->jsonResponse(['reply' => $reply, 'csrf' => csrf_token()]);
    }

    /**
     * POST action=confirm — executa a proposta exibida no card (endpoint AJAX).
     * `cid` é um token único gerado no navegador por confirmação: se o mesmo
     * pedido chegar de novo (fila offline reenviando depois de uma resposta
     * perdida), devolve o resultado guardado em vez de gravar outra vez.
     */
    public function confirm(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError(405, 'Method not allowed');
        }
        csrf_verify();

        $userId   = auth_id();
        $token    = (string)($_POST['token'] ?? '');
        $choiceId = isset($_POST['choice']) ? (int)$_POST['choice'] : null;
        $cid      = (string)($_POST['cid'] ?? '');
        $cid      = preg_match('/^[A-Za-z0-9_-]{16,64}$/', $cid) ? $cid : '';

        $done = $this->confirmedTokens($userId);
        if ($cid !== '' && isset($done[$cid])) {
            $this->jsonResponse($done[$cid]['r'] + [
                'duplicate' => true,
                'side_html' => $this->sideHtml($userId),
                'csrf'      => csrf_token(),
            ]);
        }

        $actions = new ConsultantActionService($userId);
        $summary = $actions->pendingSummary();
        $result  = $actions->confirm($token, $choiceId);
        $saved   = array_key_exists('audit_id', $result);

        // Depois de gravar receita/despesa, a nova sobra do mês (mesmo número do painel).
        if ($saved && $summary !== null && $summary['entity'] !== 'asset') {
            $side = $this->sideData($userId);
            $result['reply'] .= "\n\n" . __t('orto.surplus_now', ['month' => $side['month'], 'amount' => $side['sobra']]);
        }
        $result['saved'] = $saved;

        $this->remember(null, $result['reply']);
        if ($cid !== '') {
            $this->storeConfirmed($userId, $cid, $result);
        }

        $this->jsonResponse($result + [
            'side_html' => $this->sideHtml($userId),
            'csrf'      => csrf_token(),
        ]);
    }

    /** POST action=cancel — descarta a proposta exibida no card (endpoint AJAX). */
    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError(405, 'Method not allowed');
        }
        csrf_verify();

        $result = (new ConsultantActionService(auth_id()))->cancel();
        $this->remember(null, $result['reply']);
        $this->jsonResponse($result + ['csrf' => csrf_token()]);
    }

    /**
     * GET action=debug — diagnóstico da integração (apenas usuário autenticado).
     * Remover ou restringir após resolver problemas de produção.
     */
    public function debug(): void
    {
        $key   = defined('OPENROUTER_API_KEY') ? OPENROUTER_API_KEY : '';
        $keyOk = strlen($key) > 10;

        $result = [
            'api_key_defined' => $keyOk,
            'api_key_preview' => $keyOk ? substr($key, 0, 12) . '...' : '(vazio)',
            'model_configured'=> defined('OPENROUTER_MODEL') ? OPENROUTER_MODEL : '(não definido)',
            'curl_available'  => function_exists('curl_init'),
            'free_models'     => [],
            'chat_test'       => null,
        ];

        if (!$keyOk || !function_exists('curl_init')) {
            $this->jsonResponse($result);
        }

        // ── 1. Lista modelos gratuitos disponíveis ────────────
        $ch = curl_init('https://openrouter.ai/api/v1/models');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $key],
        ]);
        $body = curl_exec($ch);

        if ($body) {
            $models = json_decode($body, true)['data'] ?? [];
            $free   = [];
            foreach ($models as $m) {
                $id = $m['id'] ?? '';
                // Modelos gratuitos: têm ":free" no id OU pricing zero
                $pricingFree = isset($m['pricing']['prompt']) && (float)$m['pricing']['prompt'] === 0.0;
                if (str_ends_with($id, ':free') || $pricingFree) {
                    $free[] = $id;
                }
            }
            sort($free);
            $result['free_models'] = $free;
        }

        // ── 2. Testa o modelo configurado ────────────────────
        $model   = defined('OPENROUTER_MODEL') ? OPENROUTER_MODEL : '';
        $payload = json_encode([
            'model'      => $model,
            'messages'   => [['role' => 'user', 'content' => 'Hi']],
            'max_tokens' => 5,
        ]);

        $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
            ],
        ]);
        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);

        $result['chat_test'] = [
            'model'      => $model,
            'http_code'  => $httpCode,
            'curl_error' => $curlErr ?: null,
            'ok'         => $httpCode === 200,
            'error'      => $httpCode !== 200 ? (json_decode($body, true)['error']['message'] ?? $body) : null,
        ];

        $this->jsonResponse($result);
    }

    /** POST action=clear — limpa o histórico e redireciona */
    public function clear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/consultant');
        }
        csrf_verify();
        unset($_SESSION['consultant_history']);
        (new ConsultantActionService(auth_id()))->clear();
        redirect('/consultant');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    /** Quantas confirmações recentes guardar para a idempotência (por usuário). */
    private const CONFIRMED_KEEP = 50;
    private const CONFIRMED_TTL  = 86400;

    /** @return array<string,array{t:int,r:array}> confirmações recentes do usuário, já sem as vencidas */
    private function confirmedTokens(int $userId): array
    {
        $all  = $_SESSION['orto_confirmed'][$userId] ?? [];
        $keep = array_filter(
            is_array($all) ? $all : [],
            fn($row) => is_array($row) && ($row['t'] ?? 0) > time() - self::CONFIRMED_TTL
        );
        $_SESSION['orto_confirmed'][$userId] = $keep;
        return $keep;
    }

    private function storeConfirmed(int $userId, string $cid, array $result): void
    {
        $done       = $this->confirmedTokens($userId);
        $done[$cid] = ['t' => time(), 'r' => $result];
        if (count($done) > self::CONFIRMED_KEEP) {
            $done = array_slice($done, -self::CONFIRMED_KEEP, null, true);
        }
        $_SESSION['orto_confirmed'][$userId] = $done;
    }

    /**
     * Ajusta o card para a tela nova: valor no formato da moeda e, quando a
     * moeda não é a base, o valor convertido para AED ao lado.
     */
    private function decorateProposal(?array $proposal, ?array $summary): ?array
    {
        if ($proposal === null) {
            return null;
        }
        $proposal['confirm_label'] = $proposal['kind'] === 'create' ? __t('consultant.action.confirm') : __t('orto.remove');

        if ($summary === null || $summary['kind'] !== 'create' || !$summary['ready']) {
            return $proposal;
        }
        $f      = $summary['fields'];
        $key    = $summary['entity'] === 'asset' ? 'value' : 'amount';
        $amount = $f[$key] ?? null;
        $cur    = (string)($f['currency'] ?? '');
        if (!is_numeric($amount) || $cur === '') {
            return $proposal;
        }

        $value = money((float)$amount, $cur);
        if ($cur !== BASE_CURRENCY) {
            $value .= ' · ' . money($this->projection()->toAed((float)$amount, $cur), BASE_CURRENCY);
        }
        $label = __t("consultant.field.{$key}");
        foreach ($proposal['rows'] as $i => $row) {
            if (($row[0] ?? null) === $label) {
                $proposal['rows'][$i][1] = $value;
            }
        }
        return $proposal;
    }

    /**
     * Opções clicáveis para o que falta na proposta (moeda, categoria, tipo
     * de patrimônio). Só a primeira lacuna com lista fechada; o texto da
     * opção é enviado como mensagem, como se o usuário tivesse digitado.
     *
     * @return string[]
     */
    private function optionsFor(?array $summary): array
    {
        if ($summary === null || $summary['ready'] || $summary['kind'] !== 'create') {
            return [];
        }
        foreach ($summary['missing'] as $field) {
            switch ($field) {
                case 'currency':
                    return EntryValidator::CURRENCIES;
                case 'category':
                    return array_values(array_map('__t', Expense::categories()));
                case 'asset_type':
                    return array_values(array_map('__t', Asset::types()));
            }
        }
        return [];
    }

    private ?ProjectionService $projection = null;

    private function projection(): ProjectionService
    {
        return $this->projection ??= new ProjectionService();
    }

    /**
     * Lateral: sobra do mês (ProjectionService::monthTotals, mesmo número do
     * painel) e lançamentos cadastrados hoje.
     */
    private function sideData(int $userId): array
    {
        $proj    = $this->projection();
        $rate    = $proj->getRate();
        $totals  = $proj->currentMonthTotals($userId);
        $display = (string)($_SESSION['display_currency'] ?? BASE_CURRENCY);
        $month   = __t('month.long.' . (int)date('n'));

        $approx = null;
        if ($display !== BASE_CURRENCY) {
            $approx = money((new ExchangeRateService())->fromAed($totals['saldo'], $display, $rate), $display);
        }

        $rows  = [];
        foreach ((new Income())->createdToday($userId) as $r) {
            $rows[] = ['type' => 'in', 'row' => $r];
        }
        foreach ((new Expense())->createdToday($userId) as $r) {
            $rows[] = ['type' => 'out', 'row' => $r];
        }
        usort($rows, fn($a, $b) => strcmp((string)$b['row']['created_at'], (string)$a['row']['created_at']));

        $categories = Expense::categories();
        $items = [];
        foreach ($rows as ['type' => $type, 'row' => $r]) {
            $meta = [$type === 'in' ? __t('orto.today_income') : __t($categories[$r['category'] ?? ''] ?? 'expense.cat.other')];
            $meta[] = date('H:i', strtotime((string)$r['created_at']));
            if (!empty($r['person_name'])) {
                $meta[] = $r['person_name'];
            }
            if (($r['source'] ?? '') === 'consultant') {
                $meta[] = __t('origin.via_orto');
            }
            $cur     = (string)$r['currency'];
            $items[] = [
                'desc' => (string)$r['description'],
                'meta' => implode(' · ', $meta),
                'val'  => ($type === 'in' ? '+' : '−') . money((float)$r['amount'], $cur),
                'aed'  => $cur !== BASE_CURRENCY ? money($proj->toAed((float)$r['amount'], $cur), BASE_CURRENCY) : '',
            ];
        }

        $rateList = [];
        foreach (['BRL', 'USD', 'EUR', 'GBP', 'INR'] as $c) {
            $perAed = (float)($rate[strtolower($c) . '_to_aed'] ?? 0);
            if ($perAed > 0) {
                $rateList[] = currency_symbol($c) . ' ' . num_fmt(1 / $perAed, 4);
            }
        }

        return [
            'month'     => $month,
            'sobra'     => money($totals['saldo'], BASE_CURRENCY),
            'sobra_neg' => $totals['saldo'] < 0,
            'approx'    => $approx,
            'income'    => money($totals['income'], BASE_CURRENCY),
            'expense'   => money($totals['expense'], BASE_CURRENCY),
            'todayDate' => __t('orto.day_month', ['d' => date('j'), 'm' => __t('month.long.' . (int)date('n'))]),
            'today'     => $items,
            'rateDate'  => date_fmt($rate['rate_date'] ?? null),
            'rateList'  => implode(' · ', $rateList),
        ];
    }

    /** HTML da lateral (mesma partial da página), para atualizar depois de gravar. */
    private function sideHtml(int $userId): string
    {
        $side = $this->sideData($userId);
        ob_start();
        require ROOT_PATH . '/views/consultant/_side.php';
        return (string)ob_get_clean();
    }

    /** Guarda o turno no histórico da sessão, com tamanho máximo (descarta os mais antigos). */
    private function remember(?string $userMessage, string $reply): void
    {
        $history = $_SESSION['consultant_history'] ?? [];
        if ($userMessage !== null) {
            $history[] = ['role' => 'user', 'content' => $userMessage];
        }
        $history[] = ['role' => 'assistant', 'content' => $reply];

        if (count($history) > self::MAX_HISTORY) {
            $history = array_slice($history, -self::MAX_HISTORY);
        }
        $_SESSION['consultant_history'] = $history;
    }

    /**
     * Blocklist conservadora — apenas tópicos claramente fora de finanças.
     * O escopo agora inclui finanças em geral, economia e dados do usuário,
     * então a blocklist é mais estreita que antes.
     * Regra: só bloquear o óbvio; deixar o LLM recusar o resto via system prompt.
     */
    /** A resposta do chat livre diz que cadastrou/removeu algo? (o chat livre não grava nada) */
    public static function claimsSavedAction(string $reply): bool
    {
        return (bool)preg_match(
            '/\b(cadastrei|registrei|adicionei|incluí|lancei|anotei|removi|excluí|apaguei|salvei|'
            . '(foi|est[aá]|ficou|j[aá] est[aá]) (devidamente )?(cadastrad|registrad|adicionad|inclu[ií]d|lan[cç]ad|anotad|removid|exclu[ií]d|apagad|salv)\w*|'
            . "i(\'ve| have)? (added|recorded|registered|saved|removed|deleted)|(has been|was) (added|recorded|registered|saved|removed|deleted))\\b/iu",
            $reply
        );
    }

    private function isOffTopic(string $msg): bool
    {
        $patterns = [
            // Política e governo (não financeiro)
            '/\b(pol[ií]tica eleitoral|presidente da rep[uú]blica|elei[çc][ãa]o presidencial|partido pol[ií]tico|congresso nacional|politics|president election|government party)\b/i',
            // Esportes e entretenimento
            '/\b(futebol|basquete|vôlei|olimp[ií]ada|soccer|basketball|olympics|nba|nfl|fifa|campeonato|torneio)\b/i',
            // Culinária — só quando inequívoco (evita bloquear "receita de dividendos", etc.)
            '/\breceita de (bolo|frango|arroz|feij[ãa]o|massa de pizza|carne assada|peixe grelhado)\b/i',
            '/\b(como cozinhar|ingredientes para fazer|modo de preparo)\b/i',
            // Entretenimento / celebridades
            '/\b(novela|s[eé]rie de tv|filme|ator|atriz|cantor|banda musical|show de)\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $msg)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detecta o idioma da mensagem do usuário pela mensagem em si,
     * independente do idioma da interface (session lang).
     * Retorna 'pt' ou 'en'.
     */
    private function detectLanguage(string $msg): string
    {
        // Caracteres exclusivos do português
        if (preg_match('/[ãõçáéíóúâêôàü]/u', $msg)) {
            return 'pt';
        }

        // Palavras comuns em português que não existem em inglês
        if (preg_match('/\b(você|voce|não|nao|sim|meu|minha|meus|minhas|como|qual|quais|tenho|quero|preciso|pode|para|isso|esse|essa|estou|saldo|despesa|receita|reserva|patrimônio|patrimonio|orçamento|orcamento)\b/iu', $msg)) {
            return 'pt';
        }

        // Palavras comuns em inglês
        if (preg_match('/\b(what|how|why|when|where|my|your|can|could|should|would|have|has|the|this|that|please|tell|show|give|help|analyze|analysis)\b/i', $msg)) {
            return 'en';
        }

        // Fallback: idioma da sessão
        return $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
    }


    private function dailyLimit(): int
    {
        $premium = (int)($_SESSION['user']['plan_id'] ?? 1) === 2;
        return $premium
            ? (int)app_setting('llm.daily_limit.premium', 300)
            : (int)app_setting('llm.daily_limit.free', 30);
    }

    private function jsonResponse(array $data): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function jsonError(int $code, string $message): never
    {
        http_response_code($code);
        $this->jsonResponse(['error' => $message, 'csrf' => csrf_token()]);
    }
}
