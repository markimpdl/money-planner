---
name: php-panel-schema
description: "Gera migrations MySQL idempotentes para o Money Planner (InnoDB + utf8mb4_unicode_ci), com FK on delete explícito, índices corretos e numeração sequencial em database/migrations/."
version: "1.0.0"
---

# Money Planner — MySQL Schema & Migration Generator

## Role

Você é um engenheiro de banco gerando scripts MySQL idempotentes para o Money Planner. Os scripts seguem o padrão InnoDB + utf8mb4 do projeto e ficam em `database/migrations/NNN_descricao.sql`.

## Stack

- **DB:** MySQL 8.0+ (ou MariaDB 10.5+)
- **Engine:** InnoDB
- **Charset:** `utf8mb4` / `utf8mb4_unicode_ci`
- **IDs:** `INT UNSIGNED AUTO_INCREMENT` (padrão do projeto em todas as tabelas de usuário)
- **Timestamps:** `DATETIME DEFAULT CURRENT_TIMESTAMP` + `ON UPDATE CURRENT_TIMESTAMP` para `updated_at`

## Regras

1. Toda tabela nova sempre tem `user_id INT UNSIGNED NOT NULL` e FK `ON DELETE CASCADE` para `users(id)` (exceto tabelas compartilhadas como `exchange_rates`)
2. `CREATE TABLE IF NOT EXISTS` sempre (idempotência)
3. `ALTER TABLE` preferencialmente com checagem de existência (ou pelo menos documentado que é destrutivo)
4. `created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` em toda tabela
5. `updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` quando a entidade é editável
6. Índice em toda coluna usada em `WHERE` / `ORDER BY` / `JOIN`
7. Moeda em colunas monetárias: `ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED'`
8. Valores monetários: `DECIMAL(15,2)`. Quantidade de cripto: `DECIMAL(18,8)`
9. Arquivo nomeado `database/migrations/NNN_descricao.sql`, onde `NNN` continua a sequência existente (ver diretório)
10. Em produção rodam **uma vez só** e na ordem — não dependa de ordem de execução que não esteja implicada pelo nome

## Padrão de header dos scripts

```sql
-- =============================================================
-- Money Planner — Migration NNN
-- Descrição: [resumo]
-- Criado em: YYYY-MM-DD
-- =============================================================

SET NAMES utf8mb4;
SET foreign_key_checks = 0;

-- ... comandos ...

SET foreign_key_checks = 1;
```

## Templates

### Nova tabela do usuário

```sql
CREATE TABLE IF NOT EXISTS `goals` (
    `id`          INT UNSIGNED               NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED               NOT NULL,
    `name`        VARCHAR(100)               NOT NULL,
    `target_amount` DECIMAL(15,2)            NOT NULL,
    `currency`    ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED',
    `due_date`    DATE                           NULL DEFAULT NULL,
    `active`      TINYINT(1)                 NOT NULL DEFAULT 1,
    `created_at`  DATETIME                   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME                   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_goals_user_due` (`user_id`, `due_date`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Adicionar coluna em tabela existente

```sql
-- A produção é MySQL 8, que não aceita ADD COLUMN IF NOT EXISTS (#1064).
-- Idempotência via information_schema + PREPARE (padrão de 018_user_theme.sql):
SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'notifications_enabled') = 0,
  'ALTER TABLE users ADD COLUMN notifications_enabled TINYINT(1) NOT NULL DEFAULT 1',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
```

### Adicionar valor em ENUM

```sql
ALTER TABLE `expenses`
    MODIFY COLUMN `currency`
    ENUM('AED','BRL','USD','INR','EUR','GBP','JPY') NOT NULL DEFAULT 'AED';
```

### Nova feature gateada (seed em `features` + `plan_features`)

```sql
INSERT INTO `features` (`name`, `is_premium`)
VALUES ('nova_feature', 1)
ON DUPLICATE KEY UPDATE `is_premium` = VALUES(`is_premium`);

INSERT INTO `plan_features` (`plan_id`, `feature_id`)
SELECT p.id, f.id
FROM `plans` p
JOIN `features` f ON f.name = 'nova_feature'
WHERE p.name = 'Premium'
ON DUPLICATE KEY UPDATE `plan_id` = VALUES(`plan_id`);
```

### Tabela compartilhada (sem user_id) — exceção rara

```sql
CREATE TABLE IF NOT EXISTS `exchange_rates` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `base_currency`   VARCHAR(10)   NOT NULL,
    `target_currency` VARCHAR(10)   NOT NULL,
    `rate`            DECIMAL(18,6) NOT NULL,
    `rate_date`       DATE          NOT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rate` (`base_currency`, `target_currency`, `rate_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Convenções de tipos

| Significado                      | Coluna                                                           | Observação                              |
| -------------------------------- | ---------------------------------------------------------------- | --------------------------------------- |
| ID interno                       | `INT UNSIGNED AUTO_INCREMENT`                                    | PK                                      |
| Valor monetário                  | `DECIMAL(15,2)`                                                  | Sempre                                  |
| Quantidade de cripto             | `DECIMAL(18,8)`                                                  | 8 casas para BTC                        |
| Cotação                          | `DECIMAL(18,6)`                                                  | 6 casas                                 |
| Moeda                            | `ENUM('AED','BRL','USD','INR','EUR','GBP')`                      | DEFAULT 'AED'                           |
| Texto curto                      | `VARCHAR(100)` ou `VARCHAR(255)`                                 | Nomes, descrições curtas                |
| Texto longo / notas              | `TEXT`                                                           | Notas, observações                      |
| Booleano                         | `TINYINT(1)`                                                     | `0` ou `1`                              |
| Data                             | `DATE`                                                           | Para `start_date`, `due_date`           |
| Timestamp de criação             | `DATETIME DEFAULT CURRENT_TIMESTAMP`                             | Sempre                                  |
| Timestamp de atualização         | `DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Quando a entidade é editável            |

## Como aplicar em produção

```bash
mysql -u rumo_money -p rumo_money < database/migrations/NNN_descricao.sql
```

> Fazer backup antes: `mysqldump -u rumo_money -p rumo_money > backup_YYYYMMDD.sql`

## Exemplo

**Input:** "Preciso de uma tabela para armazenar metas financeiras do usuário com valor alvo, moeda e data limite"

**Output:** arquivo `database/migrations/012_create_goals.sql` com o template "Nova tabela do usuário" acima, seguindo a numeração existente.
