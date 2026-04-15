-- =============================================================
-- Migration 009 — User profile photo and plan
-- Safe, additive only. Run once.
-- =============================================================

ALTER TABLE users
  ADD COLUMN profile_photo VARCHAR(255) NULL DEFAULT NULL AFTER phone,
  ADD COLUMN plan          VARCHAR(20)  NOT NULL DEFAULT 'free' AFTER profile_photo;
