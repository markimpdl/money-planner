<?php
// =============================================================
// Money Planner v2 — ConsultantController
// Chat com o consultor financeiro (OpenRouter).
// Histórico guardado em sessão — sem persistência em DB (v1).
// =============================================================

require_once ROOT_PATH . '/services/OpenRouterService.php';
require_once ROOT_PATH . '/services/ConsultantDataService.php';
require_once ROOT_PATH . '/services/ConsultantActionService.php';

class ConsultantController
{
    /** Máximo de mensagens guardadas na sessão (10 pares user/assistant) */
    private const MAX_HISTORY = 20;

    /** Comprimento máximo de cada mensagem do usuário */
    private const MAX_MSG_LEN = 1000;

    // ----------------------------------------------------------
    // Ações públicas
    // ----------------------------------------------------------

    /** GET / padrão — renderiza a página do chat */
    public function index(): void
    {
        $history         = $_SESSION['consultant_history'] ?? [];
        $pendingProposal = (new ConsultantActionService(auth_id()))->pendingProposal();
        $activePage      = 'consultant';
        $pageTitle  = __t('consultant.title');
        require ROOT_PATH . '/views/consultant/index.php';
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
            $this->jsonResponse([
                'reply' => $this->refusalMessage(),
                'csrf'  => csrf_token(),
            ]);
        }

        $userId  = auth_id();
        $history = $_SESSION['consultant_history'] ?? [];

        // ── Camada 2: ações (cadastrar/remover) ──────────────
        $actions = new ConsultantActionService($userId);
        $result  = $actions->shouldHandle($message) ? $actions->handle($message, $history) : null;

        if ($result !== null) {
            $this->remember($message, $result['reply']);
            $this->jsonResponse($result + ['csrf' => csrf_token()]);
        }

        // ── Camada 3: OpenRouter com contexto do usuário ─────
        $history[] = ['role' => 'user', 'content' => $message];

        $lang        = $this->detectLanguage($message);
        $userContext = $userId ? (new ConsultantDataService($userId))->buildContext() : '';
        $reply       = (new OpenRouterService())->chat($history, $lang, $userContext);

        $this->remember($message, $reply);
        $this->jsonResponse(['reply' => $reply, 'csrf' => csrf_token()]);
    }

    /** POST action=confirm — executa a proposta exibida no card (endpoint AJAX). */
    public function confirm(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError(405, 'Method not allowed');
        }
        csrf_verify();

        $token    = (string)($_POST['token'] ?? '');
        $choiceId = isset($_POST['choice']) ? (int)$_POST['choice'] : null;

        $result = (new ConsultantActionService(auth_id()))->confirm($token, $choiceId);
        $this->remember(null, $result['reply']);
        $this->jsonResponse($result + ['csrf' => csrf_token()]);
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
        curl_close($ch);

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
        curl_close($ch);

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
            redirect('/consultant.php');
        }
        csrf_verify();
        unset($_SESSION['consultant_history']);
        (new ConsultantActionService(auth_id()))->clear();
        redirect('/consultant.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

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

    private function refusalMessage(): string
    {
        $lang = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
        return $lang === 'en'
            ? 'I can only answer questions about finance and Money Planner.'
            : 'Só posso responder sobre finanças e o Money Planner.';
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
