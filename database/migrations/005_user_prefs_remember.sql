-- =============================================================
-- Migration 005 — User display currency preference + Remember Me tokens
-- Safe, additive only. Run once.
-- =============================================================

-- Feature 1: persist display currency preference per user
-- NULL = no preference saved yet → falls back to AED (existing behavior)
ALTER TABLE users
  ADD COLUMN preferred_display_currency VARCHAR(3) NULL DEFAULT NULL
  AFTER preferred_language;

-- Feature 2: remember-me persistent login tokens
-- Uses split-token strategy: selector (lookup) + token_hash (verification)
-- Raw token is NEVER stored — only its SHA-256 hash.
CREATE TABLE IF NOT EXISTS remember_tokens (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED  NOT NULL,
  selector     VARCHAR(64)   NOT NULL COMMENT 'Public lookup key (hex, 32 chars)',
  token_hash   VARCHAR(64)   NOT NULL COMMENT 'SHA-256 hash of raw token (never stored plain)',
  expires_at   DATETIME      NOT NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_selector (selector),
  KEY idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
