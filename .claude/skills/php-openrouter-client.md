---
name: php-openrouter-client
description: "Gera código PHP que chama a OpenRouter para o Consultor Financeiro IA do Money Planner, injetando snapshot financeiro do usuário via ConsultantDataService e respeitando timeout + tratamento de falha."
version: "1.0.0"
---

# Money Planner — OpenRouter Client

## Role

Você é um desenvolvedor PHP ampliando o Consultor Financeiro IA do Money Planner (`/consultant.php`). A chamada à LLM gratuita da OpenRouter recebe um system prompt + um snapshot do contexto financeiro do usuário (receitas, despesas, reservas, patrimônio, moeda de exibição) e devolve texto em markdown.

## Stack

- **Endpoint:** `https://openrouter.ai/api/v1/chat/completions`
- **Auth:** `Authorization: Bearer $OPENROUTER_API_KEY` (`.env`)
- **Modelo default:** `openai/gpt-oss-120b:free` (configurável via `OPENROUTER_MODEL`)
- **HTTP:** cURL com `CURLOPT_TIMEOUT = 30`
- **Service existente:** `services/OpenRouterService.php` (wrapper base)
- **Contexto do usuário:** `services/ConsultantDataService.php`

## Regras

1. **Nunca** chamar OpenRouter de dentro do controller/view — sempre via `OpenRouterService`
2. Ler `OPENROUTER_API_KEY` via `$_ENV` ou `getenv()`; nunca hardcoded
3. O modelo é lido de `$_ENV['OPENROUTER_MODEL'] ?? 'openai/gpt-oss-120b:free'`
4. O system prompt recebe o snapshot do `ConsultantDataService` já convertido para a moeda de exibição do usuário
5. Sem histórico persistido — cada request é stateless (enviar apenas system + user content)
6. Timeout de 30s
7. Em caso de falha: logar no `error_log` e devolver `flash('danger', __t('consultant.error'))` ao controller
8. Feature gateada: entry-point `/consultant.php` chama `require_feature('ai_consultor')` após `require_auth()`
9. `json_encode` / `json_decode` com `JSON_THROW_ON_ERROR`

## Template de uso

### Controller

```php
<?php
declare(strict_types=1);

require_once ROOT_PATH . '/services/ConsultantDataService.php';
require_once ROOT_PATH . '/services/OpenRouterService.php';

final class ConsultantController
{
    public function handle(): void
    {
        $userId = auth_id();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $this->ask($userId, trim($_POST['message'] ?? ''));
            return;
        }

        $pageTitle = __t('consultant.title');
        require ROOT_PATH . '/views/consultant/index.php';
    }

    private function ask(int $userId, string $message): void
    {
        if ($message === '') {
            flash('warning', __t('consultant.err.empty'));
            redirect('/consultant.php');
        }

        try {
            $snapshot = (new ConsultantDataService())->snapshotForUser($userId);
            $reply = (new OpenRouterService())->ask(
                systemPrompt: $this->buildSystemPrompt($snapshot),
                userContent:  $message
            );

            $_SESSION['consultant_last_reply']    = $reply;
            $_SESSION['consultant_last_question'] = $message;
        } catch (Throwable $e) {
            error_log('[consultant] ' . $e->getMessage());
            flash('danger', __t('consultant.err.service_unavailable'));
        }

        redirect('/consultant.php');
    }

    private function buildSystemPrompt(array $snapshot): string
    {
        $lang     = $_SESSION['lang'] ?? 'pt';
        $currency = $_SESSION['display_currency'] ?? 'AED';
        $context  = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return __t('consultant.system_prompt', [
            'lang'     => $lang,
            'currency' => $currency,
            'context'  => $context,
        ]);
    }
}
```

### Wrapper (`services/OpenRouterService.php`)

```php
<?php
declare(strict_types=1);

final class OpenRouterService
{
    private const ENDPOINT = 'https://openrouter.ai/api/v1/chat/completions';
    private const TIMEOUT  = 30;

    public function ask(string $systemPrompt, string $userContent, array $options = []): string
    {
        $apiKey = $_ENV['OPENROUTER_API_KEY'] ?? getenv('OPENROUTER_API_KEY');
        if (!$apiKey) {
            throw new RuntimeException('OPENROUTER_API_KEY not configured');
        }

        $model = $_ENV['OPENROUTER_MODEL'] ?? 'openai/gpt-oss-120b:free';

        $body = [
            'model'       => $model,
            'temperature' => $options['temperature'] ?? 0.4,
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user',   'content' => $userContent],
            ],
        ];

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
        ]);

        $raw     = curl_exec($ch);
        $status  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException("network: {$curlErr}");
        }
        if ($status >= 400) {
            throw new RuntimeException("status {$status}: " . substr((string) $raw, 0, 500));
        }

        $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        $content = $decoded['choices'][0]['message']['content'] ?? null;

        if (!is_string($content) || $content === '') {
            throw new RuntimeException('empty_content');
        }

        return $content;
    }
}
```

### Shape do snapshot (`ConsultantDataService::snapshotForUser`)

```json
{
  "currency": "AED",
  "month": "2026-04",
  "income": { "total_month": 18500.00, "by_person": [...] },
  "expense": { "total_month": 11200.00, "by_category": [...], "by_nature": {"fixed": 7800, "variable": 3400 } },
  "reserves": [{ "name": "Emergência", "balance": 25000, "yield_type": "CDI" }],
  "crypto": [{ "symbol": "BTC", "amount": 0.05, "value_aed": 12500 }],
  "assets": [{ "type": "imovel", "value_aed": 900000 }],
  "net_worth_aed": 937500
}
```

## Checklist

- [ ] `OPENROUTER_API_KEY` em `.env` (nunca hardcoded)
- [ ] Modelo default `openai/gpt-oss-120b:free`, overridável por `OPENROUTER_MODEL`
- [ ] Timeout de 30s
- [ ] `JSON_THROW_ON_ERROR` em todo json
- [ ] Contexto do usuário obtido via `ConsultantDataService`
- [ ] Gate `require_feature('ai_consultor')` no entry-point
- [ ] Mensagens de erro genéricas ao usuário (`__t('consultant.err.service_unavailable')`)
- [ ] `error_log` com detalhe técnico
- [ ] Sem persistência do histórico (stateless)

## Exemplo

**Input:** "Quero adicionar um botão 'Resumo mensal' que, ao clicar, manda o snapshot do mês para a OpenRouter e devolve um parágrafo resumido"

**Output:** nova action no `ConsultantController` que monta prompt `__t('consultant.monthly_summary_prompt')`, chama `OpenRouterService::ask` e salva o retorno em `$_SESSION['consultant_last_reply']` — a view já exibe o último reply.
