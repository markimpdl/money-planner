# [Money Planner] — Sistema de Planejamento Financeiro Pessoal

## Sobre este documento

> Especificação completa do **Money Planner v2.0**, um sistema web de controle financeiro pessoal multimoeda. Documenta o que já foi construído (auth, CRUDs, extrato, planos, feature gates, módulo cripto, consultor IA) e serve como fonte única de verdade para novas demandas.

---

## Público-alvo

> Indivíduos e famílias que vivem em múltiplas moedas (expatriados, freelancers internacionais, investidores multi-ativo) e precisam consolidar receitas, despesas, reservas, patrimônio e crypto em uma única visão convertida para uma moeda base (AED).

---

## Stack técnica

- **Linguagem:** PHP 8.1+ (sem framework, arquitetura MVC caseira)
- **UI:** HTML + Bootstrap 5.3 (via CDN)
- **Banco:** MySQL 8.0+ / MariaDB 10.5+ (InnoDB + utf8mb4_unicode_ci)
- **Acesso a dados:** PDO com prepared statements em 100% das queries
- **Autenticação:** sessão nativa PHP + Remember Me (split-token sha256, 30 dias)
- **E-mail:** PHPMailer (`composer require phpmailer/phpmailer`)
- **Tabelas ricas:** jQuery DataTables (paginação, busca, ordenação)
- **Onboarding:** Intro.js via CDN
- **Cotações:** APIs públicas (exchangerate.host, CoinGecko, Banco Central BR)
- **LLM (Consultor IA):** OpenRouter (modelos gratuitos)
- **Envio de e-mail:** SMTP configurável via `.env`
- **Variáveis sensíveis:** arquivo `.env` (nunca commitado) carregado pelo `bootstrap.php`

---

## Estrutura de pastas

```
money-planner/
├── bootstrap.php             ← entry-point bootstrap (sessão, .env, configs, helpers)
├── helpers.php               ← funções globais (__t, csrf_*, flash, auth, e, can_use, require_feature)
├── assets.php / btc.php / ... ← entry points (roteamento simples 1 arquivo = 1 rota)
├── config/                   ← app.php, database.php, mail.php, services.php
├── controllers/              ← lógica de cada módulo (AuthController, ExpenseController, ...)
├── models/                   ← PDO wrappers por entidade (User, Expense, Reserve, ...)
├── services/                 ← regras de negócio compartilhadas (StatementService, YieldService, ...)
├── middleware/auth.php       ← require_auth(), require_guest(), remember-me
├── views/                    ← templates PHP renderizados pelos controllers
│   └── layouts/              ← header.php + footer.php compartilhados
├── lang/                     ← pt.php, en.php (chaves de tradução)
├── database/
│   ├── schema.sql            ← schema completo
│   └── migrations/           ← NNN_descricao.sql, aplicados na ordem
├── uploads/profile/          ← fotos de perfil (fora do versionamento)
├── doc/product/              ← este arquivo
└── .claude/                  ← settings.json + skills do projeto
```

---

## Regras de negócio fundamentais

- **Moeda base interna:** `AED` (Dirham dos Emirados). Todos os agregados e comparações convertem para AED.
- **Moedas suportadas:** AED, BRL, USD, INR, EUR, GBP.
- **Patrimônio Total (em AED)** = saldo de reservas + holdings cripto (em AED via cotação do dia) + assets (imóvel, automóvel, outros).
- **expense_nature:** `fixed` (contas recorrentes) ou `variable` (sujeita a orçamento mensal).
- **auto_generated = 1** protege `incomes` e `expenses` de edição/exclusão manual — eles foram criados por movimentação de reserva ou recorrência.
- **CSRF:** obrigatório em todos os formulários POST (`csrf_token()`, `csrf_field()`, `csrf_verify()`).
- **Senha:** `password_hash(..., PASSWORD_BCRYPT, ['cost' => 12])`.
- **Isolamento de dados:** toda query que acessa dados do usuário filtra por `user_id = :auth_id`.
- **Timezone:** `Asia/Dubai` (UTC+4).

---

## Funcionalidades

---

### [Autenticação]

