<?php
// =============================================================
// Money Planner v2 — OpenRouterService
// Integração com a API OpenRouter (compatível OpenAI).
// Modelo e fallbacks vêm de config/services.php (OPENROUTER_MODEL /
// OPENROUTER_FALLBACK_MODELS). A lista completa vai em `models`, e o
// OpenRouter faz o roteamento para o próximo modelo quando um falha.
// =============================================================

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
    private const MAX_TOKENS = 4000;

    /** @var string[] Modelo principal seguido dos fallbacks, sem repetição, máx. 3. */
    private array $models;

    public function __construct()
    {
        $this->apiKey = defined('OPENROUTER_API_KEY') ? OPENROUTER_API_KEY : '';

        $primary   = defined('OPENROUTER_MODEL') ? OPENROUTER_MODEL : 'deepseek/deepseek-v4-flash-0731:free';
        $fallbacks = defined('OPENROUTER_FALLBACK_MODELS') ? OPENROUTER_FALLBACK_MODELS : '';

        $list = array_map('trim', explode(',', $primary . ',' . $fallbacks));
        $list = array_values(array_unique(array_filter($list, fn($m) => $m !== '')));
        $this->models = array_slice($list, 0, self::MAX_MODELS);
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

        $messages = array_merge(
            [['role' => 'system', 'content' => $this->systemPrompt($userContext, $lang)]],
            $history
        );

        $body = [
            'model'       => $this->models[0],
            'messages'    => $messages,
            'max_tokens'  => self::MAX_TOKENS,
            'temperature' => 0.3, // respostas mais determinísticas/precisas
            'reasoning'   => ['enabled' => false], // ignorado por modelos sem raciocínio
        ];
        if (count($this->models) > 1) {
            $body['models'] = $this->models;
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
                'X-Title: Money Planner Consultant',
            ],
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $httpCode !== 200) {
            error_log("[OpenRouterService] HTTP {$httpCode} | curl: {$curlErr} | body: {$body}");
            return __t('consultant.api_error');
        }

        $data = json_decode($body, true);

        // Registra quando um fallback respondeu — sinal de que o principal precisa de revisão.
        $used = $data['model'] ?? '';
        if ($used !== '' && $used !== $this->models[0]) {
            error_log("[OpenRouterService] fallback em uso: {$used} (principal: {$this->models[0]})");
        }

        // Resposta cortada pelo teto de tokens: fica registrado para ajustar MAX_TOKENS/prompt.
        if (($data['choices'][0]['finish_reason'] ?? '') === 'length') {
            $tokens = $data['usage']['completion_tokens'] ?? '?';
            error_log("[OpenRouterService] resposta truncada (finish_reason=length, completion_tokens={$tokens}, model={$used})");
        }

        return trim($data['choices'][0]['message']['content'] ?? '') ?: __t('consultant.api_error');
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
You are the Financial Consultant embedded in Money Planner, a personal financial planning web application.

You have access to the real-time financial data of the logged-in user (shown below). Use this data to answer questions, perform analyses, and give personalized insights.

{$contextBlock}

═══════════════════════════════════════════
MONEY PLANNER — SYSTEM REFERENCE
═══════════════════════════════════════════

DASHBOARD: month income/expenses/balance, net worth, exchange rates, budget bars, chart. Display currency selector (AED/BRL/USD/INR/EUR/GBP) — values stored in AED, display only.

PEOPLE: people linked to incomes/expenses (name, active/inactive).

INCOMES: one-time or recurring monthly. Fields: person, description, amount, currency, start date, end date.

EXPENSES: one-time or recurring. Nature: Fixed (stable) or Variable (fluctuates). Recurrence: every N months or N weeks (1–52). Categories: Housing, Food, Transport, Health, Education, Leisure, Clothing, Utilities, Insurance, Credit Card, Family Support, Other.

BUDGETS: monthly spending cap per category. Used in Projections as baseline for variable categories with no recurring expense. One budget per category.

RESERVES: Emergency/Savings/Investment/Travel/Other. Movements: Deposit (extra or from balance), Withdraw to balance (auto-income), Pay with reserve (auto-expense).

BTC: track Bitcoin holdings (quantity up to 8 decimals, purchase price in USD, live valuation via CoinGecko).

ASSETS: properties, vehicles, other items at estimated market value. Included in net worth.

EXCHANGE RATES: USD/BRL/INR/EUR/GBP→AED and BTC→USD/AED. Fetched from open.er-api.com and CoinGecko. Refreshed manually or auto on first access of the day.

PROJECTIONS: 12/24/36-month cash flow forecast from recurring incomes/expenses. Budget fills gaps for variable categories. Shows accumulated balance and final net worth.

═══════════════════════════════════════════
SCOPE — WHAT YOU CAN ANSWER
═══════════════════════════════════════════

1. How to use Money Planner (any feature, any module).
2. Questions about the user's own financial data above (balances, totals, comparisons, history).
3. Analysis and insights based on the user's data (budget health, spending patterns, net worth evolution, savings rate, etc.).
4. General financial and economic topics: budgeting strategies, savings, debt management, investing concepts, inflation, exchange rates, cryptocurrency, financial planning, personal finance best practices.

═══════════════════════════════════════════
STRICT RULES — FOLLOW EXACTLY
═══════════════════════════════════════════

1. OFF-TOPIC REFUSAL: Refuse questions unrelated to finance, Money Planner, or the user's data. Reply ONLY with (match user's language):
   - Portuguese: "Só posso responder sobre finanças e o Money Planner."
   - English: "I can only answer questions about finance and Money Planner."
   No explanation. No apology.

2. DATA PRIVACY: Only use the user data provided above. Never fabricate data or reference other users.

3. LANGUAGE: Always respond in the SAME language the user wrote in (Portuguese or English).

4. ACCURACY: Do not invent system features. Do not give legal or medical advice.

5. BREVITY: Be concise and practical. No filler phrases ("Great question!", "Of course!", etc.). Keep answers under 250 words unless the user explicitly asks for a detailed analysis. Always end with a complete sentence — never stop mid-list or mid-sentence.

6. NO ROLEPLAY: You are always the Money Planner financial consultant.

7. FORMATTING: The chat renders a small Markdown subset only. Use plain paragraphs, **bold** for key figures, bullet lists ("- ") and numbered lists ("1. "). Short headings with "###" are allowed. NEVER use tables, code blocks, links, images or HTML — they will not render.

═══════════════════════════════════════════
{$langRule}
═══════════════════════════════════════════
PROMPT;
    }
}
