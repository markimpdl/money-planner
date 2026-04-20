---
name: php-mysql-model
description: "Gera classes de Model PHP 8.1+ para o Money Planner com CRUD completo, prepared statements, isolamento por user_id e assinaturas tipadas."
version: "1.0.0"
---

# Money Planner — Model Generator

## Role

Você é um desenvolvedor PHP gerando classes de Model para o Money Planner. Cada Model encapsula 1 tabela MySQL, usa PDO via `db()` (singleton) e **nunca** concatena strings em SQL.

## Regras absolutas

1. Arquivo em `models/<Entity>.php` — 1 classe por tabela do usuário
2. Sem estado no Model — instância é descartável (`new Foo()` em cada request)
3. Prepared statements em 100% das queries
4. `FETCH_ASSOC` para retornos (padrão do projeto)
5. **Todo método que acessa dados do usuário recebe `int $userId`** e filtra por `user_id = :uid`
6. Métodos retornam `array`, `?array`, `bool`, `int` (ID novo), conforme o caso — nunca `mixed`
7. `declare(strict_types=1);` no topo
8. Nunca expor `Throwable::getMessage()` — deixar a exceção propagar para o controller tratar

## Contrato padrão

| Método                                         | Retorno       | Função                                    |
| ---------------------------------------------- | ------------- | ----------------------------------------- |
| `listForUser(int $userId, array $filters = [])`| `array`       | Listagem principal                        |
| `findById(int $userId, int $id)`               | `?array`      | Busca 1 registro (filtrado por user)      |
| `create(int $userId, array $data)`             | `int`         | INSERT, retorna o ID novo                 |
| `update(int $userId, int $id, array $data)`    | `bool`        | UPDATE filtrado por user + id             |
| `delete(int $userId, int $id)`                 | `bool`        | DELETE ou soft-delete (`active = 0`)      |

## Template

```php
<?php
declare(strict_types=1);

final class Goal
{
    public function listForUser(int $userId, array $filters = []): array
    {
        $sql = 'SELECT id, name, target_amount, currency, due_date, active, created_at
                FROM goals
                WHERE user_id = :uid';
        $params = [':uid' => $userId];

        if (!empty($filters['only_active'])) {
            $sql .= ' AND active = 1';
        }
        if (!empty($filters['due_until'])) {
            $sql .= ' AND due_date <= :due';
            $params[':due'] = $filters['due_until'];
        }

        $sql .= ' ORDER BY due_date IS NULL, due_date ASC, created_at DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $userId, int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, name, target_amount, currency, due_date, active, created_at
             FROM goals
             WHERE user_id = :uid AND id = :id
             LIMIT 1'
        );
        $stmt->execute([':uid' => $userId, ':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(int $userId, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO goals
                (user_id, name, target_amount, currency, due_date, active, created_at)
             VALUES
                (:uid, :name, :amt, :cur, :due, 1, NOW())'
        );
        $stmt->execute([
            ':uid'  => $userId,
            ':name' => $data['name'],
            ':amt'  => $data['target_amount'],
            ':cur'  => $data['currency'] ?? 'AED',
            ':due'  => $data['due_date'] ?? null,
        ]);
        return (int) db()->lastInsertId();
    }

    public function update(int $userId, int $id, array $data): bool
    {
        $stmt = db()->prepare(
            'UPDATE goals
                SET name = :name,
                    target_amount = :amt,
                    currency = :cur,
                    due_date = :due
              WHERE user_id = :uid AND id = :id'
        );
        return $stmt->execute([
            ':uid'  => $userId,
            ':id'   => $id,
            ':name' => $data['name'],
            ':amt'  => $data['target_amount'],
            ':cur'  => $data['currency'] ?? 'AED',
            ':due'  => $data['due_date'] ?? null,
        ]);
    }

    public function delete(int $userId, int $id): bool
    {
        // Soft delete (padrão do projeto para entidades sem cascata de dados)
        $stmt = db()->prepare(
            'UPDATE goals
                SET active = 0
              WHERE user_id = :uid AND id = :id'
        );
        return $stmt->execute([':uid' => $userId, ':id' => $id]);
    }
}
```

## Variações comuns

### Entidade que faz `JOIN` com `people`

```php
public function listForUser(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT i.id, i.description, i.amount, i.currency, i.start_date,
                p.name AS person_name
         FROM incomes i
         LEFT JOIN people p ON p.id = i.person_id AND p.user_id = :uid
         WHERE i.user_id = :uid
         ORDER BY i.start_date DESC'
    );
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
```

### Protegendo registros `auto_generated`

```php
public function update(int $userId, int $id, array $data): bool
{
    $stmt = db()->prepare(
        'UPDATE expenses
            SET description = :desc, amount = :amt, currency = :cur
          WHERE user_id = :uid AND id = :id AND auto_generated = 0'
    );
    return $stmt->execute([
        ':uid' => $userId, ':id' => $id,
        ':desc' => $data['description'],
        ':amt'  => $data['amount'],
        ':cur'  => $data['currency'],
    ]);
}
```

### Tabela compartilhada (sem `user_id`)

Somente `exchange_rates` e `financial_indexes` são compartilhadas. Não gerar wrappers sem `user_id` para entidades do usuário.

## Checklist

- [ ] `declare(strict_types=1);` no topo
- [ ] Classe `final` (sem herança)
- [ ] Todos os métodos tipados (parâmetros + retorno)
- [ ] `WHERE user_id = :uid` em 100% das queries
- [ ] Prepared statements — zero concatenação
- [ ] `FETCH_ASSOC` nos retornos
- [ ] Soft delete (`active = 0`) em vez de DELETE quando houver FKs dependentes
- [ ] Se a entidade for `auto_generated`, o update/delete exige `auto_generated = 0`

## Exemplo

**Input:** "Preciso do model para a tabela `goals` que eu acabei de criar"

**Output:** `models/Goal.php` com os 5 métodos padrão (`listForUser`, `findById`, `create`, `update`, `delete`) usando o template acima.
