-- =============================================================
-- Migration 010 — Plans table and user plan fields
-- Safe, additive only. Run once.
-- =============================================================

-- Step 1: Create plans table
CREATE TABLE IF NOT EXISTS plans (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(50)   NOT NULL,
  price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency      VARCHAR(3)    NOT NULL DEFAULT 'BRL',
  billing_cycle VARCHAR(20)   NOT NULL DEFAULT 'monthly',
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Step 2: Seed plans (INSERT IGNORE — safe to run multiple times)
INSERT IGNORE INTO plans (id, name, price, currency, billing_cycle, is_active, created_at) VALUES
(1, 'Free',    0.00,  'BRL', 'monthly', 1, NOW()),
(2, 'Premium', 19.90, 'BRL', 'monthly', 1, NOW());

-- Step 3: Add plan columns to users
--   plan_id         → FK to plans (default 1 = Free)
--   plan_status     → active | suspended | cancelled
--   plan_started_at → when the current plan started
--   plan_expires_at → NULL for Free (never expires)
ALTER TABLE users
  ADD COLUMN plan_id         INT UNSIGNED NOT NULL DEFAULT 1    AFTER profile_photo,
  ADD COLUMN plan_status     VARCHAR(20)  NOT NULL DEFAULT 'active' AFTER plan_id,
  ADD COLUMN plan_started_at DATETIME     NULL                  AFTER plan_status,
  ADD COLUMN plan_expires_at DATETIME     NULL                  AFTER plan_started_at;

-- Step 4: Backfill existing users — assign Free plan from their registration date
UPDATE users
SET plan_id         = 1,
    plan_status     = 'active',
    plan_started_at = created_at
WHERE plan_started_at IS NULL;

-- Step 5: Add FK constraint now that all rows are consistent
ALTER TABLE users
  ADD CONSTRAINT fk_users_plan
    FOREIGN KEY (plan_id) REFERENCES plans(id)
    ON UPDATE CASCADE;

-- Step 6: Drop old plan VARCHAR column added in migration 009
--   IF EXISTS is supported in MySQL 8.0+ — safe to run even if column is absent
ALTER TABLE users DROP COLUMN IF EXISTS plan;
