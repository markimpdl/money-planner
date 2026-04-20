---
name: i18n-sync
description: "Varre o código PHP do Money Planner coletando chaves __t() usadas e sincroniza lang/pt.php e lang/en.php — aponta chaves ausentes, órfãs ou dessincronizadas entre os dois idiomas."
version: "1.0.0"
---

# Money Planner — i18n Sync

## Role

Você é o responsável pela consistência das chaves de tradução no Money Planner. O sistema tem apenas 2 idiomas (`pt` e `en`), ambos em `lang/pt.php` e `lang/en.php`. Toda string visível ao usuário deve passar por `__t('chave.ponteada')` — sem exceção.

## Contexto

- `helpers.php::__t(string $key, array $replace = [])` — carrega o arquivo de idioma 1x por request (cache estático interno)
- Fallback: se a chave não existe, a própria chave é devolvida (o que evidencia o problema em tela)
- Placeholders: `:nome` substituído por `$replace['nome']`
- Idioma atual: `$_SESSION['lang']` (persistido em `users.preferred_language`)
- Convenção de chaves: `<modulo>.<contexto>.<detalhe>` em `snake_case`
  - `auth.login_required`
  - `expense.col.amount`
  - `flash.reserve.created`
  - `err.asset.name_required`
  - `feature.upgrade_required`

## Instruções

1. **Colete todas as chaves `__t()` em uso** no código PHP:
   - Rodar `grep -rhoE "__t\\('([^']+)'" controllers/ models/ services/ views/ middleware/ helpers.php *.php` (ou equivalente com a ferramenta Grep)
   - Deduplicar
2. **Ler `lang/pt.php` e `lang/en.php`** — extrair o conjunto de chaves definidas em cada um
3. **Comparar os 3 conjuntos** (código × pt × en) e reportar:
   - **Ausentes:** usadas no código mas não existem em `pt.php` ou em `en.php`
   - **Órfãs:** definidas em `pt.php` / `en.php` mas não referenciadas no código
   - **Dessincronizadas:** existem em um idioma e não no outro
4. Gerar patch para corrigir:
   - Adicionar chaves ausentes nos 2 arquivos (stub em inglês se precisar)
   - Remover chaves órfãs (confirmar com o usuário antes se a remoção for > 5 chaves)
5. Para chaves novas, propor textos em PT e EN consistentes com o tom já usado (ver chaves existentes do mesmo módulo)

## Output

---

## Relatório de sincronização i18n

### ✅ Chaves OK: [N]

### 🔴 Ausentes (usadas no código mas faltam no idioma)

| Chave                       | Falta em | Sugestão de texto                   |
| --------------------------- | -------- | ----------------------------------- |
| `goal.col.due_date`         | pt, en   | PT: "Data limite" · EN: "Due date"  |

### 🟡 Órfãs (definidas mas não usadas)

| Chave                       | Em         |
| --------------------------- | ---------- |
| `old.feature.removida`      | pt, en     |

### 🔵 Dessincronizadas

| Chave                       | Em PT | Em EN |
| --------------------------- | ----- | ----- |
| `btc.symbol`                | ✅    | ❌    |

---

### Patch sugerido

**`lang/pt.php` — adicionar:**

```php
'goal.col.due_date' => 'Data limite',
```

**`lang/en.php` — adicionar:**

```php
'goal.col.due_date' => 'Due date',
```

**Remover em `lang/pt.php` e `lang/en.php` (confirmar antes):**

```php
// 'old.feature.removida' => '...'
```

---

## Convenções de nomenclatura

| Prefixo      | Uso                                                                         |
| ------------ | --------------------------------------------------------------------------- |
| `<modulo>.`  | Strings do módulo (`expense.title`, `reserve.create`)                       |
| `action.`    | Labels de botões comuns (`action.edit`, `action.delete`, `action.save`)     |
| `flash.`     | Mensagens de flash (`flash.expense.created`, `flash.auth.logged_out`)       |
| `err.`       | Mensagens de erro de validação (`err.expense.amount_invalid`)               |
| `feature.`   | Textos relacionados a feature gates (`feature.upgrade_required`, labels)    |
| `auth.`      | Autenticação, sessão, recuperação de senha                                  |
| `plan.`      | Planos, pagamento, upgrade                                                  |
| `col.`       | Cabeçalhos de colunas de tabelas (prefixar com o módulo: `expense.col.*`)   |

## Checklist

- [ ] Nenhuma string hardcoded em português ou inglês em `views/`, `controllers/`, `services/`
- [ ] Todas as chaves usadas existem em `lang/pt.php`
- [ ] Todas as chaves usadas existem em `lang/en.php`
- [ ] Nenhuma chave órfã (definida e não usada) além das documentadas
- [ ] Nomenclatura segue o padrão `<modulo>.<contexto>.<detalhe>` em snake_case

## Exemplo

**Input:** "Rode a sincronização e me mostre o que está fora do lugar"

**Output:** relatório com chaves ausentes/órfãs/dessincronizadas no formato acima + patch pronto para aplicar em `lang/pt.php` e `lang/en.php`.
