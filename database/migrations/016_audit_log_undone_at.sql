-- =============================================================
-- Migration 016 — audit_log.undone_at
-- Marks audit_log rows whose action was reverted via /undo.php
-- so the audit listing can hide / strikethrough them by default.
--
-- The undone_at column is set by UndoService::revert() when the
-- inverse SQL succeeds. NULL means "not undone".
--
-- MySQL 8 não aceita ADD COLUMN/INDEX IF NOT EXISTS (só MariaDB), então a
-- idempotência é feita consultando information_schema antes do ALTER.
-- =============================================================

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'undone_at') = 0,
  'ALTER TABLE audit_log ADD COLUMN undone_at DATETIME NULL DEFAULT NULL COMMENT ''When the recorded action was reverted via /undo.php; NULL = still in effect''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Filter index: list "active" audits (undone_at IS NULL) per user fast.
SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND INDEX_NAME = 'idx_audit_user_undone_created') = 0,
  'ALTER TABLE audit_log ADD INDEX idx_audit_user_undone_created (user_id, undone_at, created_at)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
