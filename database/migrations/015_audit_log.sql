-- =============================================================
-- Migration 015 — Audit log
-- Tracks all CUD (create / update / delete) operations performed
-- by a user across modules: income, expense, reserve, asset,
-- crypto, budget, person, profile.
--
-- Records older than 30 days are purged by a daily cron
-- (scripts/cron/purge-audit-log.php — implemented in AUDIT-08).
--
-- The audit_log is also the source of truth for the UNDO module:
-- /undo.php uses data_before / data_after to revert an action
-- within a 10-second window.
-- =============================================================

CREATE TABLE IF NOT EXISTS audit_log (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED    NOT NULL,
  module       VARCHAR(50)     NOT NULL                                   COMMENT 'income | expense | reserve | asset | crypto | budget | person | profile',
  action       ENUM('create','update','delete') NOT NULL,
  entity_id    INT UNSIGNED    NULL                                       COMMENT 'id of affected row; NULL when not applicable',
  entity_label VARCHAR(255)    NULL                                       COMMENT 'human-readable description, e.g. "Salário Marco — 5000 AED"',
  data_before  JSON            NULL                                       COMMENT 'snapshot before change; NULL for create',
  data_after   JSON            NULL                                       COMMENT 'snapshot after change; NULL for delete',
  created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_audit_user_created        (user_id, created_at),
  INDEX idx_audit_user_module_created (user_id, module, created_at),
  CONSTRAINT fk_audit_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
