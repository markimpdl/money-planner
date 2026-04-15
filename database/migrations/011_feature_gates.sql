-- =============================================================
-- Migration 011 — Feature gates
-- Safe, additive only. Run once.
-- =============================================================

-- Table: features
-- Defines every gated feature in the system.
-- is_premium = 0 → available on all plans
-- is_premium = 1 → only plans explicitly linked via plan_features
CREATE TABLE IF NOT EXISTS features (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(60)  NOT NULL COMMENT 'Unique slug used in code (e.g. ai_consultor)',
  is_premium TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: plan_features
-- Many-to-many: which plans unlock which premium features.
CREATE TABLE IF NOT EXISTS plan_features (
  plan_id    INT UNSIGNED NOT NULL,
  feature_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (plan_id, feature_id),
  CONSTRAINT fk_pf_plan    FOREIGN KEY (plan_id)    REFERENCES plans(id)    ON DELETE CASCADE,
  CONSTRAINT fk_pf_feature FOREIGN KEY (feature_id) REFERENCES features(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: initial features (INSERT IGNORE — safe to re-run)
INSERT IGNORE INTO features (id, name, is_premium) VALUES
(1, 'crypto_module',        1),
(2, 'ai_consultor',         1),
(3, 'advanced_projections', 1),
(4, 'statement_pdf',        1);

-- Seed: Premium plan (id=2) unlocks all features
INSERT IGNORE INTO plan_features (plan_id, feature_id) VALUES
(2, 1),  -- Premium → crypto_module
(2, 2),  -- Premium → ai_consultor
(2, 3),  -- Premium → advanced_projections
(2, 4);  -- Premium → statement_pdf
