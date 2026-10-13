-- =============================================================
-- Migration 017 — Origem dos lançamentos (Consultor IA)
-- Marca receitas, despesas e patrimônio criados pelo chat do
-- Consultor IA, e a trilha de auditoria das ações feitas por ele.
-- 'manual' = formulário (default, cobre todo o histórico existente).
--
-- MySQL 8 não aceita ADD COLUMN IF NOT EXISTS (só MariaDB), então a
-- idempotência é feita consultando information_schema antes do ALTER.
-- =============================================================

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'incomes' AND COLUMN_NAME = 'source') = 0,
  'ALTER TABLE incomes ADD COLUMN source ENUM(''manual'',''consultant'') NOT NULL DEFAULT ''manual'' COMMENT ''Onde o lançamento foi criado''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'expenses' AND COLUMN_NAME = 'source') = 0,
  'ALTER TABLE expenses ADD COLUMN source ENUM(''manual'',''consultant'') NOT NULL DEFAULT ''manual'' COMMENT ''Onde o lançamento foi criado''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'assets' AND COLUMN_NAME = 'source') = 0,
  'ALTER TABLE assets ADD COLUMN source ENUM(''manual'',''consultant'') NOT NULL DEFAULT ''manual'' COMMENT ''Onde o patrimônio foi criado''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'source') = 0,
  'ALTER TABLE audit_log ADD COLUMN source ENUM(''manual'',''consultant'') NOT NULL DEFAULT ''manual'' COMMENT ''Origem da ação: formulário ou Consultor IA''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
