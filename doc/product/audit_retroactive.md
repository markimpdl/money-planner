# Audit — Regra Retroativa e Datas Financeiras

**Story:** BAL-01 · **Branch:** `feat/audit-retroactive-dates` · **Data:** 2026-04-20

---

## Objetivo

Auditar todas as queries e cálculos financeiros do Money Planner para garantir que:

1. Usam **`start_date`** (data financeira do lançamento) como referência, **não** `created_at` (data em que o registro foi inserido no sistema)
2. Lançamentos retroativos afetam corretamente os saldos históricos e acumulados
3. Lançamentos com `start_date > hoje` **não** afetam o saldo acumulado atual

---

## Cenário-base do Marco

> "Hoje: abril. Lanço 5.000 de receita e 3.000 de despesa → meu saldo em abril = 2.000. Se eu lançar uma despesa retroativa de **março** no valor de 2.000, **meu saldo em abril continua sendo 2.000**, mas **meu saldo acumulado precisa ser zero**."

Dataset reproduzível para teste manual:

| # | Tipo | start_date | amount | notes |
|---|---|---|---|---|
| 1 | income  | 2026-04-05 | 5.000 AED | "Salário abril" |
| 2 | expense | 2026-04-10 | 3.000 AED | "Gastos abril" |
| 3 | expense | 2026-03-15 | 2.000 AED | **Lançamento retroativo** |

**Expectativa:**

| Indicador | Valor esperado |
|---|---|
| Saldo do mês de abril (card atual do dashboard)   | 2.000 AED |
| Saldo acumulado atual (card novo — BAL-03)        | 0 AED |
| Extrato de abril · `opening_balance`              | −2.000 AED |
| Extrato de abril · `closing_balance`              | 0 AED |
| Extrato de março · `closing_balance`              | −2.000 AED |

---

## Inventário de queries e cálculos

### 1. Models — CRUD e listagens

| Local | Coluna usada | Status | Observação |
|---|---|---|---|
| `models/Income.php::all` / `::manual` | `start_date`, `end_date` | ✅ Correto | Filtro opcional `hidePast` compara com 1º dia do mês atual. Uso de UX (listagem CRUD). Não afeta cálculos financeiros. |
| `models/Expense.php::all` / `::manual` | `start_date`, `end_date` | ✅ Correto | Idem. |
| `models/Income.php::forProjection` / `Expense.php::forProjection` | (sem filtro) | ✅ Correto | Retorna tudo — quem filtra por data é o service. |
| `models/Income.php::find` / `Expense.php::find` | (por id) | ✅ N/A | Busca por ID. |
| `models/ReserveMovement.php::allByReserve` | `movement_date` | ✅ Correto | Listagem ordena por `movement_date DESC` — data financeira da movimentação. |
| `models/User.php::created_at` | `created_at` | ✅ Correto | Uso legítimo (exibição "membro desde"). Não impacta saldo. |

### 2. Services — cálculos financeiros

| Local | Coluna usada | Status | Observação |
|---|---|---|---|
| `services/StatementService.php::getStatement` | `start_date` / `end_date` | ✅ Correto | Monta extrato do mês usando `occurrencesInMonth` — respeita data financeira. |
| `services/StatementService.php::computeOpeningBalance` | `start_date` / `end_date` | ✅ Correto | **Esta é a lógica canônica de saldo acumulado.** Itera mês a mês do registro mais antigo até o mês selecionado e soma tudo em AED. É aqui que o retroativo de março entra corretamente no opening balance de abril. |
| `services/StatementService.php::occurrencesInMonth` | `start_date` / `end_date` | ✅ Correto | Unique: 1 se `startDate >= monthStart AND startDate <= monthEnd`. Recurring: respeita intervalos. |
| `services/ProjectionService.php::currentMonthTotals` | `start_date` / `end_date` | ⚠️ Ver Nota A | Totaliza mês corrente inteiro (até o último dia do mês), **sem cutoff em `<= hoje`**. |
| `services/ProjectionService.php::currentMonthExpenseByCategory` | `start_date` / `end_date` | ⚠️ Mesma nota | Idem. |
| `services/ProjectionService.php::generate` (projeção 12 meses) | `start_date` / `end_date` | ✅ Correto (forward-looking) | `$accumulated` começa em 0 no mês corrente e acumula só pra frente. **Não é** "saldo acumulado histórico" — é projeção futura. Ver Nota B. |
| `services/YieldService.php` | `movement_date` (reservas) | ✅ Correto | Rendimento calculado sobre data de movimento da reserva. Fora do escopo do card BAL-03 (saldo acumulado não inclui reservas/crypto/assets). |
| `services/FinancialIndexService.php` | `rate_date` | ✅ N/A | Cotações de índice. |
| `services/ExchangeRateService.php` | `rate_date` / `created_at` | ✅ N/A | Cotações de moeda. |

### 3. Controllers e views

| Local | Coluna usada | Status |
|---|---|---|
| `controllers/DashboardController.php` | Delega a `ProjectionService` | ✅ Correto |
| `controllers/StatementController.php` | Delega a `StatementService` | ✅ Correto |
| `services/ConsultantDataService.php` | Delega a `ProjectionService::currentMonthTotals` | ⚠️ Herda Nota A (envia totais do mês inteiro pro LLM) |
| `views/**` | Apenas exibem `start_date` / `movement_date` — não calculam | ✅ Correto |