**O que faz:** Registro, login, logout, recuperação de senha e Remember Me para usuários do sistema.

**Quem usa:** Todos os usuários.

**Resultado esperado:**
Tela de login/registro com validação CSRF. Após login válido, `session_regenerate_id(true)` é chamado e o `$_SESSION['user']` recebe `id, name, email, profile_photo, plan_id`. Checkbox "Lembrar de mim" emite cookie `mp_remember` com split-token (selector + raw token), válido por 30 dias, rotacionado a cada auto-login.

**Critérios de aceite:**

- CSRF em todos os formulários POST (`login`, `register`, `forgot_password`, `reset_password`)
- Senha armazenada com `password_hash` cost=12
- Recuperação de senha via token em `password_resets` (1h de validade, flag `used`)
- Remember Me com split-token SHA-256 em `remember_tokens`; hash comparado via `hash_equals()`
- Rotação de token no auto-login (token antigo é excluído antes de emitir o novo)
- Logout limpa a sessão, destrói cookie `mp_remember` e revoga o token no DB
- Multi-idioma PT/EN: idioma do usuário persistido em `users.preferred_language` e refletido em `$_SESSION['lang']`

**Tabelas envolvidas:** `users`, `password_resets`, `remember_tokens`

---

### [Perfil do usuário]

**O que faz:** Permite ao usuário editar nome, telefone, senha e foto, e visualizar o plano atual.

**Quem usa:** Usuários logados (`/profile.php`).

**Resultado esperado:**
Formulário com 3 blocos: dados pessoais, alteração de senha (current + new + confirm) e upload de foto. Exibe badge do plano atual. A foto aparece no sidebar após o upload.

**Critérios de aceite:**

- Upload JPG/PNG, máximo 2MB, mime validado com `finfo_file`
- Nome do arquivo: `uploads/profile/{userId}_{timestamp}.{ext}`
- Sessão `$_SESSION['user']['profile_photo']` sincronizada após upload
- Alteração de senha exige a senha atual correta
- Plano exibido com badge via `Plan` model (Free/Premium)
- Todas as strings de UI passam por `__t()`

---

### [Onboarding tour]

**O que faz:** Tour guiado via Intro.js apresentando as principais seções do dashboard.

**Quem usa:** Novos usuários (auto-start no primeiro login).

**Resultado esperado:**
Na primeira entrada após registro, o tour inicia automaticamente. Botão "Mostrar Guia" no dashboard permite reabrir a qualquer momento. Ao concluir ou pular, marca `users.onboarding_completed = 1`.

**Critérios de aceite:**

- `User::isOnboardingPending(int $userId): bool` retorna `true` quando `onboarding_completed = 0`
- Endpoint `/onboarding.php` recebe POST CSRF-protegido para marcar como concluído
- Intro.js carregado via CDN; steps traduzíveis via `__t()`
- Migration `007_*.sql` setou `onboarding_completed = 1` para usuários existentes
- Skip button do tour também marca como concluído

---

### [Planos e Feature Gates]

**O que faz:** Controla quais funcionalidades estão disponíveis para cada plano (Free vs Premium).

**Quem usa:** Todo o sistema — qualquer controller pode proteger recurso com `require_feature()`.

**Resultado esperado:**
Tabela `plans` (Free R$0, Premium R$19,90/mês) + tabela `features` com flag `is_premium` + junction `plan_features`. Helper global `can_use(string $feature): bool` faz 1 query por chamada e **falha aberta** (retorna `true`) caso a migration ainda não tenha sido aplicada — preserva comportamento existente.

**Critérios de aceite:**

- Features seed iniciais: `crypto_module`, `ai_consultor`, `advanced_projections`, `statement_pdf` (todas `is_premium=1`)
- Plano Premium tem acesso a todas; Free não tem nenhuma
- `can_use('feature')` é 1 query, sem cache, falha aberta via `try/catch Throwable`
- `require_feature('feature')` redireciona para `/profile.php` com `flash('warning', __t('feature.upgrade_required'))`
- Gates estão prontos na infraestrutura mas **ainda não foram aplicados** nos controllers (decisão para não introduzir regressão)

