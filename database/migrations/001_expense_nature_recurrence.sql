-- =============================================================
-- Migration 001 — expense_nature + recurrence_interval/unit
-- Safe incremental migration — no data loss
-- Run once on production database
-- =============================================================

-- Step 1: Add expense_nature column
-- Default 'variable' covers all existing records safely
ALTER TABLE `expenses`
    ADD COLUMN `expense_nature` ENUM('fixed','variable') NOT NULL DEFAULT 'variable'
    AFTER `entry_type`;

-- Step 2: Add recurrence_interval column
-- NULL = not applicable (unique expenses)
ALTER TABLE `expenses`
    ADD COLUMN `recurrence_interval` TINYINT UNSIGNED NULL DEFAULT NULL
    AFTER `expense_nature`;

-- Step 3: Add recurrence_unit column
-- NULL = not applicable (unique expenses)
ALTER TABLE `expenses`
    ADD COLUMN `recurrence_unit` ENUM('week','month') NULL DEFAULT NULL
    AFTER `recurrence_interval`;

-- Step 4: Backfill existing recurring expenses
-- Give them the original behaviour: every 1 month
UPDATE `expenses`
    SET `recurrence_interval` = 1,
        `recurrence_unit`     = 'month'
    WHERE `entry_type` = 'recurring'
      AND `recurrence_interval` IS NULL;

-- Verify (optional — run manually to confirm)
-- SELECT id, entry_type, expense_nature, recurrence_interval, recurrence_unit
-- FROM expenses ORDER BY id;
