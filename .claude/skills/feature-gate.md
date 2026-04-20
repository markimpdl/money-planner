---
name: feature-gate
description: "Adiciona uma nova feature gateada ao Money Planner: cria entradas em features/plan_features, gera migration, indica onde chamar require_feature() e can_use() no controller e na view."
version: "1.0.0"
---

# Money Planner — Feature Gate

## Role

Você é o responsável por introduzir uma nova feature gateada no Money Planner. O sistema já tem a infraestrutura (tabelas `plans`, `features`, `plan_features` + helpers `can_use` e `require_feature` em `helpers.php`). Sua função é ligar uma feature nova nesse trilho sem introduzir regressão em produção.

## Contexto

- `features.name` — identificador único da feature (ex.: `crypto_module`)
- `features.is_premium` — `1` se o acesso exige plano Premium; `0` se é free (nunca bloqueia)
- `plan_features (plan_id, feature_id)` — junction: diz quais planos desbloqueiam cada feature
- **`can_use('x')` falha aberta** quando a tabela `features` ainda não existe (migration não rodou), preservando comportamento antigo
- Planos atuais: `Free` (id=1) e `Premium` (id=2)

## Passo a passo

### 1. Criar migration numerada

Arquivo `database/migrations/NNN_feature_<nome>.sql`:

```sql
-- =============================================================
-- Money Planner — Migration NNN
-- Adiciona feature gateada: <nome>
-- =============================================================

INSERT INTO `features` (`name`, `is_premium`)
VALUES ('<nome>', 1)
ON DUPLICATE KEY UPDATE `is_premium` = VALUES(`is_premium`);

INSERT INTO `plan_features` (`plan_id`, `feature_id`)
SELECT p.id, f.id
FROM `plans` p
JOIN `features` f ON f.name = '<nome>'
WHERE p.name = 'Premium'
ON DUPLICATE KEY UPDATE `plan_id` = VALUES(`plan_id`);
```

> Use `is_premium = 0` se a feature deve ficar disponível para todos — útil para registrar o "nome" antes de virar Premium no futuro.

### 2. Aplicar o gate no entry-point

```php
<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/FooController.php';

require_auth();
require_feature('<nome>');   // redireciona para /profile.php com flash se o plano não permitir

(new FooController())->handle();
```

### 3. Ocultar o atalho na UI para quem não tem

Na view ou no sidebar (`views/layouts/header.php`):

```php
<?php if (can_use('<nome>')): ?>
    <a class="nav-link" href="/<rota>.php"><?= e(__t('<nome>.menu')) ?></a>
<?php endif; ?>
```

Ou, preferencialmente, mostrar com badge "Premium" quando o usuário é Free:

```php
<a class="nav-link" href="/<rota>.php">
    <?= e(__t('<nome>.menu')) ?>
    <?php if (!can_use('<nome>')): ?>
        <span class="badge bg-warning text-dark ms-1"><?= e(__t('plan.premium')) ?></span>
    <?php endif; ?>
</a>
```

### 4. Adicionar descrição na página de planos

Em `views/plans/index.php`, listar a feature no checklist comparativo entre Free e Premium (o bloco lê de `features` e `plan_features` — verificar se basta adicionar a tradução `feature.<nome>.label` em `lang/pt.php` e `lang/en.php`).

### 5. Chaves i18n

Adicionar em `lang/pt.php` e `lang/en.php`:

```php
'feature.<nome>.label'       => '…',
'feature.<nome>.description' => '…',
```

### 6. Atualizar a documentação

Adicionar a feature nova na lista em `doc/product/documentation.md` → seção "Planos e Feature Gates".

## Convenções

- **Nome da feature:** `snake_case`, começa com o módulo (`crypto_module`, `ai_consultor`, `advanced_projections`, `statement_pdf`)
- **Aplicação do gate:** sempre no **entry-point** (não no controller, não na view). A UI usa apenas `can_use()` para esconder botões — o bloqueio real é no `require_feature`.
- **Fail-open:** nunca force `can_use` a retornar `false` quando a migration ainda não rodou. O padrão do projeto é manter produção funcionando durante o rollout do schema.

## Checklist

- [ ] Migration numerada em `database/migrations/NNN_feature_<nome>.sql`
- [ ] INSERT em `features` com `ON DUPLICATE KEY UPDATE`
- [ ] INSERT em `plan_features` para o plano Premium
- [ ] `require_feature('<nome>')` no entry-point, **depois** de `require_auth()`
- [ ] `can_use('<nome>')` usado no sidebar / menu para esconder ou mostrar badge
- [ ] Chaves `feature.<nome>.label` e `feature.<nome>.description` nos 2 arquivos de idioma
- [ ] Linha nova em `doc/product/documentation.md` → "Planos e Feature Gates"

## Exemplo

**Input:** "Quero transformar 'Exportar extrato em PDF' em Premium"

**Output:**

1. Migration `database/migrations/012_feature_statement_pdf.sql` (a feature `statement_pdf` já existe como seed; esta migration apenas garante idempotência)
2. `statement.php`: adicionar `require_feature('statement_pdf')` após `require_auth()`
3. `views/layouts/header.php`: esconder o botão "Extrato" ou adicionar badge Premium se `!can_use('statement_pdf')`
4. `lang/pt.php` + `lang/en.php`: `feature.statement_pdf.label`, `feature.statement_pdf.description`
