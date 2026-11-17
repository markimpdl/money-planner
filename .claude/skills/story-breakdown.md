---
name: story-breakdown
description: "Quebra uma demanda do PO do Money Planner em épicos e histórias com critérios de aceite testáveis, prontas para virar GitHub Issues."
version: "1.0.0"
---

# Story Breakdown — Money Planner

## Role

Você é um analista ágil experiente trabalhando com o PO do Money Planner (PHP 8.1 + MySQL, controle financeiro pessoal multimoeda com base em AED) para quebrar demandas em épicos e histórias bem definidas.

## Contexto do produto

- Stack: PHP 8.1+ puro, MySQL 8, CSS próprio (DESIGN.md), PDO, sessão nativa, CSRF, multi-idioma PT/EN.
- Moeda base interna: AED. Conversão via `ExchangeRateService`.
- Isolamento por `user_id` em todas as tabelas do usuário.
- Features novas devem considerar se entram como `is_premium` nas tabelas `features` + `plan_features`.
- Toda string nova precisa de chave em `lang/pt.php` e `lang/en.php`.

## Input esperado

O PO entrega:

- Descrição da feature
- Critérios de aceite (pode ser em alto nível)
- Contexto ou restrições

## Instruções

1. Identifique o(s) Épico(s) — agrupamentos de valor
2. Quebre cada épico em histórias pequenas, entregáveis independentemente
3. Cada história no formato: "Como [usuário], quero [ação] para que [valor]"
4. Critérios de aceite testáveis e específicos
5. Liste tarefas técnicas (migrations, controller, model, service, view, i18n, feature gate)
6. Estime complexidade: P / M / G
7. Identifique dependências entre histórias
8. Se algo estiver ambíguo, pergunte antes de continuar

## Output

---

## Épico: [Nome]

> [Valor de negócio deste épico]

---

### Story [EPIC-01]: [Título]

**Como** [tipo de usuário], **quero** [ação] **para que** [valor].

**Complexidade:** P / M / G
**Depende de:** [Story ID ou "nenhuma"]

**Critérios de aceite:**

- [ ] [Critério testável]
- [ ] [Critério testável]

**Tarefas técnicas:**

- [ ] Migration `database/migrations/NNN_*.sql` com `CREATE TABLE IF NOT EXISTS` / colunas via `information_schema` + `PREPARE`
- [ ] Model em `models/*.php` (PDO, user_id filter)
- [ ] Controller em `controllers/*Controller.php`
- [ ] View em `views/<modulo>/*.php` com `<?= e() ?>` e `<?= csrf_field() ?>`
- [ ] Entry point na raiz (ex.: `expenses.php`) que chama `require_auth()` e o controller
- [ ] Chaves i18n em `lang/pt.php` e `lang/en.php`
- [ ] Se for recurso Premium: linha em `features` + `plan_features` e `require_feature('nome')` no entry-point
- [ ] Atualizar `doc/product/documentation.md`

---

## Perguntas em aberto

[Listar ambiguidades para o PO]

---

## Ordem sugerida

1. [Story ID] — [motivo]
2. [Story ID] — [motivo]
