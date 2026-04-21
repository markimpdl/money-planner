-- =============================================================
-- Migration 013 — Analytics opt-in timestamp
-- Explicit consent for Google Analytics 4 tracking.
-- NULL = not consented (default, no tracking); DATETIME = consent granted at given moment.
-- Revoking consent sets this back to NULL.
-- =============================================================

ALTER TABLE users
  ADD COLUMN analytics_consent_at DATETIME NULL DEFAULT NULL
  COMMENT 'Timestamp when user opted in to analytics tracking; NULL = not consented';
