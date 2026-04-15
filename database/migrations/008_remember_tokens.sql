-- =============================================================
-- Migration 008 — Remember-me persistent login tokens
-- Uses CREATE TABLE IF NOT EXISTS — safe to run even if
-- migration 005 was already applied previously.
-- =============================================================

CREATE TABLE IF NOT EXISTS remember_tokens (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED  NOT NULL,
  selector     VARCHAR(64)   NOT NULL COMMENT 'Public lookup key (hex, 32 chars)',
  token_hash   VARCHAR(64)   NOT NULL COMMENT 'SHA-256 hash of raw token',
  expires_at   DATETIME      NOT NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_selector (selector),
  KEY idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
