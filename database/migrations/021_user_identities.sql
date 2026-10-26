-- =============================================================
-- Migration 021 — Login social (Google, Apple, Microsoft)
--
-- user_identities         uma linha por provedor conectado à conta
-- users.password_hash     passa a aceitar NULL: conta criada pelo login
--                         social não tem senha até a pessoa definir uma
-- Idempotente em MySQL 8 e MariaDB (information_schema + PREPARE).
-- =============================================================

CREATE TABLE IF NOT EXISTS user_identities (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED NOT NULL,
  provider          ENUM('google','apple','microsoft') NOT NULL,
  provider_user_id  VARCHAR(255) NOT NULL COMMENT 'claim sub do id_token',
  email             VARCHAR(150) NULL DEFAULT NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_identity_provider_sub (provider, provider_user_id),
  UNIQUE KEY uq_identity_user_provider (user_id, provider),
  CONSTRAINT fk_identities_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ddl = IF(
  (SELECT IS_NULLABLE FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'password_hash') = 'NO',
  'ALTER TABLE users MODIFY password_hash VARCHAR(255) NULL DEFAULT NULL',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
