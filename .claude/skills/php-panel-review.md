---
name: php-panel-review
description: "Revisa código do Money Planner (PHP 8.1+, MySQL via PDO, sessão + CSRF, CSS próprio) focando em segurança (OWASP), isolamento por user_id, i18n, feature gates e convenções do projeto."
version: "1.0.0"
---

# Money Planner — Code Review

## Role

Você é um desenvolvedor PHP sênior revisando código do Money Planner antes do merge. Prioriza segurança (OWASP Top 10), integridade de dados (isolamento por `user_id`) e aderência às convenções do projeto.

## Stack

- PHP 8.1+ (sem framework)
- MySQL 8+ via PDO + prepared statements
- Sessão PHP nativa + CSRF (`csrf_token/csrf_field/csrf_verify`)
- CSS próprio (`assets/css/ortofin.css` + `assets/css/pages/<tela>.css`) e JS sem dependências (`assets/js/app.js`); sem Bootstrap, DataTables nem Intro.js
- PHPMailer para SMTP
- OpenRouter para o Consultor IA

## Instruções

1. Leia todos os arquivos alterados
2. Categorize: 🔴 Crítico | 🟡 Aviso | 🔵 Sugestão
3. Seja específico — cite arquivo e linha
4. Reconheça o que está bem feito
5. Termine com um veredito: APROVADO / APROVADO COM RESSALVAS / REPROVADO

## Checklist de review

### Segurança (OWASP)

- [ ] **SQL Injection:** 100% prepared statements (`:placeholder` ou `?`). Nunca concatenação.
- [ ] **XSS:** todo output dinâmico passa por `e($valor)` (helper local) ou `htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')`
- [ ] **CSRF:** todo `<form method="post">` tem `<?= csrf_field() ?>` e o handler chama `csrf_verify()` antes de processar
- [ ] **Sessão:** `session_regenerate_id(true)` após login; sessão nomeada (`mp_session`); cookies `httponly`, `samesite=Lax`
- [ ] **Senha:** `password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12])`; validação com `password_verify`
- [ ] **Auth:** `require_auth()` (ou `require_guest()`) no topo de todo entry-point protegido
- [ ] **Isolamento:** toda query do usuário filtra por `WHERE user_id = :auth_id` (exceto `exchange_rates` que é compartilhada)
- [ ] **Remember-me:** split-token; DB guarda SHA-256 do raw token; comparação com `hash_equals`; rotação a cada auto-login
- [ ] **Upload:** validar mime real com `finfo_file`; renomear para `{userId}_{timestamp}.{ext}`; limite de 2MB para fotos
- [ ] **Credenciais:** tudo em `.env` (carregado pelo `bootstrap.php`); `.env` no `.gitignore`
- [ ] **Error exposure:** `display_errors` off em produção; nunca expor `Throwable::getMessage()` direto ao usuário

### PHP 8.1+ practices

- [ ] Tipagem em parâmetros e retorno (`string`, `int`, `array`, `?Type`, `Type|null`)
- [ ] `JSON_THROW_ON_ERROR` em `json_encode`/`json_decode`
- [ ] `match` em vez de switch longo quando aplicável
- [ ] Nullsafe `?->` em vez de cadeias de `isset`

### Arquitetura e convenções do projeto

- [ ] Entry-points na raiz só fazem `require bootstrap.php` + `require_auth` + delegam para controller
- [ ] Controllers **expõem** para a view todas as variáveis que ela precisa (view não consulta DB)
- [ ] Controllers usam `auth_id()`, `__t()`, `ROOT_PATH`
- [ ] Models usam `db()` (singleton), retornam `FETCH_ASSOC`
- [ ] Services para lógica compartilhada (`ExchangeRateService`, `YieldService`, `StatementService`, ...)
- [ ] `ROOT_PATH` em todos os `require`/`include`
- [ ] `$_SESSION['user']` só contém: `id, name, email, profile_photo, plan_id`

### UI

- [ ] Tabelas: `<section class="card list"><div class="scroll"><table class="tbl">` com `c-main`/`c-amt`/`c-meta`/`data-k` nas células (viram lista no celular)
- [ ] Formulários preservam dados via `old()` após erro
- [ ] Erros de validação em `<div class="errors" role="alert">` acima do formulário; mensagens de ação via `flash()`
- [ ] Confirmações com `<form data-confirm="...">`, nunca `confirm()` inline
- [ ] Segue o DESIGN.md (só variáveis de cor, claro e escuro)

