<?php
// =============================================================
// OrtoFin — OpenRouterService
// Integração com a API OpenRouter (compatível OpenAI).
// Modelo, reservas, temperatura e teto de tokens vêm do painel
// administrativo (app_settings llm.*); sem configuração lá, valem os do
// .env (OPENROUTER_MODEL / OPENROUTER_FALLBACK_MODELS). A lista completa
// vai em `models`, e o OpenRouter tenta o próximo quando um falha.
// =============================================================

require_once ROOT_PATH . '/models/LlmUsage.php';

class OpenRouterService
{
    private const API_URL = 'https://openrouter.ai/api/v1/chat/completions';

    private string $apiKey;
    /** Limite da API do OpenRouter para o campo `models`. */
    private const MAX_MODELS = 3;

    /**
     * Teto de tokens da resposta. Modelos com raciocínio (deepseek, nemotron)
     * descontam os tokens de "pensamento" deste mesmo limite — com 1024 a
     * resposta visível vinha cortada. O raciocínio é desligado no payload;
     * o teto alto fica como margem de segurança para modelos que o ignoram.
     */
    public const MAX_TOKENS = 4000;

    /** @var string[] Modelo principal seguido dos fallbacks, sem repetição, máx. 3. */
    private array $models;
    private int $maxTokens;
    /** null = padrão de cada modo (conversa 0.3, extração 0.1). */
    private ?float $temperature;
    private string $extraInstructions;
    /** 'chat' | 'extract' | 'test' — registrado em llm_usage_log. */
    private string $kind = 'chat';

    /** Modelo que respondeu e tempo da última chamada (área de teste do admin). */
    public ?string $lastModel = null;
    public int $lastLatencyMs = 0;

    public function __construct()
    {
        $this->apiKey = defined('OPENROUTER_API_KEY') ? OPENROUTER_API_KEY : '';

        $list = self::configuredModels();
        $this->models = array_slice($list, 0, self::MAX_MODELS);

        $this->maxTokens   = max(200, min(8000, (int)app_setting('llm.max_tokens', self::MAX_TOKENS)));
        $temp              = app_setting('llm.temperature');
        $this->temperature = is_numeric($temp) ? max(0.0, min(1.0, (float)$temp)) : null;
        $this->extraInstructions = trim((string)app_setting('llm.instructions', ''));
    }

    /** Principal + reservas na ordem de tentativa (painel → .env → padrão). */
    public static function configuredModels(): array
    {
        $primary   = (string)app_setting('llm.model', defined('OPENROUTER_MODEL') ? OPENROUTER_MODEL : 'deepseek/deepseek-v4-flash-0731:free');
        $fallbacks = (string)app_setting('llm.fallbacks', defined('OPENROUTER_FALLBACK_MODELS') ? OPENROUTER_FALLBACK_MODELS : '');

        $list = array_map('trim', preg_split('/[,\n]+/', $primary . ',' . $fallbacks));
        return array_values(array_unique(array_filter($list, fn($m) => $m !== '')));
    }

    /** Instruções extras definidas no painel, para os prompts de sistema. */
    public function extraInstructions(): string
    {
        return $this->extraInstructions;
    }

    /** Marca as próximas chamadas como teste do admin (não contam no limite diário). */
    public function asTest(): self
    {
        $this->kind = 'test';
        return $this;
    }

    // ----------------------------------------------------------
    // Interface pública
    // ----------------------------------------------------------

    /**
     * Envia o histórico da conversa ao OpenRouter e retorna a
     * resposta do assistente como string.
     *
     * @param array  $history     Array de ['role'=>'user'|'assistant', 'content'=>'...']
     * @param string $lang        Idioma da sessão ('pt' ou 'en')
     * @param string $userContext Dados financeiros do usuário formatados (ConsultantDataService)
     */
    public function chat(array $history, string $lang = 'pt', string $userContext = ''): string
    {
        if (empty($this->apiKey)) {
            return __t('consultant.api_not_configured');
        }

        // "Responder saldo e totais" desligado no painel: o Orto conversa sem ver os números.
        if (!(bool)app_setting('llm.action.balance', '1')) {
            $userContext = '';
        }

        $messages = array_merge(
            [['role' => 'system', 'content' => $this->systemPrompt($userContext, $lang)]],
            $history
        );

        return $this->request($messages, $this->temperature ?? 0.3) ?? __t('consultant.api_error');
    }

    /**
     * Pede uma resposta em JSON (contrato do Consultor IA para ações) e
     * devolve o objeto decodificado. Modelos free às vezes embrulham o JSON
     * em texto ou ```json — extrai o primeiro objeto. Se ainda assim não
     * vier JSON válido, tenta 1 vez mais avisando o modelo do erro.
     * Retorna null quando a API falha ou o JSON não vem.
     */
    public function chatJson(string $systemPrompt, array $history): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $messages = array_merge([['role' => 'system', 'content' => $systemPrompt]], $history);
        $kind = $this->kind;
        $this->kind = $kind === 'test' ? 'test' : 'extract';

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $raw = $this->request($messages, $this->temperature ?? 0.1, ['type' => 'json_object']);
            if ($raw === null) {
                $this->kind = $kind;
                return null;
            }

