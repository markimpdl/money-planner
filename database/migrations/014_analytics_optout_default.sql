-- =============================================================
-- Migration 014 — Switch analytics to opt-out default
--
-- Backfills analytics_consent_at for all existing users who had
-- NULL (legacy accounts from before opt-out rollout).
-- From this point on, AuthController::register also sets the
-- timestamp automatically on new accounts.
--
-- Users can still revoke consent at any time via /profile.php
-- (sets the column back to NULL).
-- =============================================================

UPDATE users
   SET analytics_consent_at = NOW(),
       updated_at           = NOW()
 WHERE analytics_consent_at IS NULL;
