-- =============================================================
-- Money Planner v2 — Schema completo
-- Criado em: 2026-04-08
-- MySQL 8.0+ / MariaDB 10.5+
-- =============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;

-- =============================================================
-- 1. users
-- =============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id`                 INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(100)     NOT NULL,
    `email`              VARCHAR(150)     NOT NULL,
    `phone`              VARCHAR(30)          NULL DEFAULT NULL,
    `password_hash`      VARCHAR(255)     NOT NULL,
    `preferred_language` ENUM('pt','en')  NOT NULL DEFAULT 'pt',
    `active`             TINYINT(1)       NOT NULL DEFAULT 1,
    `created_at`         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 2. password_resets
-- =============================================================
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `token`      VARCHAR(64)  NOT NULL,
    `expires_at` DATETIME     NOT NULL,
    `used`       TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pr_token` (`token`),
    CONSTRAINT `fk_pr_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 3. people
-- =============================================================
CREATE TABLE IF NOT EXISTS `people` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_people_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 4. incomes
--    (fk para reserve_movements adicionada via ALTER abaixo)
-- =============================================================
CREATE TABLE IF NOT EXISTS `incomes` (
    `id`                   INT UNSIGNED                   NOT NULL AUTO_INCREMENT,
    `user_id`              INT UNSIGNED                   NOT NULL,
    `person_id`            INT UNSIGNED                       NULL DEFAULT NULL,
    `description`          VARCHAR(255)                   NOT NULL,
    `amount`               DECIMAL(15,2)                  NOT NULL,
    `currency`             ENUM('AED','BRL','USD')        NOT NULL DEFAULT 'AED',
    `entry_type`           ENUM('unique','recurring')     NOT NULL DEFAULT 'unique',
    `start_date`           DATE                           NOT NULL,
    `end_date`             DATE                               NULL DEFAULT NULL,
    `auto_generated`       TINYINT(1)                     NOT NULL DEFAULT 0,
    `reserve_movement_id`  INT UNSIGNED                       NULL DEFAULT NULL,
    `created_at`           DATETIME                       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME                       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_inc_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`   (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_inc_person` FOREIGN KEY (`person_id`) REFERENCES `people`  (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 5. expenses
-- =============================================================
CREATE TABLE IF NOT EXISTS `expenses` (
    `id`                   INT UNSIGNED                   NOT NULL AUTO_INCREMENT,
    `user_id`              INT UNSIGNED                   NOT NULL,
    `person_id`            INT UNSIGNED                       NULL DEFAULT NULL,
    `description`          VARCHAR(255)                   NOT NULL,
    `amount`               DECIMAL(15,2)                  NOT NULL,
    `currency`             ENUM('AED','BRL','USD')        NOT NULL DEFAULT 'AED',
    `category`             VARCHAR(50)                        NULL DEFAULT NULL,
    `entry_type`           ENUM('unique','recurring')     NOT NULL DEFAULT 'unique',
    `start_date`           DATE                           NOT NULL,
    `end_date`             DATE                               NULL DEFAULT NULL,
    `auto_generated`       TINYINT(1)                     NOT NULL DEFAULT 0,
    `reserve_movement_id`  INT UNSIGNED                       NULL DEFAULT NULL,
    `created_at`           DATETIME                       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME                       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_exp_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`   (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exp_person` FOREIGN KEY (`person_id`) REFERENCES `people`  (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 6. reserves
-- =============================================================
CREATE TABLE IF NOT EXISTS `reserves` (
    `id`           INT UNSIGNED            NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED            NOT NULL,
    `name`         VARCHAR(100)            NOT NULL,
    `reserve_type` VARCHAR(50)                 NULL DEFAULT NULL,
    `balance`          DECIMAL(15,2)           NOT NULL DEFAULT 0.00,
    `original_balance` DECIMAL(15,2)           NOT NULL DEFAULT 0.00,
    `from_balance`     TINYINT(1)              NOT NULL DEFAULT 0,
    `currency`         ENUM('AED','BRL','USD') NOT NULL DEFAULT 'AED',
    `active`       TINYINT(1)              NOT NULL DEFAULT 1,
    `created_at`   DATETIME                NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME                NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_res_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 7. reserve_movements
-- =============================================================
CREATE TABLE IF NOT EXISTS `reserve_movements` (
    `id`            INT UNSIGNED                                              NOT NULL AUTO_INCREMENT,
    `reserve_id`    INT UNSIGNED                                              NOT NULL,
    `user_id`       INT UNSIGNED                                              NOT NULL,
    `type`          ENUM('deposit','withdraw_to_balance','pay_with_reserve')  NOT NULL,
    `amount`        DECIMAL(15,2)                                             NOT NULL,
    `from_balance`  TINYINT(1)                                                NOT NULL DEFAULT 0,
    `income_id`     INT UNSIGNED                                                  NULL DEFAULT NULL,
    `expense_id`    INT UNSIGNED                                                  NULL DEFAULT NULL,
    `movement_date` DATE                                                      NOT NULL,
    `notes`         VARCHAR(255)                                                  NULL DEFAULT NULL,
    `created_at`    DATETIME                                                  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_rm_reserve` FOREIGN KEY (`reserve_id`) REFERENCES `reserves` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rm_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rm_income`  FOREIGN KEY (`income_id`)  REFERENCES `incomes`  (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_rm_expense` FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resolve dependência circular: incomes e expenses referenciam reserve_movements
ALTER TABLE `incomes`
    ADD CONSTRAINT `fk_inc_rm`
        FOREIGN KEY (`reserve_movement_id`) REFERENCES `reserve_movements` (`id`) ON DELETE SET NULL;

ALTER TABLE `expenses`
    ADD CONSTRAINT `fk_exp_rm`
        FOREIGN KEY (`reserve_movement_id`) REFERENCES `reserve_movements` (`id`) ON DELETE SET NULL;

-- =============================================================
-- 8. btc_holdings
-- =============================================================
CREATE TABLE IF NOT EXISTS `btc_holdings` (
    `id`                 INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`            INT UNSIGNED  NOT NULL,
    `amount_btc`         DECIMAL(18,8) NOT NULL,
    `purchase_price_usd` DECIMAL(15,2) NOT NULL,
    `purchase_date`      DATE          NOT NULL,
    `notes`              TEXT              NULL DEFAULT NULL,
    `created_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_btc_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 9. assets (patrimônio adicional)
-- =============================================================
CREATE TABLE IF NOT EXISTS `assets` (
    `id`          INT UNSIGNED                        NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED                        NOT NULL,
    `name`        VARCHAR(100)                        NOT NULL,
    `asset_type`  ENUM('imovel','automovel','outro')  NOT NULL DEFAULT 'outro',
    `value`       DECIMAL(15,2)                       NOT NULL,
    `currency`    ENUM('AED','BRL','USD')             NOT NULL DEFAULT 'AED',
    `description` TEXT                                    NULL DEFAULT NULL,
    `active`      TINYINT(1)                          NOT NULL DEFAULT 1,
    `created_at`  DATETIME                            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME                            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_ast_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 10. exchange_rates (compartilhado — sem user_id)
-- =============================================================
CREATE TABLE IF NOT EXISTS `exchange_rates` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `base_currency`   VARCHAR(10)   NOT NULL,
    `target_currency` VARCHAR(10)   NOT NULL,
    `rate`            DECIMAL(18,6) NOT NULL,
    `rate_date`       DATE          NOT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rate` (`base_currency`, `target_currency`, `rate_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET foreign_key_checks = 1;
