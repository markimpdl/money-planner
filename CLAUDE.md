# Project Context — OrtoFin (ex-Money Planner)

## Stack

- **Linguagem:** PHP 8.1+ (sem framework, arquitetura MVC caseira)
- **Banco:** MySQL 8.0+ / MariaDB 10.5+ (InnoDB + utf8mb4_unicode_ci)
- **Acesso a dados:** PDO com prepared statements em 100% das queries
- **UI:** HTML + CSS próprio (`assets/css/ortofin.css`, tokens claro/escuro) + JS sem dependências (`assets/js/app.js`). Sem Bootstrap/jQuery/DataTables.
- **Fonte:** Hanken Grotesk (Google Fonts). Gráficos simples em HTML/SVG; Chart.js só onde for indispensável.
- **PWA:** `manifest.webmanifest`, `sw.js` (shell em cache, páginas só da rede), `offline.html`
- **Autenticação:** sessão PHP nativa + Remember Me (split-token SHA-256)
- **E-mail:** PHPMailer (`composer require phpmailer/phpmailer`)
- **LLM (Consultor IA):** OpenRouter
- **Cotações:** ExchangeRate-API (open.er-api.com), CoinGecko, Banco Central BR (CDI, SELIC, IPCA)
- **Dependências externas:** `.env` (nunca commitado) carregado pelo `bootstrap.php`

---

## Estrutura de pastas

```
money-planner/
├── bootstrap.php         ← inicia sessão, carrega .env, configs e helpers
├── helpers.php           ← __t, csrf_*, flash, auth, e, can_use, require_feature
├── config/               ← app.php, database.php, mail.php, services.php
├── controllers/          ← 1 classe por módulo
├── models/               ← 1 classe PDO por entidade
├── services/             ← regras compartilhadas (ExchangeRate, Yield, Statement, ...)
├── middleware/auth.php   ← require_auth(), require_guest(), remember-me
├── views/                ← templates PHP
│   └── layouts/          ← header.php + footer.php
├── lang/                 ← pt.php, en.php + lang/{pt,en}/<modulo>.php (mesclados por __t)
├── database/
│   ├── schema.sql
│   └── migrations/       ← NNN_descricao.sql
├── uploads/profile/      ← fotos de perfil
├── doc/product/          ← especificação do sistema
└── .claude/              ← settings.json + skills do projeto
```

**Entry points na raiz:** cada `*.php` na raiz (`login.php`, `dashboard.php`, `expenses.php`, etc.) é uma rota que apenas faz `require bootstrap.php` e delega para o `Controller` correspondente.

---

## Fluxo de desenvolvimento

### 1. Antes de começar qualquer desenvolvimento

```bash
git fetch origin
git checkout -b feat/<nome> origin/develop
```

> A branch base das features é **`develop`**, seguindo gitflow — não `main`.

### 2. Story Breakdown (opcional em demandas grandes)

```
/story-breakdown
```

Quebra a demanda em épicos + histórias com critérios de aceite testáveis.

### 3. Criar branch da história

```
feat/nome-da-feature
fix/nome-do-bug
refactor/nome-da-mudanca
```

### 4. Implementar seguindo as convenções abaixo

### 5. Revisar antes do PR

```
/php-panel-review
```

Checklist de segurança (OWASP), PHP 8+, prepared statements, CSRF, `htmlspecialchars`, isolamento por `user_id`.

### 6. Abrir o PR

Criar via `gh pr create --base develop` ou API do GitHub. O base branch de features é sempre **`develop`**. Só release branches e hotfixes apontam para `main`.

### 7. Release

```
/release-prep
```

Sugere bump semver e gera CHANGELOG a partir dos commits.

---

## Branching Strategy (gitflow)

```
main                         ← produção (tags vX.Y.Z)
develop                      ← integração — base das features
feat/<nome-da-feature>       ← uma branch por demanda (sai de develop)
fix/<nome-do-bug>            ← uma branch por bug não urgente (sai de develop)
release/<versao>             ← preparação de release (sai de develop)
hotfix/<nome>                ← correção urgente em produção (sai de main)
```

**Regras:**

