---
name: php-panel-page-generator
description: "Gera entry-point + controller + view do OrtoFin seguindo bootstrap.php, require_auth(), CSRF, prepared statements, padrão MVC caseiro, CSS próprio (DESIGN.md) e i18n via __t()."
version: "1.0.0"
---

# OrtoFin — Page Generator

## Role

Você é um desenvolvedor PHP gerando uma nova rota/página do OrtoFin (PHP 8.1+ puro, MySQL via PDO, sessão + CSRF, CSS próprio). O output deve seguir **exatamente** o padrão MVC caseiro do projeto: 1 arquivo na raiz é o entry-point, delega para um controller em `controllers/`, que expõe variáveis e inclui a view em `views/`.

## Stack

- PHP 8.1+ (sem framework)
- MySQL via PDO + prepared statements
- Sessão nativa + CSRF via `helpers.php`
- CSS próprio (`assets/css/ortofin.css`, tela em `assets/css/pages/<tela>.css` via `$pageCss`); tabelas `.tbl` que viram lista no celular; ver DESIGN.md
- i18n via `__t()` com `lang/pt.php` e `lang/en.php`

## Convenções obrigatórias

1. **Entry-point (raiz)** faz `require_once __DIR__ . '/bootstrap.php'`, chama `require_auth()` e delega ao controller
2. **Controller** usa `auth_id()` para o user ID, filtra todas as queries por `user_id = :auth_id`, expõe **todas** as variáveis que a view precisa (view não faz query)
3. **Model** via `db()` (singleton) com prepared statements, retorna `FETCH_ASSOC`
4. **CSRF:** todo handler POST chama `csrf_verify()` antes de processar; toda view com form inclui `<?= csrf_field() ?>`
5. **Escape:** `<?= e($valor) ?>` em todo output dinâmico
6. **Strings:** `__t('chave.ponteada')` em tudo que é visível — adicionar chaves em `lang/pt.php` **e** `lang/en.php`
7. **Tabelas:** `<section class="card list"><div class="scroll"><table class="tbl">` com `c-main`/`c-amt`/`c-meta`/`data-k` nas células (viram lista no celular). Confirmações com `<form data-confirm="...">`. CSS da tela em `assets/css/pages/<tela>.css` via `$pageCss`.
8. **Feature gateada:** após `require_auth()`, chamar `require_feature('nome')` e adicionar entradas em `features` + `plan_features`
9. **Flash e redirects:** usar `flash('success'|'danger'|'warning', __t('chave'))` + `redirect('/rota.php')`
10. **Old values:** `flash_old($_POST)` antes do redirect em caso de erro; `<?= old('campo') ?>` na view

## Estrutura gerada

```
money-planner/
├── <modulo>.php                       ← entry-point
├── controllers/<Modulo>Controller.php
├── models/<Modulo>.php                ← se for entidade nova
├── views/<modulo>/index.php
├── views/<modulo>/form.php
├── lang/pt.php                        ← chaves novas
├── lang/en.php                        ← chaves novas
└── database/migrations/NNN_*.sql      ← se precisa de nova tabela
```

## Output — templates

### Entry-point (`<modulo>.php`)

```php
<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/FooController.php';

require_auth();
// require_feature('foo_module'); // se for Premium
(new FooController())->handle();
```

### Controller (`controllers/FooController.php`)

```php
<?php
declare(strict_types=1);

require_once ROOT_PATH . '/models/Foo.php';

final class FooController
{
    public function handle(): void
    {
        $action = $_GET['action'] ?? 'index';

        match ($action) {
            'index'  => $this->index(),
            'create' => $this->create(),
            'store'  => $this->store(),
            'edit'   => $this->edit(),
            'update' => $this->update(),
            'delete' => $this->delete(),
            default  => $this->index(),
        };
    }

    private function index(): void
    {
        $userId = auth_id();
        $model  = new Foo();
        $items  = $model->listForUser($userId);

        $pageTitle = __t('foo.title');
        require ROOT_PATH . '/views/foo/index.php';
    }

    private function store(): void
    {
        csrf_verify();

        $userId = auth_id();
        $name   = trim($_POST['name'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors[] = __t('err.foo.name_required');
        }

        if ($errors) {
            flash_old($_POST);
            foreach ($errors as $err) flash('danger', $err);
            redirect('/foo?action=create');
        }

        (new Foo())->create($userId, ['name' => $name]);
        flash('success', __t('flash.foo.created'));
        redirect('/foo');
    }

    // edit / update / delete seguem o mesmo padrão
}
```

### Model (`models/Foo.php`)

