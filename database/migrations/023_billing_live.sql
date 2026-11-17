-- =============================================================
-- Migration 023 — Asaas em produção
--   - estrangeiro assina sem CPF (cpf_cnpj passa a aceitar NULL)
--   - foreign_customer: cliente criado com foreignCustomer=true
--   - pix_authorization_id: assinatura por Pix Automático (autorização
--     única; as mensalidades seguintes são debitadas sozinhas)
-- Idempotente em MySQL 8 e MariaDB (information_schema + PREPARE).
-- =============================================================

ALTER TABLE subscriptions MODIFY cpf_cnpj VARCHAR(14) NULL DEFAULT NULL;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND COLUMN_NAME = 'foreign_customer') = 0,
  'ALTER TABLE subscriptions ADD COLUMN foreign_customer TINYINT(1) NOT NULL DEFAULT 0 AFTER cpf_cnpj',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND COLUMN_NAME = 'pix_authorization_id') = 0,
  'ALTER TABLE subscriptions ADD COLUMN pix_authorization_id VARCHAR(60) NULL DEFAULT NULL AFTER asaas_subscription_id',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND INDEX_NAME = 'uq_subscriptions_pix_auth') = 0,
  'ALTER TABLE subscriptions ADD UNIQUE KEY uq_subscriptions_pix_auth (pix_authorization_id)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND INDEX_NAME = 'idx_subscriptions_customer') = 0,
  'ALTER TABLE subscriptions ADD KEY idx_subscriptions_customer (asaas_customer_id)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Eventos com erro ficam para reprocessar pelo admin (o endpoint sempre
-- responde 200 para o Asaas não pausar a fila).
SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'asaas_webhook_events' AND INDEX_NAME = 'idx_webhook_pending') = 0,
  'ALTER TABLE asaas_webhook_events ADD KEY idx_webhook_pending (processed_at, id)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