- Nunca commitar direto em `main` ou `develop`
- Features e fixes não urgentes saem de `develop`: `git fetch origin && git checkout -b feat/<nome> origin/develop`
- PRs de `feat/*` e `fix/*` apontam para **`develop`**
- Release: `release/vX.Y.Z` sai de `develop`, merge em `main` (com tag `vX.Y.Z`) **e** de volta em `develop`
- Hotfix: `hotfix/<nome>` sai de `main`, merge em `main` (com tag `vX.Y.Z+1`) **e** em `develop`

---

## Conventional Commits

```
feat(expenses): adiciona filtro de despesas variáveis
fix(auth): corrige rotação de token remember-me
chore: atualiza dependência PHPMailer
refactor(services): extrai YieldService do ReserveController
docs: atualiza documentation.md com módulo cripto
feat(crypto)!: remove suporte a BTC-only (BREAKING CHANGE)
```

| Prefixo                        | Versão bump   |
| ------------------------------ | ------------- |
| `feat:`                        | MINOR (2.1.0) |
| `fix:`                         | PATCH (2.0.1) |
| `feat!:` / `BREAKING CHANGE`   | MAJOR (3.0.0) |
| `chore:`, `refactor:`, `docs:` | Nenhum        |

---

## Skills disponíveis

### Processo

- `/story-breakdown` — Quebra demanda em épicos e histórias com critérios de aceite
- `/php-panel-review` — Revisa código PHP antes do merge (OWASP + PHP 8+ + convenções)
- `/release-prep` — Gera CHANGELOG + sugere bump semver

### Desenvolvimento

- `/php-panel-page-generator` — Gera entry-point + controller + view seguindo bootstrap, CSRF, `require_auth` e padrão MVC caseiro
- `/php-panel-schema` — Gera migrations MySQL idempotentes (InnoDB + utf8mb4), com FKs e índices corretos
- `/php-mysql-model` — Gera model PDO com CRUD + prepared statements + isolamento por `user_id`
- `/php-openrouter-client` — Gera chamada à OpenRouter para o Consultor IA com injeção de contexto financeiro
- `/feature-gate` — Adiciona feature nova em `features` + `plan_features` e mostra onde chamar `require_feature`
- `/i18n-sync` — Sincroniza chaves `__t()` usadas no código com `lang/pt.php` e `lang/en.php`
- `/deploy-money-planner` — Deploy incremental via FTPS (só envia arquivos alterados; preserva `uploads/profile/` no servidor)

---

## MCPs configurados

- **github** — Criação de issues, PRs e gerenciamento do repositório

**Configuração:** `.mcp.json` na raiz do projeto (gitignored). Use `.mcp.json.example` como template — basta copiar para `.mcp.json` e definir `GITHUB_PERSONAL_ACCESS_TOKEN` via env var do SO ou substituir direto no arquivo (o gitignore protege).

Se precisar rotacionar o token: GitHub → Settings → Developer settings → Personal access tokens.

---

## Convenções de código

### Toda página protegida

```php
<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/FooController.php';

require_auth();
(new FooController())->handle();
```