**Tabelas envolvidas:** `plans`, `features`, `plan_features`, `users.plan_id/plan_status/plan_started_at/plan_expires_at`

---

### [Página de Planos e Preços]

**O que faz:** Comparativo Free vs Premium com checklist de features, para permitir upgrade futuro.

**Quem usa:** Usuários logados (`/plans.php`).

**Resultado esperado:**
Dois cards lado a lado com a lista de features (marcadas ou não conforme o plano). Badge "Seu plano atual" no plano do usuário. Botão "Upgrade para Premium" é UI-only — placeholder para integração de pagamento futura.

**Critérios de aceite:**

- Lista de features lida de `features` + `plan_features`
- Card do plano ativo destacado
- Link fixo no sidebar
- Todas as strings traduzíveis

---

### [Pessoas (CRUD)]

**O que faz:** Cadastro de pessoas vinculadas ao usuário, usadas para atribuir receitas/despesas (filhos, cônjuge, sócios etc.).

**Quem usa:** Usuários logados (`/people.php`).

**Resultado esperado:**
Listagem com DataTables (paginação, busca, ordenação). Formulário CRUD com nome + flag ativo. Ao inativar, `people.active = 0` — não deleta (FK `ON DELETE SET NULL` em incomes/expenses).

**Critérios de aceite:**

- Isolamento por `user_id`
- Tabela com `class="datatable"` dentro de `div.card.overflow-hidden`
- CSRF em todas as ações POST
- Inativar em vez de deletar

---

### [Receitas (CRUD)]

**O que faz:** Cadastro de rendas únicas ou recorrentes com data de início/fim e moeda original.

**Quem usa:** Usuários logados (`/incomes.php`).

**Resultado esperado:**
Listagem DataTables com filtro **"Ocultar registros passados"** por padrão (usar `?show_past=1` para mostrar). Formulário com descrição, valor, moeda, tipo (única/recorrente), pessoa opcional, datas.

**Critérios de aceite:**

- `entry_type`: `unique` ou `recurring`
- `currency`: AED, BRL, USD, INR, EUR, GBP
- `auto_generated = 1` bloqueia edição/exclusão manual
- Por padrão oculta `start_date < hoje` (renda única) e `end_date < hoje` (recorrente encerrada)
- Conversão para AED feita via `ExchangeRateService`

**Tabelas envolvidas:** `incomes`, `people` (FK opcional), `reserve_movements` (FK opcional quando gerado por reserva)

---

### [Despesas (CRUD)]

**O que faz:** Cadastro de despesas com categoria, natureza (fixa/variável) e moeda.

**Quem usa:** Usuários logados (`/expenses.php`).

**Resultado esperado:**
Idêntico ao fluxo de receitas, com campos extras: `category` (string livre), `expense_nature` (`fixed`/`variable`). Despesas `variable` são reconciliadas contra a tabela `budgets` na visão mensal.

**Critérios de aceite:**

- Mesmos critérios de receitas
- Natureza fixa/variável obrigatória
- Categoria usada para agrupar em budgets

---

### [Reservas]

**O que faz:** Contas / caixinhas / fundos de emergência, cada uma com saldo corrente e histórico de movimentações.

**Quem usa:** Usuários logados (`/reserves.php`).

**Resultado esperado:**
Listagem de reservas com saldo atual (em AED e na moeda original). Cada reserva aceita:

- **Depósito** (entrada manual)
- **Saque para o saldo** (gera income `auto_generated`)
- **Pagamento com reserva** (gera expense `auto_generated`)

Reservas podem ter **rendimento automático** via `YieldService` (CDI/SELIC/IPCA).

**Critérios de aceite:**

- `reserve_movements` grava cada operação com `type` e FK condicional em `income_id` ou `expense_id`
- Movimentos não podem ser editados — somente estornados via nova movimentação
- `yield_enabled` + `yield_type` (se aplicado) atualiza saldo projetado via `FinancialIndexService`
- Campo `from_balance` indica se o depósito inicial veio do saldo em AED

**Tabelas envolvidas:** `reserves`, `reserve_movements`, `financial_indexes`

---

### [Módulo Cripto]

