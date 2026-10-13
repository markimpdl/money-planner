# Spec — Lançamentos em linguagem natural via Consultor IA

**Status:** ✅ Implementado (v1 ampliada) — 2026-10-13
**Módulo pai:** Consultor Financeiro (IA) · `/consultant.php`
**Depende de:** ~~[LLM Resilience](./llm_resilience.md)~~ — dispensado: o fallback nativo do OpenRouter (`models[]`, PRs #129–#131) cobre a v1
**Data:** 2026-04-21 (decisões fechadas com PO) · revisado 2026-10-13

> **Revisão 2026-10-13 — o que mudou em relação ao rascunho abaixo**
>
> - **Escopo ampliado:** CREATE **e DELETE** de receitas, despesas **e patrimônio** (`assets`).
> - **Confirmação por card**, não por texto interpretado pelo LLM: o preview vem com botões Confirmar/Cancelar (`consultant.php?action=confirm|cancel`, CSRF + token de uso único). "sim"/"cancela" digitados também funcionam, tratados em PHP sem LLM.
> - **Quem decide o que falta é o PHP**, não o LLM: o LLM só extrai `intent` + `fields`/`target`; `ConsultantActionService` acumula os campos na sessão, calcula os obrigatórios faltantes e valida com `EntryValidator` (as mesmas regras dos formulários, extraídas dos controllers).
> - **Remoção:** o LLM descreve o alvo (texto/valor/data); o PHP busca no banco do usuário (`Income|Expense|Asset::search`). 1 resultado → card de exclusão; vários → card com escolha; nenhum → aviso. Lançamentos `auto_generated` (reservas) não são removíveis pelo chat. Recorrente remove a série inteira (o card avisa).
> - **Desfazer:** sucesso mostra botão Desfazer (10s, `/undo.php`). `UndoService` passou a suportar `asset`.
> - **Rastreabilidade:** migration `017_consultant_source.sql` — `source ENUM('manual','consultant')` em `incomes`, `expenses`, `assets` e `audit_log`.
> - **Pré-filtro de custo:** a chamada JSON extra ao LLM só acontece quando a mensagem tem verbo de ação (adicionar, remover, gastei, recebi…) ou há proposta em aberto; o resto vai direto para o chat normal.
> - **Feature gate:** `consultant.php` hoje não chama `require_feature('ai_consultor')` — o chat inteiro está aberto a qualquer plano. Fica como está até decidir o gate do Consultor como um todo.


---

## Problema

Hoje o Consultor IA (`/consultant.php`) **apenas responde perguntas**. O usuário precisa ir até `/incomes.php` ou `/expenses.php` e preencher formulário pra cadastrar lançamentos — mesmo quando a informação já foi descrita em linguagem natural na conversa com a IA.

## Proposta

Permitir que o usuário **cadastre receitas e despesas conversando** com o Consultor. A IA interpreta a intenção, confirma o que entendeu, pergunta o que falta, mostra um preview do lançamento e pede confirmação antes de persistir.

### Exemplo de fluxo (ideal)

```
Usuário: "Quero incluir uma nova despesa mensal de R$ 10 a partir de hoje, que vai durar 10 meses."

IA:
  Entendi:
  - Tipo: Despesa recorrente (mensal)
  - Valor: R$ 10,00
  - Início: 21/04/2026
  - Término: 21/02/2027 (10 meses)
  - Categoria: ? (preciso que você escolha)
  - Descrição: ? (preciso que você descreva)

  Qual categoria? Sugestões: Moradia, Alimentação, Transporte, Saúde, ...
  Como você quer chamar essa despesa?

Usuário: "Spotify, lazer"

IA:
  📋 Preview do lançamento:
    Tipo:       Despesa recorrente
    Descrição:  Spotify
    Categoria:  Lazer
    Natureza:   Variável (padrão)
    Valor:      R$ 10,00
    Início:     21/04/2026
    Término:    21/02/2027
    Pessoa:     — (nenhuma)
    Auto-gerado: não

  Confirma o cadastro? [Sim] [Editar] [Cancelar]

Usuário: "Sim"

IA: ✅ Despesa "Spotify" cadastrada com sucesso. Você pode vê-la em /expenses.php.
```

---

## Regras

### R1 — Entidades suportadas nesta v1

- Receitas (`incomes`)
- Despesas (`expenses`)

**Fora do escopo v1:** reservas, movimentações de reserva, crypto, assets, budgets, pessoas.

### R2 — Segurança e isolamento

- Toda ação é sempre sobre o **usuário logado** (`auth_id()`). A IA **nunca** pode ser levada a criar registro pra outro usuário, mesmo que o prompt peça.
- A IA **nunca** executa a persistência diretamente — ela apenas **propõe** uma ação estruturada; o backend PHP valida, confirma com o usuário e persiste usando os mesmos models existentes (`Income::create`, `Expense::create`), que já aplicam todas as validações.
- O usuário **deve** confirmar explicitamente antes da persistência. Resposta ambígua (ex.: "ok", "pode") vale como confirmação. "Não", "cancelar", "espera" cancelam.

### R3 — Missing-info loop

Enquanto faltar informação obrigatória pra criar o registro, a IA:

- Resume o que entendeu
- Pergunta **apenas o que falta**
- **Não** inventa categoria, descrição, data ou valor

Campos obrigatórios por entidade:

| Entidade | Obrigatório |
|---|---|
| Income  | `description`, `amount`, `currency`, `entry_type`, `start_date` |
| Expense | `description`, `amount`, `currency`, `category`, `entry_type`, `expense_nature`, `start_date` |

Campos opcionais com default sensato:

| Campo | Default sugerido |
|---|---|
| `currency`        | `AED` (ou a moeda de exibição do usuário) |
| `entry_type`      | `unique` se não foi dito "mensal/recorrente" |
| `expense_nature`  | `variable` se a categoria não for obviamente fixa (housing/utilities → `fixed`) |
| `recurrence_unit` | `month` quando `entry_type=recurring` |
| `recurrence_interval` | `1` |
| `person_id`       | `null` |
| `end_date`        | calculado a partir de "duração" se mencionada ("10 meses") |

### R4 — Preview obrigatório antes de persistir

Mesmo que todos os campos estejam preenchidos na primeira mensagem, a IA **sempre** mostra o preview e espera confirmação. Nunca cria direto.

### R5 — Idempotência e erro

- Se a persistência falhar (ex.: `PDOException`), a IA devolve mensagem genérica ao usuário e registra detalhe em `error_log`
- Se o usuário mandar a mesma intenção 2x em sequência, a IA não recria — avisa que já existe um lançamento recente com descrição/valor iguais (janela de ~2 min)

### R6 — Auditoria

Lançamentos criados via consultor devem ser identificáveis posteriormente:

- Opção simples: anotar no campo `description` um sufixo invisível? **Não** — polui dados
- Opção melhor: nova coluna `source ENUM('manual','consultant','recurrence','reserve_movement') NOT NULL DEFAULT 'manual'` em `incomes` e `expenses`
- Preserva compatibilidade com o campo `auto_generated` existente (que é mais específico: "gerado por movimento de reserva ou recorrência expandida")

### R7 — Limites

- Limitar a **1 lançamento por turno de conversa**. Se o usuário disser "cadastra 3 despesas", a IA processa uma de cada vez, confirmando cada uma.
- Timeout de sessão de cadastro: se o usuário abandonar no meio (sem confirmar), o estado pendente é descartado após 15 min

---

## Arquitetura escolhida — Abordagem 2 (JSON estruturado via prompt)

System prompt instrui a LLM a **sempre** responder em JSON com este schema:

```json
{
  "intent": "chat" | "propose_income" | "propose_expense" | "ask_missing" | "confirm",
  "proposal": {
    "type": "income" | "expense",
    "description": "string",
    "amount": number,
    "currency": "AED|BRL|USD|INR|EUR|GBP",
    "category": "housing|food|transport|...",
    "expense_nature": "fixed|variable",
    "entry_type": "unique|recurring",
    "recurrence_unit": "month|week",
    "recurrence_interval": 1,
    "start_date": "YYYY-MM-DD",
    "end_date": "YYYY-MM-DD | null",
    "person_id": "int | null"
  },
  "missing": ["category", "description", ...],
  "message_to_user": "texto no idioma do usuário"
}
```

Backend PHP (`ConsultantController`) parseia o JSON e roteia conforme `intent`.

**Por que essa abordagem:**

- Funciona em **qualquer modelo** — incluindo os gratuitos que não suportam tool use nativo
- Compatível com o sistema de fallback de modelos (ver `llm_resilience.md`) — se trocar de modelo no meio da conversa, o contrato continua o mesmo
- Simples de debugar (string JSON dá pra logar)
- Migração futura pra tool use nativo é straightforward se trocar modelo pago

### Táticas de confiabilidade

Como modelos gratuitos às vezes quebram o formato, o código implementa várias camadas:

1. **Prompt com exemplos few-shot** — o system prompt inclui 3-4 exemplos de input/output válidos
2. **Retry com correção** — se `json_decode` falhar, reenvia com prompt "sua resposta anterior não era JSON válido. Refaça seguindo o schema. [resposta anterior]". Até 2 retries.
3. **Validação semântica** — além do JSON válido, valida que `currency` está no enum, `start_date` é data ISO, `category` é uma das permitidas. Se falhar, entra em `ask_missing` com a mensagem "não entendi bem, pode repetir?"
4. **Fallback entre modelos** — se o modelo atual falhou nos 2 retries, a próxima chamada já tenta o próximo modelo na fila (via `llm_resilience`)
5. **Degradação graciosa** — se todos os modelos falharem, o chat responde em modo texto puro ("desculpe, não consegui processar agora, tenta novamente em alguns minutos") sem crashar
6. **Sanity check no preview** — mesmo com JSON válido, valida 1 última vez antes de persistir (defesa em profundidade)

---

## Impacto em código existente

- `services/OpenRouterService.php` — ganha suporte a system prompts estruturados e parsing de retorno
- `services/ConsultantDataService.php` — contexto enviado precisa incluir: categorias de despesa válidas, moedas suportadas, pessoas cadastradas (pra a IA sugerir se o usuário mencionar nome)
- `controllers/ConsultantController.php` — novo estado de sessão: "pendente de confirmação" com o payload proposto
- `models/Income.php` / `models/Expense.php` — campo `source` novo (migration numerada)
- `views/consultant/index.php` — renderizar preview do lançamento como card destacado quando `intent=confirm`

---

## Decisões fechadas (2026-04-21)

| Pergunta | Decisão |
|---|---|
| **Modelo LLM** | Continuar com modelos **gratuitos** da OpenRouter. Default sugerido: `google/gemma-4-31b-it:free` (melhor instrução-following entre os free). Fallback entre modelos pelo sistema de resiliência (`llm_resilience.md`). |
| **Feature gate** | `ai_consultor` — **o mesmo** gate do chat atual. Chat e ações fazem parte do mesmo recurso Premium. Sem novo gate. |
| **Escopo v1** | Apenas **CREATE** para `incomes` e `expenses`. Sem edit, sem delete. Busca já é coberta pelo contexto financeiro atual enviado ao LLM. |
| **Multi-turno** | Via `$_SESSION['consultant_state']` — guarda a proposta em andamento entre turnos. Expira em 15 min de ociosidade. |
| **Histórico da conversa** | Últimos 6 turnos armazenados em `$_SESSION['consultant_history']` e reenviados a cada request (pra a LLM lembrar do contexto). |
| **Idioma** | Sempre respeita `$_SESSION['lang']` (pt/en). System prompt escolhido conforme idioma. |

---

## Próximos passos

1. ✅ Decisões fechadas com PO
2. Fechar spec de dependência: [LLM Resilience](./llm_resilience.md) (sistema de fallback de modelos)
3. Implementar épico **LLM Resilience primeiro** (infraestrutura de fallback + admin UI)
4. Rodar `/story-breakdown` pra gerar épico **Consultant Actions** com stories:
   - INFRA-01: contrato JSON + parser + retry-on-parse-failure em `OpenRouterService`
   - INFRA-02: migration `source ENUM` em `incomes` e `expenses`
   - INFRA-03: estado de sessão (`consultant_state`, `consultant_history`) + timeout
   - ACT-01: fluxo `propose_expense` + preview + confirm + persist
   - ACT-02: fluxo `propose_income` (reaproveita ACT-01)
   - UX-01: view do preview como card destacado na conversa
   - I18N-01: chaves pt/en para mensagens da IA
5. Implementar na ordem, começando por INFRA → ACT-01 (expense é o caso mais comum) → ACT-02

---

## Status

- [x] Rascunho inicial
- [x] Revisado pelo PO
- [x] Perguntas abertas resolvidas
- [x] ~~Spec de dependência (`llm_resilience.md`) aprovada~~ — dispensada (ver revisão 2026-10-13)
- [x] Implementado (branch `feat/consultant-actions`)
