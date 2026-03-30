-- =====================================================
-- Migration v14 : journal d'audit + invoice_ref unique
-- À exécuter une seule fois sur la base de données
-- =====================================================

-- 1. Colonne invoice_ref sur la table sales
ALTER TABLE `sales`
  ADD COLUMN `invoice_ref` VARCHAR(30) NULL DEFAULT NULL AFTER `statut`;

CREATE UNIQUE INDEX `idx_sales_invoice_ref` ON `sales`(`invoice_ref`);

-- 2. Table journal d'audit des ventes
CREATE TABLE `sale_audit` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` enum('validated','cancelled','refunded') NOT NULL,
  `motif` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sale_audit_sale_id` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