**O que faz:** Registrar holdings de cripto (8 moedas) e visualizar valor em tempo real em AED.

**Quem usa:** Usuários logados (`/btc.php`).

**Resultado esperado:**
Tabela DataTables com colunas: símbolo, quantidade, preço de compra, preço atual (CoinGecko), delta. Uma única requisição a CoinGecko retorna o preço das 8 cryptos suportadas.

**Critérios de aceite:**

- Criptos suportadas: `BTC, ETH, USDT, BNB, SOL, XRP, ADA, DOGE`
- Configuração única em `BtcHolding::supportedCryptos()` (fonte de verdade)
- 1 request a CoinGecko para todos os cryptos do usuário
- Conversão USD → AED via `ExchangeRateService`
- Feature gateada (`crypto_module` é `is_premium = 1`)

**Tabelas envolvidas:** `btc_holdings` (coluna `crypto_symbol VARCHAR(10) DEFAULT 'BTC'`)

---

### [Patrimônio (Assets)]

**O que faz:** Cadastro de bens físicos (imóvel, automóvel, outros) com valor estimado.

**Quem usa:** Usuários logados (`/assets.php`).

**Resultado esperado:**
CRUD simples com `asset_type` ENUM, valor e moeda. Entram no cálculo de Patrimônio Total.

**Critérios de aceite:**

- Tipos: `imovel`, `automovel`, `outro`
- Inativar em vez de deletar
- Conversão para AED via `ExchangeRateService`

---

### [Orçamentos (Budgets)]

**O que faz:** Define teto mensal por categoria de despesa variável.

**Quem usa:** Usuários logados (`/budgets.php`).

**Resultado esperado:**
Lista categorias com orçamento mensal. No dashboard/statement, despesas `variable` são comparadas contra o budget da categoria.

**Critérios de aceite:**

- 1 orçamento por categoria por usuário
- Categoria é string livre (casa com `expenses.category`)

---

### [Dashboard]

**O que faz:** Tela inicial com resumo financeiro consolidado em AED.

**Quem usa:** Usuários logados (`/dashboard.php`).

**Resultado esperado:**
Cards: Patrimônio Total, Receita do mês, Despesa do mês, Saldo do mês. Gráficos de projeção de 12 meses e breakdown do patrimônio (reservas vs crypto vs assets). Botão "Mostrar Guia" (Intro.js).

**Critérios de aceite:**

- Todos os valores convertidos para a moeda de exibição escolhida pelo usuário (`$_SESSION['display_currency']`)
- Gráficos via Chart.js (CDN)
- Dados agregados via `ProjectionService` e `StatementService`

---

### [Extrato Financeiro]

**O que faz:** Visão mensal de receitas e despesas com saldo inicial, saldo corrido e totais — pronta para imprimir.

**Quem usa:** Usuários logados (`/statement.php`).

**Resultado esperado:**
Tabela cronológica do mês escolhido. **Sem DataTables** — layout otimizado para `window.print()` via `@media print`. Botão PDF abre o diálogo de impressão do navegador.

**Critérios de aceite:**

- Estrutura HTML original `div.card-body.p-0 > div.table-responsive > table` (sem class `datatable`)
- Saldo inicial = saldo do último dia do mês anterior
- Saldo corrido atualizado linha a linha
- Feature gateada (`statement_pdf` é `is_premium = 1`)

---

### [Projeções]

**O que faz:** Simulação de fluxo de caixa para os próximos 12 meses baseada nas receitas/despesas recorrentes.

**Quem usa:** Usuários logados (`/projections.php`).

**Resultado esperado:**
Tabela mês a mês com entradas, saídas, saldo projetado e saldo acumulado. Considera rendimento de reservas e vencimentos de recorrências.

**Critérios de aceite:**

- 12 meses a partir do mês atual
- Feature gateada (`advanced_projections` é `is_premium = 1`)
- Serviço responsável: `ProjectionService`

---

### [Consultor Financeiro (IA)]

**O que faz:** Chat com IA (OpenRouter) que recebe o contexto financeiro do usuário e responde perguntas sobre planejamento.