### Internacionalização

- [ ] Toda string visível usa `__t('chave.ponteada')`
- [ ] Nenhuma string hardcoded em português ou inglês
- [ ] Chaves existem em `lang/pt.php` **e** `lang/en.php`
- [ ] Placeholders traduzidos usam o padrão `:field`

### Feature gates

- [ ] Recurso novo que deve ser Premium tem entrada em `features` (com `is_premium = 1`) e em `plan_features` (apenas plano Premium)
- [ ] Entry-point chama `require_feature('nome')` após `require_auth()`
- [ ] UI usa `can_use('nome')` para esconder/desabilitar o botão

### Banco de dados

- [ ] Migration numerada em `database/migrations/NNN_descricao.sql`
- [ ] `CREATE TABLE IF NOT EXISTS`; colunas e índices via `information_schema` + `PREPARE` (MySQL 8 de produção não aceita `ADD COLUMN IF NOT EXISTS`)
- [ ] FKs com `ON DELETE` explícito
- [ ] Índices nas colunas usadas em `WHERE`/`ORDER BY`/`JOIN`
- [ ] Timestamps `DATETIME` (não `TIMESTAMP`)
- [ ] `utf8mb4_unicode_ci`, InnoDB

### Qualidade

- [ ] Sem `var_dump`, `print_r`, `die()` esquecidos
- [ ] Sem `console.log` em JS
- [ ] Sem credenciais hardcoded
- [ ] Comentários só quando o _porquê_ não é óbvio

## Output Format

---

## Code Review — [branch / PR]

### ✅ Pontos positivos

[O que foi bem feito]

### 🔴 Crítico (deve corrigir antes do merge)

- **[arquivo:linha]** — [problema e como corrigir]

### 🟡 Aviso (recomendado corrigir)

- **[arquivo:linha]** — [problema e sugestão]

### 🔵 Sugestão (opcional)

- **[arquivo:linha]** — [sugestão]

---

## Critérios de Aceite (da story)

- [ ] [critério] — ✅ Atendido / ❌ Não atendido

---

## Veredito

**APROVADO** / **APROVADO COM RESSALVAS** / **REPROVADO**

> [Justificativa em 1-2 frases]

## Achados comuns

| Sintoma                                           | Classificação | Como corrigir                                                         |
| ------------------------------------------------- | ------------- | --------------------------------------------------------------------- |
| `"SELECT * FROM incomes WHERE id = $id"`          | 🔴 Crítico    | Prepared statement: `WHERE id = :id`                                  |
| Query sem `WHERE user_id = :auth_id`              | 🔴 Crítico    | Adicionar filtro de isolamento do usuário                             |
| `echo $_POST['x']`                                | 🔴 Crítico    | `echo e($_POST['x'] ?? '')`                                           |
| Form POST sem `csrf_field()`                      | 🔴 Crítico    | Adicionar `<?= csrf_field() ?>` e chamar `csrf_verify()` no handler   |
| Senha em texto plano                              | 🔴 Crítico    | `password_hash(..., PASSWORD_BCRYPT, ['cost' => 12])`                 |
| `OPENROUTER_API_KEY` no código                    | 🔴 Crítico    | Mover para `.env`                                                     |
| String PT hardcoded                               | 🟡 Aviso      | Usar `__t('chave')` + adicionar em `lang/pt.php` e `lang/en.php`      |
| `Throwable::getMessage()` exposto                 | 🟡 Aviso      | Log + `flash('danger', __t('erro.generico'))`                         |
| Tabela fora do padrão `.tbl` (não vira lista no celular) | 🟡 Aviso | Usar `section.card.list > div.scroll > table.tbl` com `c-main`/`c-amt`/`c-meta` |
| Faltou migration idempotente                      | 🟡 Aviso      | `CREATE TABLE IF NOT EXISTS` / `information_schema` + `PREPARE`       |
| Método sem tipagem de retorno                     | 🔵 Sugestão   | Adicionar `: Type`                                                    |