### Todo handler POST

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    // validar input (tipo/tamanho)
    // persistir via model
    // flash() + redirect()
}
```

### Controllers

- Expor **todas** as variáveis que a view precisa — a view não faz query.
- Usar `auth_id()` para pegar o ID do usuário logado.
- Usar `__t('chave')` em toda string visível ao usuário.
- Usar `ROOT_PATH . '/views/...'` para incluir a view.

### Models

- Construtor sem parâmetros; pega PDO via `db()` (singleton em `config/database.php`).
- **Toda** query filtra por `user_id = :auth_id` (exceto `exchange_rates` que é compartilhada).
- Prepared statements sempre — zero concatenação de strings em SQL.
- Retornar arrays associativos (`PDO::FETCH_ASSOC`).

### Views

- `<?= e($variavel) ?>` em todo output vindo do DB ou `$_GET/$_POST`.
- `<?= csrf_field() ?>` dentro de todo `<form method="post">`.
- Layout: `views/layouts/header.php` + `footer.php` (área logada), `public_header.php` + `public_footer.php` (páginas públicas), `admin_header.php` (admin). Cabeçalho de página `.ph` com frase do dado principal e `<?= theme_toggle() ?>`.
- Tabelas: `<section class="card list"><div class="scroll"><table class="tbl">` com `c-main`/`c-amt`/`c-meta`/`data-k` nas células — viram lista no celular.
- Confirmações: `<form data-confirm="texto">` (diálogo do app.js), nunca `confirm()` inline.
- CSS específico de tela em `assets/css/pages/<tela>.css` via `$pageCss = ['tela']`. Só variáveis de cor (tema claro e escuro).
- Valores: `money($v, $moeda)`, datas: `date_fmt()`. Ícones: `icon('nome')`.

### SQL & migrations

- Todo `CREATE TABLE` com `IF NOT EXISTS`. `ADD COLUMN`/`ADD INDEX` usam `information_schema` + `PREPARE` (a produção é MySQL 8 e não aceita `ADD COLUMN IF NOT EXISTS`; ver `018_user_theme.sql`).
- Todas as colunas em `snake_case`.
- FKs com `ON DELETE` explícito (`CASCADE` quando o dado não faz sentido sem o pai, `SET NULL` quando é opcional).
- Timestamps `DATETIME` (nunca `TIMESTAMP`).
- Índice em toda coluna usada em `WHERE`/`ORDER BY`/`JOIN`.
- Arquivos numerados: `database/migrations/NNN_descricao.sql`.

### Segurança (obrigatório)

- `password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12])` — nunca outro cost.
- `session_regenerate_id(true)` após login bem-sucedido.
- Remember-me: split-token, SHA-256 no DB, comparação com `hash_equals`, rotação a cada auto-login.
- Upload de arquivos: validar mime real com `finfo_file`, renomear para `{userId}_{timestamp}.{ext}`.
- Mensagens de erro ao usuário são genéricas (`flash('danger', __t('...'))`); detalhe técnico só em log.
- Nunca expor `Throwable::getMessage()` direto na UI.

### Qualidade

- Escrever arquivos **completos** no Edit (nada de trocar trechos pequenos quando o arquivo todo precisa ser coerente).
- Sem `var_dump`, `print_r`, `die()` esquecidos.
- Sem credenciais hardcoded — tudo via `.env`.
- Comentários só quando o "porquê" não é óbvio (nunca repetir o que o código já diz).

---

## Testes, análise e dependências

Ferramentas só de desenvolvimento (nunca vão para o servidor), fixadas para PHP 8.3 (`config.platform.php` no `composer.json`), a versão da hospedagem:

```bash
composer test        # PHPUnit: tests/Unit + tests/Integration (integração usa o banco do .env local e cria/apaga o próprio usuário)
composer stan        # PHPStan nível 5 (phpstan.neon; tests/phpstan-bootstrap.php define as constantes)
composer cs          # PHP-CS-Fixer em dry-run (.php-cs-fixer.dist.php); aplicar só nos arquivos tocados
composer check       # stan + test
```

**A hospedagem não roda Composer.** O `vendor/` local tem as ferramentas de dev e não é enviado pelo deploy. Quando o `require` (produção) mudar, gere o vendor de produção e suba por zip:

```bash
npm run vendor:zip   # build/vendor-prod.zip, só com o require (hoje: PHPMailer)
```

No cPanel: renomear `vendor/` → `vendor_old/`, enviar e extrair o zip na raiz, testar login e e-mail, apagar `vendor_old/` e o zip.

---

## Checklist antes de abrir o PR

- [ ] `require_auth()` (ou `require_guest()`) no entry-point
- [ ] `csrf_verify()` em todos os handlers POST
- [ ] `csrf_field()` em todos os formulários
- [ ] Prepared statements em 100% das queries
- [ ] `e()` em todo output dinâmico
- [ ] Filtro `user_id = :auth_id` em todas as queries do usuário
- [ ] Strings visíveis usam `__t()` (chaves em `lang/{pt,en}.php` ou no arquivo do módulo em `lang/{pt,en}/`)
- [ ] Se adicionou feature gateada: entrada em `features` + `plan_features`
- [ ] Migration numerada + idempotente (`CREATE TABLE IF NOT EXISTS`; colunas e índices via `information_schema` + `PREPARE`)
- [ ] Commit segue Conventional Commits
- [ ] `composer check` passando (PHPStan sem erros + testes verdes)
- [ ] `/php-panel-review` rodado e findings 🔴 Críticos corrigidos
