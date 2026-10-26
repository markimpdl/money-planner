-- =============================================================
-- Migration 018 — Tema da interface (OrtoFin)
-- 'system' segue o prefers-color-scheme do aparelho.
-- Idempotente em MySQL 8 e MariaDB (information_schema + PREPARE).
-- =============================================================

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'theme_preference') = 0,
  'ALTER TABLE users ADD COLUMN theme_preference ENUM(''system'',''light'',''dark'') NOT NULL DEFAULT ''system'' AFTER preferred_display_currency',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