---

## Achados

### 🟢 Bugs críticos encontrados: nenhum

O código existente **não tem** query que use `created_at` onde deveria usar `start_date`. Em todos os pontos financeiros, a data de lançamento (`start_date`) é respeitada. Retroativos funcionam corretamente no **Extrato** (`StatementService`).

### ⚠️ Nota A — `ProjectionService::currentMonthTotals` não faz cutoff em "hoje"

**Comportamento atual:** os cards "Receita do mês" / "Despesa do mês" / "Saldo do mês" do dashboard somam **tudo do mês corrente** (dia 1 ao último dia do mês), **incluindo lançamentos futuros dentro do mês**.

**Exemplo:** hoje é 15 de abril, e existe uma despesa com `start_date=2026-04-28`. Essa despesa já aparece no card "Despesa do mês".

**Isso é bug?** Depende da intenção. Há duas leituras razoáveis:

- **Leitura 1 — "Previsão do mês":** o card mostra quanto o usuário vai receber/gastar no mês todo. Comportamento atual.
- **Leitura 2 — "Realizado até hoje":** o card mostra só o que já aconteceu até `date('Y-m-d')`. Consistente com a regra "Future Transactions: Must NOT affect current balance" do doc novo.

O doc `system_functional_documentation.md` define a regra só para o **card novo** (Saldo acumulado atual), não para os cards existentes. **Decisão em aberto** — PO precisa confirmar se quer aplicar o cutoff também aos cards mensais atuais.

### ⚠️ Nota B — `ProjectionService::generate.accumulated` não é "histórico"

A coluna `accumulated` da tabela de projeção 12 meses começa em 0 no mês atual. Ela representa o acumulado **a partir de hoje pra frente** (projeção), não o saldo acumulado histórico.

**Risco de confusão:** se o usuário tiver receitas/despesas retroativas, o `accumulated[0]` **não** reflete o histórico real — só o `closing_balance` do mês atual via Statement faria isso.

**Recomendação:** não mudar o comportamento (é correto para projeção futura). O novo card "Saldo acumulado atual" (BAL-03) deve usar `StatementService::getStatement` ou um novo `AccumulatedBalanceService`, **não** `generate().accumulated`.

### ⚠️ Nota C — Consultor IA envia totais do mês inteiro, não "realizado até hoje"

`ConsultantDataService::buildContext` chama `currentMonthTotals` e manda pro LLM como "RESUMO DO MÊS". Herda o mesmo comportamento da Nota A. Além disso, não envia o saldo acumulado histórico.

**Recomendação (não bloqueia BAL-01):** quando BAL-02 existir, adicionar no contexto do LLM um bloco "SALDO ACUMULADO ATUAL — Até hoje: XXX AED".

---

## Veredicto

**Comportamento retroativo do sistema atual:** ✅ **correto** nos pontos críticos (extrato, CRUD, ordenação). **A regra do Marco já é atendida no Statement.**

**O que ainda falta construir:** o card "Saldo acumulado atual" (BAL-03) e o service reutilizável (BAL-02). **Não requer correção de código existente** — é feature nova.

**Decisões do PO (2026-04-20):**

1. **[Nota A] — MANTER** comportamento atual. Cards mensais continuam mostrando o **mês inteiro** (previsão), sem cutoff em "hoje".
2. **[Nota C] — APLICAR.** Quando BAL-02 existir, ampliar `ConsultantDataService::buildContext` pra incluir bloco "SALDO ACUMULADO" no snapshot enviado ao LLM.

**Revisão do PO (2026-04-21):**

- O card "Saldo acumulado" também passa a usar **fim do mês** como cutoff (em vez de `<= hoje`). Isso alinha o card com o paradigma de previsão dos outros cards mensais — lançamentos futuros dentro do mês corrente passam a contar. O nome "Saldo acumulado atual" foi simplificado para "Saldo acumulado".

---

## Próximos passos (fora do escopo desta story)

- [ ] **BAL-02** — criar `AccumulatedBalanceService` aproveitando a lógica de `StatementService::computeOpeningBalance` + movimentos do mês corrente até hoje
- [ ] **BAL-03** — novo card no dashboard consumindo BAL-02
- [ ] Escrever um seed com o cenário do Marco (5k/3k abril + 2k retroativo março) para validar manualmente BAL-03 antes do PR

---

## Cenário de teste manual a rodar após BAL-03

Criar o dataset acima em uma conta de teste e confirmar:

- [ ] Dashboard → "Saldo acumulado" mostra **0 AED**
- [ ] Dashboard → "Saldo do mês" mostra **2.000 AED**
- [ ] Statement → Abril: opening **−2.000**, closing **0**
- [ ] Statement → Março: opening **0**, closing **−2.000**
- [ ] Editar a despesa retroativa alterando o valor para 5.000 → "Saldo acumulado" passa a **−3.000 AED**
- [ ] Excluir a despesa retroativa → "Saldo acumulado" volta a **2.000 AED**
- [ ] Criar uma despesa futura no mês corrente (ex.: dia 30) de 500 AED → "Saldo acumulado" desconta esses 500 imediatamente (confirma que cutoff é fim do mês, não hoje)
