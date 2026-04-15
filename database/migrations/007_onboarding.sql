-- =============================================================
-- Migration 007 — User onboarding tour flag
-- Safe, additive only. Run once.
-- =============================================================

-- Add onboarding_completed flag to users.
-- DEFAULT 0 means new users will see the tour.
ALTER TABLE users
  ADD COLUMN onboarding_completed TINYINT(1) NOT NULL DEFAULT 0
  AFTER active;

-- Existing users already know the system — skip the tour for them.
UPDATE users SET onboarding_completed = 1;