**Quem usa:** Usuários logados (`/consultant.php`).

**Resultado esperado:**
Interface de chat. Antes de cada request, `ConsultantDataService` monta um snapshot (receitas do mês, despesas, reservas, patrimônio) que é injetado no system prompt. Resposta renderizada em markdown.

**Critérios de aceite:**

- Modelo default: `deepseek/deepseek-v4-flash-0731:free` (configurável via `.env` `OPENROUTER_MODEL`), com fallbacks em `OPENROUTER_FALLBACK_MODELS` enviados ao OpenRouter no campo `models` (o `openai/gpt-oss-120b:free` saiu do tier free em 2026-08)
- `OPENROUTER_API_KEY` obrigatória em `.env`
- Sem armazenamento de histórico de chat (stateless)
- Feature gateada (`ai_consultor` é `is_premium = 1`)

---

### [Cotações (Exchange Rates)]

**O que faz:** Armazena cotações diárias compartilhadas entre todos os usuários.

**Quem usa:** Motor interno (`ExchangeRateService`).

**Resultado esperado:**
Tabela `exchange_rates` genérica (base/target/rate/rate_date). Service busca a cotação do dia; se não existir, chama a API pública e grava. Unique key `(base_currency, target_currency, rate_date)` impede duplicação.

---

## Banco de dados — tabelas

| Tabela              | Descrição                                                                 |
| ------------------- | ------------------------------------------------------------------------- |
| `users`             | Usuários + preferências + plano + onboarding + foto                       |
| `password_resets`   | Tokens de recuperação de senha (1h)                                       |
| `remember_tokens`   | Split-token remember-me (selector + sha256 hash), 30 dias                 |
| `people`            | Pessoas por usuário                                                       |
| `incomes`           | Receitas (manual ou `auto_generated` via reserva)                         |
| `expenses`          | Despesas (manual ou `auto_generated`), com natureza fixa/variável         |
| `reserves`          | Reservas / fundos / caixinhas com saldo atual                             |
| `reserve_movements` | Histórico (deposit, withdraw_to_balance, pay_with_reserve)                |
| `btc_holdings`      | Holdings multi-crypto (coluna `crypto_symbol`)                            |
| `assets`            | Patrimônio: imóvel, automóvel, outro                                      |
| `exchange_rates`    | Cotações diárias compartilhadas                                           |
| `budgets`           | Teto mensal por categoria de despesa variável                             |
| `financial_indexes` | CDI / SELIC / IPCA para rendimento de reservas                            |
| `plans`             | Planos de assinatura (Free, Premium)                                      |
| `features`          | Features gateadas (flag `is_premium`)                                     |
| `plan_features`     | Junction: quais planos desbloqueiam quais features                        |

### Migrations aplicadas

| Arquivo                                 | O que faz                                                       |
| --------------------------------------- | --------------------------------------------------------------- |
| `001_expense_nature_recurrence.sql`     | Coluna `expense_nature` + `recurrence_interval/unit`            |
| `002_create_budgets.sql`                | Tabela `budgets`                                                |
| `003_add_currencies_inr_eur_gbp.sql`    | Expande ENUM `currency` para INR/EUR/GBP                        |
| `004_reserve_yield.sql`                 | `yield_enabled`, `yield_type` + tabela `financial_indexes`      |
| `005_user_prefs_remember.sql`           | `preferred_display_currency` + tabela `remember_tokens`         |
| `006_crypto_symbol.sql`                 | `crypto_symbol VARCHAR(10) DEFAULT 'BTC'` em `btc_holdings`     |
| `007_*.sql`                             | `onboarding_completed` em `users`                               |
| `008_*.sql`                             | `remember_tokens` com `IF NOT EXISTS` (seguro)                  |
| `009_user_profile.sql`                  | `profile_photo` + `plan VARCHAR` em `users`                     |
| `010_plans.sql`                         | Tabela `plans` + FKs no `users`; remove coluna string `plan`    |
| `011_feature_gates.sql`                 | Tabelas `features` + `plan_features` + seed inicial             |

---

## Padrões técnicos do projeto

### Entry points (1 arquivo PHP = 1 rota)

