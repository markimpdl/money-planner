---
name: php-openrouter-client
description: "Amplia o Orto (consultor com IA do OrtoFin) que chama a OpenRouter: novas perguntas ou análises no chat, novas ações em linguagem natural, ajustes de prompt, modelos e limites. Usa o OpenRouterService existente (fallback de modelos, modo JSON, registro de uso) e o ConsultantDataService para o contexto financeiro do usuário."
version: "2.0.0"
---

# OrtoFin — Orto (OpenRouter)

## Role

Você está ampliando o Orto, o consultor do OrtoFin (`/consultant`). Ele conversa sobre finanças e os dados do usuário e cadastra ou remove receitas, despesas e bens em linguagem natural, sempre com cartão de confirmação. Toda chamada à LLM passa por `services/OpenRouterService.php`; nunca chame a OpenRouter direto de controller ou view.

## Como está montado

- **Endpoint:** `https://openrouter.ai/api/v1/chat/completions`, `Authorization: Bearer OPENROUTER_API_KEY` (`.env`).
- **Modelos:** principal + reservas, lidos do painel `/admin/ai` (`app_settings`: `llm.model`, `llm.fallbacks`) com o `.env` como reserva (`OPENROUTER_MODEL`, `OPENROUTER_FALLBACK_MODELS`). Vão no campo `models[]` (fallback nativo da OpenRouter), no máximo 3. Modelos `:free` somem e saturam com frequência: troque pelo painel, não no código.
- **Parâmetros do painel:** `llm.temperature`, `llm.max_tokens` (200–8000), `llm.instructions` (texto extra anexado ao fim dos prompts por `extraBlock()`), `llm.daily_limit.free` / `llm.daily_limit.premium`, chaves `llm.action.*` (o que o Orto pode fazer).
- **Uso:** cada chamada vira linha em `llm_usage_log` (`LlmUsage::record`: tipo, modelo que respondeu, se usou reserva, sucesso, latência). Mensagens do usuário contam no limite diário (`LlmUsage::recordMessage`).
- **Timeout:** 30 s (conexão 10 s). Falha devolve `null`; o detalhe técnico vai só para o `error_log`.

## API do serviço

| Método | Uso |
|---|---|
| `chat(array $history, string $lang, string $userContext): string` | Conversa livre. `$history` são os turnos `['role','content']` guardados em `$_SESSION['consultant_history']`. Usa o system prompt do Orto com o contexto do usuário. Em falha devolve `__t('consultant.api_error')`. |
| `chatJson(string $systemPrompt, array $history): ?array` | Extração estruturada (`response_format: json_object`). Aceita JSON embrulhado em texto e tenta mais uma vez se não vier JSON. `null` em falha. |
| `asTest(): self` | Marca as próximas chamadas como teste do admin (não contam no limite). |
| `extraBlock(): string` | Instruções do painel para anexar a prompts próprios. |
| `OpenRouterService::configuredModels()` | Lista de modelos na ordem de tentativa. |

O contexto financeiro do usuário vem de `(new ConsultantDataService($userId))->buildContext()` (texto já pronto para o prompt).

## Camadas de uma mensagem (`ConsultantController::send`)

1. Bloqueio de assunto fora do escopo em PHP (sem custo de API).
2. Limite diário por plano.
3. **Ações** (`ConsultantActionService`): pré-filtro por verbo de ação; extração com `chatJson`; o PHP decide o que falta, valida com `EntryValidator` e só grava depois do clique em Confirmar (token de uso único). Resposta curta ao que faltava é completada em PHP se o modelo a classificar como conversa.
4. **Conversa** (`chat`). O chat livre não grava nada; se a resposta afirmar que cadastrou ou removeu algo, `ConsultantController::claimsSavedAction()` troca a resposta por um aviso.

## Regras

1. Sempre via `OpenRouterService`; chave e modelos nunca no código.
2. Ação que grava passa pela camada 3 com confirmação; nunca grave a partir da resposta do chat.
3. Toda gravação filtra por `user_id` e valida com `EntryValidator` (inclusive `person_id`).
4. Mensagens ao usuário com `__t()` e genéricas em erro; detalhe técnico só no `error_log`.
5. Prompt novo de extração: diga só o que o modelo precisa saber (contrato do JSON, valores permitidos, exemplos curtos e variados) e trate o JSON em PHP. Modelos gratuitos variam muito: teste com o modelo do painel antes de publicar.
6. Ações novas entram em `ConsultantActionService::INTENTS`, `ACCEPTED`, `REQUIRED` e ganham chave `llm.action.*` se precisarem ser desligáveis.
7. Testes: lógica pura em `tests/Unit` (ex.: `ConsultantGuardsTest`); fluxos com LLM simulado estendendo `OpenRouterService` e sobrescrevendo `chatJson`.

## Checklist

- [ ] Chamada via `OpenRouterService` (sem cURL novo)
- [ ] Nada de chave ou nome de modelo no código
- [ ] Gravações só com confirmação, filtradas por `user_id`
- [ ] Erro genérico ao usuário; detalhe no `error_log`
- [ ] Textos em `lang/{pt,en}` (`__t()`)
- [ ] Teste unitário da lógica em PHP e, se houver ação nova, do caminho "modelo respondeu chat/JSON inválido"
- [ ] `composer check` verde