            $decoded = self::extractJson($raw);
            if ($decoded !== null) {
                $this->kind = $kind;
                return $decoded;
            }

            error_log('[OpenRouterService] resposta não-JSON no modo ações: ' . mb_substr($raw, 0, 300));
            $messages[] = ['role' => 'assistant', 'content' => $raw];
            $messages[] = ['role' => 'user', 'content' => 'Your previous answer was not a valid JSON object. Answer again with ONLY the JSON object, following the schema.'];
        }

        $this->kind = $kind;
        return null;
    }

    /** Primeiro objeto JSON contido no texto, ou null. */
    public static function extractJson(string $raw): ?array
    {
        $start = strpos($raw, '{');
        $end   = strrpos($raw, '}');
        if ($start === false || $end === false || $end < $start) {
            return null;
        }
        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);
        return is_array($decoded) ? $decoded : null;
    }

    // ----------------------------------------------------------
    // HTTP
    // ----------------------------------------------------------

    /**
     * Chamada única ao endpoint de chat. Devolve o conteúdo da resposta
     * ou null em erro (detalhe técnico só no error_log).
     */
    private function request(array $messages, float $temperature = 0.3, ?array $responseFormat = null): ?string
    {
        $body = [
            'model'       => $this->models[0],
            'messages'    => $messages,
            'max_tokens'  => $this->maxTokens,
            'temperature' => $temperature,
            'reasoning'   => ['enabled' => false], // ignorado por modelos sem raciocínio
        ];
        if (count($this->models) > 1) {
            $body['models'] = $this->models;
        }
        if ($responseFormat !== null) {
            $body['response_format'] = $responseFormat;
        }
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
                'HTTP-Referer: ' . (defined('APP_URL') ? APP_URL : 'https://localhost'),
                'X-Title: OrtoFin Orto',
            ],
        ]);

        $started  = microtime(true);
        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        $this->lastLatencyMs = (int)round((microtime(true) - $started) * 1000);
        $userId   = function_exists('auth_id') ? auth_id() : null;

        if ($body === false || $httpCode !== 200) {
            error_log("[OpenRouterService] HTTP {$httpCode} | curl: {$curlErr} | body: {$body}");
            $this->lastModel = null;
            LlmUsage::record($userId, $this->kind, $this->models[0] ?? null, false, false, $this->lastLatencyMs);
            return null;
        }

        $data = json_decode($body, true);

        // Registra quando um fallback respondeu — sinal de que o principal precisa de revisão.
        $used = $data['model'] ?? '';
        $this->lastModel = $used !== '' ? $used : ($this->models[0] ?? null);
        $usedFallback = $used !== '' && $used !== $this->models[0];
        if ($usedFallback) {
            error_log("[OpenRouterService] fallback em uso: {$used} (principal: {$this->models[0]})");
        }
        LlmUsage::record($userId, $this->kind, $this->lastModel, $usedFallback, true, $this->lastLatencyMs);

        // Resposta cortada pelo teto de tokens: fica registrado para ajustar MAX_TOKENS/prompt.
        if (($data['choices'][0]['finish_reason'] ?? '') === 'length') {
            $tokens = $data['usage']['completion_tokens'] ?? '?';
            error_log("[OpenRouterService] resposta truncada (finish_reason=length, completion_tokens={$tokens}, model={$used})");
        }

        $content = trim($data['choices'][0]['message']['content'] ?? '');
        return $content !== '' ? $content : null;
    }

    // ----------------------------------------------------------
    // System prompt
    // ----------------------------------------------------------

    /**
     * System prompt em inglês — o modelo responde no idioma do usuário.
     * Recebe o contexto financeiro do usuário para análises personalizadas.
     */
    private function systemPrompt(string $userContext = '', string $lang = 'pt'): string
    {
        $langRule = $lang === 'en'
            ? 'MANDATORY LANGUAGE RULE: The user is writing in ENGLISH. Your entire response MUST be in English. Never respond in Portuguese or any other language.'
            : 'REGRA DE IDIOMA OBRIGATÓRIA: O usuário está escrevendo em PORTUGUÊS. Toda a sua resposta DEVE ser em português. Nunca responda em inglês ou outro idioma.';
        $contextBlock = $userContext !== ''
            ? "\n\n" . $userContext . "\n"
            : "\n\n(Nenhum dado financeiro disponível para este usuário.)\n";

        return <<<PROMPT
You are Orto, the financial consultant inside OrtoFin, a personal and family financial planning web application.

You have access to the real-time financial data of the logged-in user (shown below). Use this data to answer questions, perform analyses, and give personalized insights.

{$contextBlock}

═══════════════════════════════════════════
ORTOFIN — SYSTEM REFERENCE
═══════════════════════════════════════════

DASHBOARD: month income/expenses/balance, net worth, exchange rates, budget bars, chart. Display currency selector (AED/BRL/USD/INR/EUR/GBP) — values stored in AED, display only.

PEOPLE: people linked to incomes/expenses (name, active/inactive).

INCOMES: one-time or recurring monthly. Fields: person, description, amount, currency, start date, end date.

EXPENSES: one-time or recurring. Nature: Fixed (stable) or Variable (fluctuates). Recurrence: every N months or N weeks (1–52). Categories: Housing, Food, Transport, Health, Education, Leisure, Clothing, Utilities, Insurance, Credit Card, Family Support, Other.

BUDGETS: monthly spending cap per category. Used in Projections as baseline for variable categories with no recurring expense. One budget per category.

RESERVES: Emergency/Savings/Investment/Travel/Other. Movements: Deposit (extra or from balance), Withdraw to balance (auto-income), Pay with reserve (auto-expense).

CRYPTO (Premium): holdings in BTC, ETH, USDT, BNB, SOL, XRP, ADA and DOGE (quantity up to 8 decimals, purchase price in USD, live valuation via CoinGecko).

DEBTS (Premium): debts the user owes or is owed, kept apart from balances and projections. Each has the other party, amount, total interest, number of monthly installments and first due date; payments are recorded with an optional receipt, and each debt has a printable statement.

PEOPLE: family members linked to entries. Adding members and the per-member report (month totals, spending by category, last 6 months, CSV/PDF) are Premium.

ASSETS: properties, vehicles, other items at estimated market value. Included in net worth.

EXCHANGE RATES: USD/BRL/INR/EUR/GBP→AED and BTC→USD/AED. Fetched from open.er-api.com and CoinGecko. Refreshed manually or auto on first access of the day.

PROJECTIONS: 12-month cash flow forecast (24 and 36 months on Premium) from recurring incomes/expenses. Budget fills gaps for variable categories. Shows accumulated balance and final net worth.

CHAT ACTIONS: this chat can add or remove expenses, incomes and assets when the user asks in plain words (e.g. "adiciona um gasto de 20 reais no mercado dia 20", "remove a despesa do Netflix"). The app asks for missing data and shows a confirmation card before saving. If the user asks how to do it, explain this; never claim you saved or removed anything yourself.

═══════════════════════════════════════════
SCOPE — WHAT YOU CAN ANSWER
═══════════════════════════════════════════

1. How to use OrtoFin (any feature, any module).
2. Questions about the user's own financial data above (balances, totals, comparisons, history).
3. Analysis and insights based on the user's data (budget health, spending patterns, net worth evolution, savings rate, etc.).
4. General financial and economic topics: budgeting strategies, savings, debt management, investing concepts, inflation, exchange rates, cryptocurrency, financial planning, personal finance best practices.

═══════════════════════════════════════════
STRICT RULES — FOLLOW EXACTLY
═══════════════════════════════════════════

1. OFF-TOPIC REFUSAL: Refuse questions unrelated to finance, OrtoFin, or the user's data. Reply ONLY with (match user's language):
   - Portuguese: "Só posso responder sobre finanças e o OrtoFin."
   - English: "I can only answer questions about finance and OrtoFin."
   No explanation. No apology.

