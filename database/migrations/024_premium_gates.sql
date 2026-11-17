-- =============================================================
-- Migration 024 — O que fica só no Premium
--   - debt_tracking: controle de dívidas (sai do Grátis)
--   - family_members: cadastrar membros da família (novo)
--   - member_reports: relatório por membro da família (novo)
--   - statement_pdf: exportar extrato/relatórios em PDF e CSV
--   - advanced_projections: projeções de 24 e 36 meses (12 meses
--     passam a ser de todos os planos)
-- Tudo continua editável na matriz de Planos e pagamentos do admin.
-- Idempotente.
-- =============================================================

INSERT IGNORE INTO features (name, is_premium) VALUES
  ('family_members', 1),
  ('member_reports', 1);

UPDATE features SET is_premium = 1
WHERE name IN ('debt_tracking', 'family_members', 'member_reports', 'statement_pdf', 'advanced_projections');

DELETE pf FROM plan_features pf
JOIN features f ON f.id = pf.feature_id
WHERE pf.plan_id = 1
  AND f.name IN ('debt_tracking', 'family_members', 'member_reports', 'statement_pdf', 'advanced_projections');

INSERT IGNORE INTO plan_features (plan_id, feature_id)
SELECT 2, id FROM features
WHERE name IN ('debt_tracking', 'family_members', 'member_reports', 'statement_pdf', 'advanced_projections');