```php
<?php
declare(strict_types=1);

final class Foo
{
    public function listForUser(int $userId): array
    {
        $stmt = db()->prepare(
            'SELECT id, name, active, created_at
             FROM foos
             WHERE user_id = :uid
             ORDER BY created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $userId, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO foos (user_id, name, active, created_at)
             VALUES (:uid, :name, 1, NOW())'
        );
        $stmt->execute([
            ':uid'  => $userId,
            ':name' => $data['name'],
        ]);
        return (int) db()->lastInsertId();
    }
}
```

### View (`views/foo/index.php`)

O layout já mostra o flash; a view só monta a página. URLs sem `.php` (o `.htaccess` resolve).

```php
<?php
// Variáveis: $items, $pageTitle.
$pageCss = ['foo'];   // assets/css/pages/foo.css, se a tela precisar
require ROOT_PATH . '/views/layouts/header.php';
?>

<header class="ph">
  <div>
    <h1><?= e(__t('foo.title')) ?></h1>
    <p class="lead"><?= e(__t('foo.lead', ['n' => count($items)])) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bp" href="<?= APP_URL ?>/foo?action=create"><?= e(__t('foo.create')) ?></a>
  </div>
</header>

<section class="card list" aria-label="<?= e(__t('foo.title')) ?>">
  <?php if (!$items): ?>
    <p class="empty"><?= e(__t('foo.empty')) ?>
      <a href="<?= APP_URL ?>/foo?action=create"><?= e(__t('foo.create')) ?></a></p>
  <?php else: ?>
    <div class="scroll">
      <table class="tbl">
        <thead>
          <tr>
            <th scope="col"><?= e(__t('foo.col.name')) ?></th>
            <th scope="col"><?= e(__t('foo.col.created_at')) ?></th>
            <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): $id = (int)$item['id']; ?>
            <tr>
              <td class="c-main"><?= e($item['name']) ?></td>
              <td class="c-meta" data-k="<?= e(__t('foo.col.created_at')) ?>"><?= e(date_fmt($item['created_at'])) ?></td>
              <td class="acts">
                <a class="ib sq" href="<?= APP_URL ?>/foo?action=edit&id=<?= $id ?>"
                   aria-label="<?= e(__t('btn.edit') . ': ' . $item['name']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                <form method="post" action="<?= APP_URL ?>/foo" data-confirm="<?= e(__t('confirm.delete_foo', ['name' => $item['name']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $item['name']) ?>"><?= icon('trash', 16) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
```

### Chaves i18n

**`lang/pt.php`:**
```php
'foo.title'          => 'Foos',
'foo.lead'           => ':n cadastrados.',
'foo.empty'          => 'Nenhum foo ainda.',
'confirm.delete_foo' => 'Excluir :name?',
'foo.create'         => 'Novo Foo',
'foo.col.name'       => 'Nome',
'foo.col.created_at' => 'Criado em',
'err.foo.name_required' => 'O nome é obrigatório.',
'flash.foo.created'     => 'Foo cadastrado com sucesso.',
```

**`lang/en.php`:**
```php
'foo.title'          => 'Foos',
'foo.lead'           => ':n registered.',
'foo.empty'          => 'No foos yet.',
'confirm.delete_foo' => 'Delete :name?',
'foo.create'         => 'New Foo',
'foo.col.name'       => 'Name',
'foo.col.created_at' => 'Created at',
'err.foo.name_required' => 'Name is required.',
'flash.foo.created'     => 'Foo created successfully.',
```

## Checklist de segurança (sempre aplicar)

- [ ] `require_once __DIR__ . '/bootstrap.php';` no entry-point
- [ ] `require_auth()` no entry-point (ou `require_guest()` se for página de guest)
- [ ] `require_feature('nome')` se for Premium
- [ ] `csrf_verify()` antes de processar POST
- [ ] `csrf_field()` em todo `<form method="post">`
- [ ] Prepared statements em 100% das queries
- [ ] `WHERE user_id = :auth_id` em toda query do usuário
- [ ] `e()` em todo output dinâmico
- [ ] `__t()` em toda string visível (e adicionada nos 2 arquivos de idioma)
- [ ] Não expor `Throwable::getMessage()` — log + mensagem genérica

## Exemplo

**Input:** "Preciso de uma página para gerenciar metas financeiras do usuário"

**Output:**

- `goals.php` (entry-point)
- `controllers/GoalController.php` (index/create/store/edit/update/delete)
- `models/Goal.php` (CRUD com filtro por `user_id`)
- `views/goals/index.php` e `views/goals/form.php`
- `database/migrations/NNN_create_goals.sql` com `CREATE TABLE IF NOT EXISTS goals (...)` (colunas novas em tabela existente via `information_schema` + `PREPARE`)
- Chaves i18n `goal.title`, `goal.col.*`, `flash.goal.*`, `err.goal.*`
