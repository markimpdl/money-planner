-- =============================================================
-- Migration 016 — audit_log.undone_at
-- Marks audit_log rows whose action was reverted via /undo.php
-- so the audit listing can hide / strikethrough them by default.
--
-- The undone_at column is set by UndoService::revert() when the
-- inverse SQL succeeds. NULL means "not undone".
-- =============================================================

ALTER TABLE audit_log
  ADD COLUMN IF NOT EXISTS undone_at DATETIME NULL DEFAULT NULL
    COMMENT 'When the recorded action was reverted via /undo.php; NULL = still in effect';

-- Filter index: list "active" audits (undone_at IS NULL) per user fast.
ALTER TABLE audit_log
  ADD INDEX IF NOT EXISTS idx_audit_user_undone_created (user_id, undone_at, created_at);
