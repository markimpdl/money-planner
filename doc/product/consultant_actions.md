# Spec — Lançamentos em linguagem natural via Consultor IA

**Status:** ⏸️ Rascunho — a refinar antes de quebrar em stories
**Módulo pai:** Consultor Financeiro (IA) · `/consultant.php`
**Data:** 2026-04-21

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

## Arquitetura (a refinar)

### Abordagem 1 — Tool use / Function calling nativo da LLM

A OpenRouter já aceita function calling no formato OpenAI. O system prompt descreve as funções disponíveis (`create_income`, `create_expense`, `request_missing_info`, `confirm_preview`) e a LLM devolve um JSON estruturado. O backend valida e executa.

**Prós:** padrão moderno, LLM entende intenção melhor, response parseável sem heurística.
**Contras:** depende de modelo com suporte a tools (nem todo modelo gratuito da OpenRouter tem), custo de tokens maior.

### Abordagem 2 — Structured JSON output via prompt engineering

System prompt instrui a LLM a sempre responder no formato:

```json
{
  "intent": "propose_income|propose_expense|ask_missing|confirm|chat",
  "proposal": { ... },
  "missing": [...],
  "message_to_user": "..."
}
```

Backend parseia o JSON e executa conforme `intent`.

**Prós:** funciona em qualquer modelo; simples de debugar.
**Contras:** LLM pode furar o formato; precisa fallback quando parse falha.

### Abordagem 3 — Híbrida (recomendada inicialmente)

Começa com Abordagem 2 (structured output), deixa o código preparado pra migrar pra function calling quando formalizar um modelo premium no Consultor.

---

## Impacto em código existente

- `services/OpenRouterService.php` — ganha suporte a system prompts estruturados e parsing de retorno
- `services/ConsultantDataService.php` — contexto enviado precisa incluir: categorias de despesa válidas, moedas suportadas, pessoas cadastradas (pra a IA sugerir se o usuário mencionar nome)
- `controllers/ConsultantController.php` — novo estado de sessão: "pendente de confirmação" com o payload proposto
- `models/Income.php` / `models/Expense.php` — campo `source` novo (migration numerada)
- `views/consultant/index.php` — renderizar preview do lançamento como card destacado quando `intent=confirm`

---

## Perguntas abertas (decidir antes do story breakdown)

- **Modelo LLM** — continuar no `openai/gpt-oss-120b:free` ou exigir modelo premium pra esta feature (ex.: `anthropic/claude-haiku-4-5`, `openai/gpt-4o-mini`)?
- **Feature gate** — isso entra como feature Premium (`consultant_actions` em `features`) ou fica liberado para Free?
- **Suporte a edição** — só `create` na v1, ou também `update`/`delete` via conversa?
- **Histórico** — guardar o histórico da conversa (pra a IA ter contexto multi-turno) ou manter stateless como hoje? Stateless dificulta o missing-info loop; provavelmente precisamos guardar pelo menos o turno anterior em sessão.
- **Multi-turno** — o preview chega depois de N turnos. A sessão do PHP aguenta (sim — já usamos `$_SESSION['consultant_last_reply']`). Definir quanto tempo de estado persiste.
- **Idioma** — o prompt/preview respondem no idioma preferido do usuário (`$_SESSION['lang']`)? Sim, por padrão.

---

## Próximos passos

1. Revisar esta spec com o PO e responder as "perguntas abertas"
2. Escolher abordagem (1, 2, ou 3)
3. Rodar `/story-breakdown` pra gerar épico "Consultant Actions" com stories de infraestrutura (parser, preview flow, migração `source`) e stories de entidade (create_income, create_expense)
4. Implementar incrementalmente, começando por `create_expense` (caso de uso mais comum)

---

## Status

- [x] Rascunho inicial
- [ ] Revisado pelo PO
- [ ] Perguntas abertas resolvidas
- [ ] Aprovado para story breakdown
