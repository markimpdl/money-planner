-- =============================================================
-- Migration 012 — LGPD consent timestamp
-- Records when the user accepted the Privacy Policy + Terms.
-- NULL = legacy account (grandfathered, created before LGPD-03).
-- =============================================================

ALTER TABLE users
  ADD COLUMN consent_accepted_at DATETIME NULL DEFAULT NULL
  COMMENT 'Timestamp when user accepted privacy+terms on registration';
