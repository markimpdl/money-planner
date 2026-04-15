-- =============================================================
-- Migration 006 — Multi-crypto support
-- Safe, additive only. Run once.
-- =============================================================

-- Add crypto_symbol to btc_holdings.
-- DEFAULT 'BTC' ensures all existing rows are automatically tagged
-- as Bitcoin — no data loss, no manual backfill needed.
ALTER TABLE btc_holdings
  ADD COLUMN crypto_symbol VARCHAR(10) NOT NULL DEFAULT 'BTC'
  AFTER user_id;

-- Explicit backfill (belt-and-suspenders for existing rows)
UPDATE btc_holdings SET crypto_symbol = 'BTC' WHERE crypto_symbol = '';
