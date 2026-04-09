-- =============================================================
-- Migration 002 — budgets table
-- Monthly variable expense planning, separate from real expenses
-- Safe incremental migration — no existing data touched
-- Run once on production database
-- =============================================================

CREATE TABLE IF NOT EXISTS `budgets` (
    `id`         INT UNSIGNED                  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED                  NOT NULL,
    `category`   VARCHAR(50)                   NOT NULL,
    `amount`     DECIMAL(15,2)                 NOT NULL,
    `currency`   ENUM('AED','BRL','USD')        NOT NULL DEFAULT 'AED',
    `created_at` DATETIME                      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME                      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE  KEY `uq_budget_user_category` (`user_id`, `category`),
    CONSTRAINT `fk_budget_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
