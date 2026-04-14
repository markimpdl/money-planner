-- =============================================================
-- Migration 004 — Reserve Yield Projection
-- Safe, additive only. Run once.
-- =============================================================

-- Add yield configuration columns to reserves
-- All columns use safe defaults: yield_enabled = 0 → existing reserves unchanged

ALTER TABLE reserves
  ADD COLUMN yield_enabled    TINYINT(1)    NOT NULL DEFAULT 0         AFTER currency,
  ADD COLUMN yield_type       VARCHAR(20)   NULL                        AFTER yield_enabled,
  ADD COLUMN yield_rate_value DECIMAL(10,4) NULL                        AFTER yield_type,
  ADD COLUMN yield_frequency  VARCHAR(10)   NULL                        AFTER yield_rate_value,
  ADD COLUMN yield_mode       VARCHAR(20)   NOT NULL DEFAULT 'compound' AFTER yield_frequency,
  ADD COLUMN yield_start_date DATE          NULL                        AFTER yield_mode;

-- Brazilian financial indexes reference table
CREATE TABLE IF NOT EXISTS financial_indexes (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  index_name     VARCHAR(20)   NOT NULL,
  rate_value     DECIMAL(10,6) NOT NULL DEFAULT 0,
  rate_period    VARCHAR(10)   NOT NULL DEFAULT 'annual',
  reference_date DATE          NOT NULL,
  source         VARCHAR(255)  NULL,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_index_date (index_name, reference_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed initial reference values (approximate, will be updated by sync)
INSERT INTO financial_indexes (index_name, rate_value, rate_period, reference_date, source)
VALUES
  ('CDI',   10.40, 'annual', CURDATE(), 'seed'),
  ('SELIC', 10.50, 'annual', CURDATE(), 'seed'),
  ('IPCA',   4.83, 'annual', CURDATE(), 'seed')
ON DUPLICATE KEY UPDATE rate_value = VALUES(rate_value), source = VALUES(source);
