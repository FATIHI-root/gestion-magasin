-- ============================================================
-- Migration v15 — Système de mot de passe oublié
-- À exécuter sur le serveur de production via phpMyAdmin
-- ============================================================

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`      varchar(180)     NOT NULL,
  `token`      varchar(64)      NOT NULL,
  `created_at` datetime         NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token`),
  KEY `idx_pr_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
