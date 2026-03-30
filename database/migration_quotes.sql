-- Migration : Ajout des tables devis (quotes + quote_items)
-- Date : 2026-03-29

CREATE TABLE IF NOT EXISTS `quotes` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `client_type` enum('particulier','entreprise') NOT NULL DEFAULT 'particulier',
  `client_nom` varchar(200) DEFAULT NULL,
  `client_ice` varchar(50) DEFAULT NULL,
  `client_adresse` text DEFAULT NULL,
  `client_telephone` varchar(30) DEFAULT NULL,
  `total_ht` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_tva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ttc` decimal(10,2) NOT NULL DEFAULT 0.00,
  `statut` enum('en_cours','validee','annulee') NOT NULL DEFAULT 'en_cours',
  `quote_ref` varchar(30) DEFAULT NULL,
  `validite_jours` int NOT NULL DEFAULT 30,
  `notes` text DEFAULT NULL,
  `sale_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Vente créée lors de la conversion',
  `date_devis` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `quote_ref` (`quote_ref`),
  KEY `user_id` (`user_id`),
  KEY `statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quote_items` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantite` int NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tva_rate` decimal(5,2) NOT NULL DEFAULT 20.00,
  `sous_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `quote_id` (`quote_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
