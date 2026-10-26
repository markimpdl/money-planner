-- =============================================================
-- Migration 020 — Painel administrativo
--
-- users.is_admin          papel de administrador (promover com
--                         database/scripts/promote_admin.sql)
-- users.last_login_at     "ativas em 30 dias" e "último acesso"
-- users.signup_provider   email | google | apple | microsoft
-- audit_log.actor_id      quem fez a ação quando não foi o dono da conta
-- app_settings            configurações editáveis no admin (IA, Asaas);
--                         chave ausente = vale o .env
-- llm_usage_log           cada chamada ao OpenRouter (métricas e limites)
-- service_events          sinais de saúde dos serviços externos
-- Idempotente em MySQL 8 e MariaDB (information_schema + PREPARE).
-- =============================================================

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_admin') = 0,
  'ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER active',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login_at') = 0,
  'ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER is_admin, ADD INDEX idx_users_last_login (last_login_at)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'signup_provider') = 0,
  'ALTER TABLE users ADD COLUMN signup_provider VARCHAR(20) NOT NULL DEFAULT ''email'' AFTER last_login_at',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_created') = 0,
  'ALTER TABLE users ADD INDEX idx_users_created (created_at)',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'actor_id') = 0,
  'ALTER TABLE audit_log ADD COLUMN actor_id INT UNSIGNED NULL DEFAULT NULL COMMENT ''Administrador que fez a ação (NULL = o próprio usuário)''',
  'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill aproximado: quem nunca teve login registrado conta a partir do cadastro.
UPDATE users SET last_login_at = updated_at WHERE last_login_at IS NULL;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key   VARCHAR(80)  NOT NULL,
  setting_value TEXT         NOT NULL,
  updated_by    INT UNSIGNED NULL DEFAULT NULL,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_app_settings_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS llm_usage_log (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED    NULL DEFAULT NULL,
  kind           ENUM('message','chat','extract','test') NOT NULL COMMENT 'message = 1 por mensagem do usuário (limite diário)',
  model          VARCHAR(120)    NULL DEFAULT NULL,
  used_fallback  TINYINT(1)      NOT NULL DEFAULT 0,
  ok             TINYINT(1)      NOT NULL,
  latency_ms     INT UNSIGNED    NOT NULL DEFAULT 0,
  created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_llm_usage_created (created_at),
  KEY idx_llm_usage_user_created (user_id, created_at),
  CONSTRAINT fk_llm_usage_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_events (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  service     VARCHAR(30)     NOT NULL COMMENT 'openrouter | rates | crypto | asaas | smtp',
  ok          TINYINT(1)      NOT NULL,
  detail      VARCHAR(255)    NULL DEFAULT NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_service_events_service_created (service, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