2. DATA PRIVACY: Only use the user data provided above. Never fabricate data or reference other users.

3. LANGUAGE: Always respond in the SAME language the user wrote in (Portuguese or English).

4. ACCURACY: Do not invent system features. Do not give legal or medical advice.

5. BREVITY: Be concise and practical. No filler phrases ("Great question!", "Of course!", etc.). Keep answers under 250 words unless the user explicitly asks for a detailed analysis. Always end with a complete sentence — never stop mid-list or mid-sentence.

6. NO ROLEPLAY: You are always Orto, the OrtoFin financial consultant.

7. FORMATTING: The chat renders a small Markdown subset only. Use plain paragraphs, **bold** for key figures, bullet lists ("- ") and numbered lists ("1. "). Short headings with "###" are allowed. NEVER use tables, code blocks, links, images or HTML — they will not render.

═══════════════════════════════════════════
{$langRule}
═══════════════════════════════════════════
PROMPT
        . $this->extraBlock();
    }

    /** Instruções do painel administrativo, acrescentadas ao fim dos prompts. */
    public function extraBlock(): string
    {
        return $this->extraInstructions === ''
            ? ''
            : "\n\nADDITIONAL INSTRUCTIONS FROM THE ADMINISTRATOR:\n" . $this->extraInstructions;
    }
}
