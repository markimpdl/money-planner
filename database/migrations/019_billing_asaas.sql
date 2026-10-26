-- =============================================================
-- Migration 019 — Assinatura Premium via Asaas (Pix e cartão)
--
-- subscriptions          1 assinatura Asaas por linha (a vigente é a mais
--                        recente não cancelada do usuário)
-- payments               cada cobrança mensal gerada pela assinatura
-- asaas_webhook_events   eventos recebidos (idempotência por event_id)
-- users.country          onde a pessoa mora (BR = Pix + cartão; fora = cartão)
--
-- Dados de cartão NUNCA são gravados: só bandeira, 4 últimos dígitos e o
-- token de cartão devolvido pelo Asaas.
-- Idempotente em MySQL 8 e MariaDB (information_schema + PREPARE).
-- =============================================================

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'country') = 0,
  'ALTER TABLE users ADD COLUMN country CHAR(2) NULL DEFAULT NULL COMMENT ''ISO 3166-1 alfa-2'' AFTER phone',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id               INT UNSIGNED  NOT NULL,
  plan_id               INT UNSIGNED  NOT NULL,
  environment           ENUM('mock','sandbox','production') NOT NULL,
  asaas_customer_id     VARCHAR(60)   NULL DEFAULT NULL,
  asaas_subscription_id VARCHAR(60)   NULL DEFAULT NULL,
  billing_type          ENUM('PIX','CREDIT_CARD') NOT NULL,
  status                ENUM('pending','active','overdue','canceled','failed') NOT NULL DEFAULT 'pending',
  value                 DECIMAL(10,2) NOT NULL,
  currency              CHAR(3)       NOT NULL DEFAULT 'BRL',
  country               CHAR(2)       NOT NULL,
  cpf_cnpj              VARCHAR(14)   NOT NULL,
  card_brand            VARCHAR(20)   NULL DEFAULT NULL,
  card_last4            CHAR(4)       NULL DEFAULT NULL,
  card_token            VARCHAR(100)  NULL DEFAULT NULL,
  next_due_date         DATE          NULL DEFAULT NULL,
  canceled_at           DATETIME      NULL DEFAULT NULL,
  created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subscriptions_asaas (asaas_subscription_id),
  KEY idx_subscriptions_user_created (user_id, created_at),
  KEY idx_subscriptions_status (status),
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED  NOT NULL,
  subscription_id   INT UNSIGNED  NULL DEFAULT NULL,
  asaas_payment_id  VARCHAR(60)   NOT NULL,
  billing_type      ENUM('PIX','CREDIT_CARD') NOT NULL,
  value             DECIMAL(10,2) NOT NULL,
  net_value         DECIMAL(10,2) NULL DEFAULT NULL,
  status            VARCHAR(40)   NOT NULL COMMENT 'Status do Asaas: PENDING, RECEIVED, CONFIRMED, OVERDUE, REFUNDED...',
  due_date          DATE          NULL DEFAULT NULL,
  paid_at           DATETIME      NULL DEFAULT NULL,
  pix_payload       TEXT          NULL,
  pix_qr_image      MEDIUMTEXT    NULL COMMENT 'PNG em base64 devolvido pelo Asaas',
  pix_expires_at    DATETIME      NULL DEFAULT NULL,
  invoice_url       VARCHAR(255)  NULL DEFAULT NULL,
  failure_reason    VARCHAR(255)  NULL DEFAULT NULL,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_asaas (asaas_payment_id),
  KEY idx_payments_user_created (user_id, created_at),
  KEY idx_payments_created (created_at),
  KEY idx_payments_status (status),
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asaas_webhook_events (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  event_id      VARCHAR(100)  NOT NULL,
  event         VARCHAR(60)   NOT NULL,
  payload       LONGTEXT      NOT NULL,
  processed_at  DATETIME      NULL DEFAULT NULL,
  attempts      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  error         VARCHAR(255)  NULL DEFAULT NULL,
  received_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_webhook_event (event_id),
  KEY idx_webhook_received (received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matriz do protótipo (AdminPlanos): o Orto para registrar o dia a dia é
-- do Grátis; Cripto, Projeções e Extrato em PDF seguem só no Premium.
INSERT IGNORE INTO plan_features (plan_id, feature_id)
SELECT 1, id FROM features WHERE name = 'ai_consultor';