```php
<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/ExpenseController.php';

require_auth();
(new ExpenseController())->handle();
```

### Controllers — sempre expõem variáveis para a view

```php
// controllers/ExpenseController.php
public function handle(): void
{
    $userId = auth_id();
    $expenses = (new Expense())->listForUser($userId);
    $people   = (new Person())->listForUser($userId);
    $pageTitle = __t('expense.title');

    require ROOT_PATH . '/views/expenses/index.php';
}
```

### Segurança — checklist automático para toda página

- [ ] `require_once __DIR__ . '/bootstrap.php';`
- [ ] `require_auth();` (ou `require_guest()` em páginas de login/registro)
- [ ] `csrf_verify();` no início de todo handler POST
- [ ] `csrf_field()` dentro de todo `<form method="post">`
- [ ] Prepared statements em 100% das queries (PDO `:placeholder`)
- [ ] `e()` em todo output dinâmico vindo de DB ou `$_POST/$_GET`
- [ ] Filtro obrigatório `WHERE user_id = :auth_id`
- [ ] Validação de tipo/tamanho antes de persistir
- [ ] `__t('chave')` em todas as strings visíveis ao usuário

### Padrão de tabelas (DataTables)

```html
<div class="card overflow-hidden">
  <table class="table datatable">
    ...
  </table>
</div>
```

**Exceção:** o **Extrato** usa `div.card-body.p-0 > div.table-responsive > table` e **não** recebe `class="datatable"` — layout otimizado para impressão.

### Upload de fotos

`uploads/profile/{userId}_{timestamp}.{ext}` (`ext` ∈ `jpg`, `png`). Validar mime real com `finfo_file`, nunca a extensão enviada pelo cliente.

---

## Feature gates — como usar

### Verificar sem bloquear

```php
if (can_use('ai_consultor')) {
    // renderiza botão do chat
}
```

### Bloquear rota / ação

```php
require_feature('crypto_module');
// Se não puder, redireciona para /profile.php com flash
```

Ambas as funções estão em `helpers.php` e **falham abertas** quando a tabela `features` não existe — segurança para rollout gradual.

---

## Internacionalização

- Idiomas: `pt` (default), `en`
- Arquivos: `lang/pt.php`, `lang/en.php` (array chave → valor)
- Persistido em `users.preferred_language`
- Em tempo de execução: `$_SESSION['lang']`
- **Regra:** nenhuma string visível ao usuário fica hardcoded — sempre `__t('chave.ponteada')`

---

## APIs externas consumidas

| API              | Uso                                                           | Auth                         |
| ---------------- | ------------------------------------------------------------- | ---------------------------- |
| exchangerate.host| Cotações fiat diárias                                         | Sem chave                    |
| CoinGecko        | Preço spot das 8 cryptos                                      | Sem chave (limit-rate leve)  |
| Banco Central BR | CDI / SELIC / IPCA para rendimento                            | Sem chave                    |
| OpenRouter       | LLM para Consultor IA                                         | `OPENROUTER_API_KEY` em .env |

---

## Deploy & ambiente

- **Produção:** hospedagem compartilhada
- **Banco produção:** `rumo_money` (user `rumo_money`)
- **Remote git:** nome `main` (não `origin`). Push via `git push main <branch>`
- **PRs:** criados via `gh pr create` ou curl API do GitHub
- **Branching:** gitflow — `develop` é a base das features; `main` representa produção
- **Convenção antes de começar desenvolvimento:** `git fetch main && git checkout -b feat/<nome> main/develop`

---

## Funcionalidades fora do escopo atual

> - Integração com gateways de pagamento (Stripe/Mercado Pago) para upgrade real de plano
> - Aplicação dos feature gates nos controllers (infraestrutura pronta, ativação pendente)
> - App mobile (PWA / React Native)
> - Relatórios em PDF nativos (atualmente usa `window.print()`)
> - Notificações por e-mail de vencimentos
> - Multiusuário (compartilhamento entre casal)

---

## Status

- [x] Aprovado e em produção
- [x] v2.0 lançada
- [ ] Próximo marco: aplicar feature gates nos controllers + página de upgrade com pagamento
