-- =============================================================
-- Migration 022 — Controle de dívidas (a pagar e a receber)
-- Módulo isolado: não entra em saldo, projeções, receitas nem despesas.
-- Idempotente em MySQL 8 e MariaDB.
-- =============================================================

CREATE TABLE IF NOT EXISTS debts (
  id              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED     NOT NULL,
  direction       ENUM('payable','receivable') NOT NULL COMMENT 'payable = eu devo; receivable = me devem',
  counterparty    VARCHAR(120)     NOT NULL COMMENT 'Credor ou devedor',
  description     VARCHAR(255)     NULL,
  currency        CHAR(3)          NOT NULL DEFAULT 'BRL',
  principal       DECIMAL(15,2)    NOT NULL COMMENT 'Valor emprestado/financiado',
  total_interest  DECIMAL(15,2)    NOT NULL DEFAULT 0.00 COMMENT 'Juros totais do contrato',
  installments    SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Número de meses/parcelas',
  first_due_date  DATE             NOT NULL,
  notes           TEXT             NULL,
  closed_at       DATETIME         NULL COMMENT 'Encerrada manualmente (acordo, perdão, desistência)',
  created_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_debts_user (user_id, direction),
  CONSTRAINT fk_debts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS debt_payments (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  debt_id        INT UNSIGNED  NOT NULL,
  user_id        INT UNSIGNED  NOT NULL,
  paid_on        DATE          NOT NULL,
  amount         DECIMAL(15,2) NOT NULL,
  notes          VARCHAR(255)  NULL,
  receipt_path   VARCHAR(255)  NULL COMMENT 'Relativo a storage/receipts/',
  receipt_mime   VARCHAR(60)   NULL,
  receipt_name   VARCHAR(255)  NULL COMMENT 'Nome original do arquivo',
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_dp_debt (debt_id, paid_on),
  KEY idx_dp_user (user_id),
  CONSTRAINT fk_dp_debt FOREIGN KEY (debt_id) REFERENCES debts(id) ON DELETE CASCADE,
  CONSTRAINT fk_dp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gate: ligado nos dois planos por padrão. Fica como recurso "premium" com
-- vínculo em plan_features para aparecer na matriz do admin, onde dá para
-- desligar no Grátis sem publicar código.
INSERT IGNORE INTO features (name, is_premium) VALUES ('debt_tracking', 1);
UPDATE features SET is_premium = 1 WHERE name = 'debt_tracking';
INSERT IGNORE INTO plan_features (plan_id, feature_id)
SELECT p.id, f.id FROM plans p JOIN features f ON f.name = 'debt_tracking' WHERE p.id IN (1, 2);
