<?php
// =============================================================
// Money Planner v2 — ConsultantController
// Chat com o consultor financeiro (OpenRouter).
// Histórico guardado em sessão — sem persistência em DB (v1).
// =============================================================

require_once ROOT_PATH . '/services/OpenRouterService.php';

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
        $history    = $_SESSION['consultant_history'] ?? [];
        $activePage = 'consultant';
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

        // ── Camada 2: OpenRouter (system prompt reforça escopo)
        $history   = $_SESSION['consultant_history'] ?? [];
        $history[] = ['role' => 'user', 'content' => $message];

        $lang  = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
        $reply = (new OpenRouterService())->chat($history, $lang);

        $history[] = ['role' => 'assistant', 'content' => $reply];

        // Mantém o histórico com tamanho máximo (descarta mais antigos)
        if (count($history) > self::MAX_HISTORY) {
            $history = array_slice($history, -self::MAX_HISTORY);
        }

        $_SESSION['consultant_history'] = $history;

        $this->jsonResponse(['reply' => $reply, 'csrf' => csrf_token()]);
    }

    /**
     * GET action=debug — diagnóstico da integração (apenas usuário autenticado).
     * Remover ou restringir após resolver problemas de produção.
     */
    public function debug(): void
    {
        $key    = defined('OPENROUTER_API_KEY') ? OPENROUTER_API_KEY : '(constante não definida)';
        $model  = defined('OPENROUTER_MODEL')   ? OPENROUTER_MODEL   : '(constante não definida)';
        $keyOk  = strlen($key) > 10;

        $result = [
            'api_key_defined'  => $keyOk,
            'api_key_preview'  => $keyOk ? substr($key, 0, 12) . '...' : $key,
            'model'            => $model,
            'curl_available'   => function_exists('curl_init'),
        ];

        // Faz chamada mínima à API para verificar conectividade
        if ($keyOk && function_exists('curl_init')) {
            $payload = json_encode([
                'model'      => $model,
                'messages'   => [
                    ['role' => 'user', 'content' => 'Hi'],
                ],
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

            $result['http_code']  = $httpCode;
            $result['curl_error'] = $curlErr ?: null;
            $result['response']   = $body ? json_decode($body, true) : null;
        }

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
        redirect('/consultant.php');
    }

    // ----------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------

    /**
     * Blocklist conservadora — apenas casos óbvios e inequívocos.
     * Falsos negativos são aceitáveis; o system prompt lida com o resto.
     * Falsos positivos são inaceitáveis (bloqueiam perguntas legítimas).
     */
    private function isOffTopic(string $msg): bool
    {
        $patterns = [
            // Política e governo
            '/\b(pol[ií]tica|presidente|elei[çc][ãa]o|governo|partido|congresso|senado|politics|president|election|government party)\b/i',
            // Saúde e medicina
            '/\b(doen[çc]a|rem[ée]dio|m[ée]dico|hospital|vacina|cirurgia|disease|medicine|doctor|vaccine|surgery)\b/i',
            // Esportes
            '/\b(futebol|basquete|vôlei|olimp[ií]ada|soccer|basketball|olympics|nba|nfl|fifa)\b/i',
            // Culinária (expressão completa para evitar "receita de" em contexto financeiro)
            '/receita de (bolo|frango|arroz|feij[ãa]o|massa|carne|peixe)|como cozinhar|ingredientes para/i',
            // Conhecimento geral / geografia / história não financeira
            '/\b(capital d[ao] |quando nasceu|quem foi |tell me about|what is the capital of)\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $msg)) {
                return true;
            }
        }

        return false;
    }

    private function refusalMessage(): string
    {
        $lang = $_SESSION['lang'] ?? DEFAULT_LANGUAGE;
        return $lang === 'en'
            ? 'I can only answer questions about Money Planner.'
            : 'Só posso responder dúvidas sobre o Money Planner.';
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
