-- =============================================================
-- Migration 003 — Add INR, EUR, GBP currency support
-- Safe incremental migration — no data loss
-- Run once on production database
-- =============================================================

-- Expand ENUM on all financial tables (preserves existing AED/BRL/USD data)

ALTER TABLE `incomes`
  MODIFY COLUMN `currency` ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED';

ALTER TABLE `expenses`
  MODIFY COLUMN `currency` ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED';

ALTER TABLE `reserves`
  MODIFY COLUMN `currency` ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED';

ALTER TABLE `assets`
  MODIFY COLUMN `currency` ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED';

ALTER TABLE `budgets`
  MODIFY COLUMN `currency` ENUM('AED','BRL','USD','INR','EUR','GBP') NOT NULL DEFAULT 'AED';

-- exchange_rates uses VARCHAR(10) for base_currency/target_currency — no change needed
