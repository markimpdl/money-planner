-- =============================================================
-- Migration 017 — Origem dos lançamentos (Consultor IA)
-- Marca receitas, despesas e patrimônio criados pelo chat do
-- Consultor IA, e a trilha de auditoria das ações feitas por ele.
-- 'manual' = formulário (default, cobre todo o histórico existente).
-- =============================================================

ALTER TABLE incomes
  ADD COLUMN IF NOT EXISTS source ENUM('manual','consultant') NOT NULL DEFAULT 'manual'
    COMMENT 'Onde o lançamento foi criado';

ALTER TABLE expenses
  ADD COLUMN IF NOT EXISTS source ENUM('manual','consultant') NOT NULL DEFAULT 'manual'
    COMMENT 'Onde o lançamento foi criado';

ALTER TABLE assets
  ADD COLUMN IF NOT EXISTS source ENUM('manual','consultant') NOT NULL DEFAULT 'manual'
    COMMENT 'Onde o patrimônio foi criado';

ALTER TABLE audit_log
  ADD COLUMN IF NOT EXISTS source ENUM('manual','consultant') NOT NULL DEFAULT 'manual'
    COMMENT 'Origem da ação: formulário ou Consultor IA';
