-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : mar. 24 mars 2026 à 09:18
-- Version du serveur : 11.4.10-MariaDB-cll-lve
-- Version de PHP : 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `fatifqej_magasin`
--

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `nom`, `description`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'Informatique', 'Ordinateurs, composants et accessoires informatiques', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(2, 'Telephonie', 'Smartphones, tablettes et accessoires telephoniques', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(3, 'Electromenager', 'Appareils electromenagers pour la maison', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(4, 'Bureautique', 'Fournitures et materiels de bureau', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(5, 'Accessoires', 'Accessoires divers pour appareils electroniques', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `prix_achat` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prix_vente` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantite_stock` int(11) NOT NULL DEFAULT 0,
  `seuil_alerte` int(11) NOT NULL DEFAULT 5,
  `category_id` int(10) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `tva_rate` decimal(5,2) NOT NULL DEFAULT 20.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `products`
--

INSERT INTO `products` (`id`, `nom`, `description`, `prix_achat`, `prix_vente`, `quantite_stock`, `seuil_alerte`, `category_id`, `supplier_id`, `tva_rate`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'Laptop HP 15s', 'Intel Core i5 8Go RAM 512Go SSD', 4500.00, 6200.00, 13, 3, 1, 1, 20.00, '2026-03-05 18:05:42', '2026-03-07 14:58:51', NULL),
(2, 'Laptop Dell Inspiron', 'Intel Core i7 16Go RAM 1To SSD', 7000.00, 9500.00, 8, 2, 1, 1, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(3, 'Clavier Logitech', 'Clavier mecanique retroeclaire AZERTY', 350.00, 580.00, 30, 5, 1, 3, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(4, 'Souris Logitech MX', 'Souris ergonomique sans fil 4000 DPI', 280.00, 450.00, 25, 5, 1, 3, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(5, 'Ecran Samsung 24p', 'Moniteur Full HD 1080p 75Hz IPS', 1200.00, 1800.00, 9, 3, 1, 1, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(6, 'Samsung Galaxy A54', '6.4p 128Go 8Go RAM triple camera 50MP', 2800.00, 3800.00, 19, 4, 2, 2, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(7, 'iPhone 14', '6.1p 128Go puce A15 Bionic iOS 16', 8500.00, 11000.00, 4, 2, 2, 3, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(8, 'Xiaomi Redmi Note 12', '6.67p 128Go 4Go RAM batterie 5000mAh', 1500.00, 2100.00, 34, 8, 2, 2, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(9, 'Coque iPhone 14', 'Coque protection silicone multi-couleurs', 25.00, 80.00, 92, 20, 5, 3, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(10, 'Micro-ondes Samsung', 'Micro-ondes 23L 800W grill decongelation', 800.00, 1200.00, 7, 3, 3, 2, 20.00, '2026-03-05 18:05:42', '2026-03-07 15:06:27', NULL),
(11, 'Climatiseur Gree 12000', 'Climatiseur split chaud/froid WiFi', 3500.00, 5200.00, 6, 2, 3, 2, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(12, 'Imprimante HP LaserJet', 'Imprimante laser mono WiFi 30p/min', 1800.00, 2600.00, 6, 2, 4, 1, 20.00, '2026-03-05 18:05:42', '2026-03-23 15:45:53', NULL),
(13, 'Ramette papier A4', 'Papier blanc 80g 500 feuilles A4', 35.00, 55.00, 200, 50, 4, 4, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(14, 'Stylos BIC boite 50', 'Boite de 50 stylos a bille bleus', 30.00, 65.00, 77, 20, 4, 4, 20.00, '2026-03-05 18:05:42', '2026-03-24 03:47:22', NULL),
(15, 'Cable USB-C 2m', 'Cable charge rapide USB-C 65W', 20.00, 55.00, 48, 15, 5, 3, 20.00, '2026-03-05 18:05:42', '2026-03-07 15:38:09', NULL),
(16, 'Chargeur rapide 65W', 'Chargeur GaN 65W multi-ports USB', 120.00, 220.00, 38, 10, 5, 3, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(17, 'SSD externe 1To', 'Disque SSD externe USB 3.0 500Mo/s', 600.00, 950.00, 1, 5, 1, 1, 20.00, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(18, 'TEST', '', 100.00, 200.00, 8, 5, 5, 4, 15.00, '2026-03-23 16:23:23', '2026-03-24 06:44:10', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `sales`
--

CREATE TABLE `sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `client_type` enum('particulier','entreprise') NOT NULL DEFAULT 'particulier',
  `client_nom` varchar(200) DEFAULT NULL,
  `client_ice` varchar(50) DEFAULT NULL,
  `client_adresse` text DEFAULT NULL,
  `client_telephone` varchar(30) DEFAULT NULL,
  `mode_paiement` enum('cash','carte_bancaire','cheque','virement') NOT NULL DEFAULT 'cash',
  `numero_cheque` varchar(100) DEFAULT NULL,
  `mode_paiement_2` enum('cash','carte_bancaire','cheque','virement') DEFAULT NULL,
  `numero_cheque_2` varchar(100) DEFAULT NULL,
  `montant_paiement_1` decimal(10,2) NOT NULL DEFAULT 0.00,
  `montant_paiement_2` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ttc` decimal(10,2) NOT NULL DEFAULT 0.00,
  `statut` enum('en_cours','validee','annulee') NOT NULL DEFAULT 'en_cours',
  `invoice_ref` varchar(30) DEFAULT NULL,
  `date_vente` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `sales`
--

INSERT INTO `sales` (`id`, `user_id`, `client_type`, `client_nom`, `client_ice`, `client_adresse`, `client_telephone`, `mode_paiement`, `numero_cheque`, `mode_paiement_2`, `numero_cheque_2`, `montant_paiement_1`, `montant_paiement_2`, `total_ttc`, `statut`, `date_vente`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 2, 'particulier', NULL, NULL, NULL, NULL, 'carte_bancaire', NULL, NULL, NULL, 6200.00, 0.00, 6200.00, 'validee', '2025-01-10 09:30:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(2, 2, 'particulier', NULL, NULL, NULL, NULL, 'cash', NULL, NULL, NULL, 4230.00, 0.00, 4230.00, 'validee', '2025-01-15 11:00:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(3, 2, 'particulier', NULL, NULL, NULL, NULL, 'virement', NULL, NULL, NULL, 1800.00, 0.00, 1800.00, 'validee', '2025-02-03 14:20:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(4, 3, 'particulier', NULL, NULL, NULL, NULL, 'cheque', 'CHQ-2025-020', NULL, NULL, 14800.00, 0.00, 14800.00, 'validee', '2025-02-20 10:00:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(5, 3, 'particulier', NULL, NULL, NULL, NULL, 'cash', NULL, NULL, NULL, 2100.00, 0.00, 2100.00, 'validee', '2025-03-05 16:45:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(6, 2, 'particulier', NULL, NULL, NULL, NULL, 'cash', NULL, NULL, NULL, 955.00, 0.00, 955.00, 'validee', '2025-03-12 09:15:00', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(7, 2, 'particulier', '', '', '', '', 'cash', '', '', '', 0.00, 0.00, 0.00, 'annulee', '2026-03-05 18:05:42', '2026-03-05 18:05:42', '2026-03-23 15:45:24', NULL),
(8, 2, 'particulier', NULL, NULL, NULL, NULL, 'carte_bancaire', NULL, NULL, NULL, 6200.00, 0.00, 6200.00, 'validee', '2026-03-07 14:58:51', '2026-03-07 14:58:51', '2026-03-07 14:58:51', NULL),
(9, 2, 'particulier', NULL, NULL, NULL, NULL, 'cash', NULL, NULL, NULL, 6000.00, 0.00, 6000.00, 'validee', '2026-03-07 15:06:27', '2026-03-07 15:06:27', '2026-03-07 15:06:27', NULL),
(10, 2, 'entreprise', 'uma', '364235153665', 'yiujfjhfiyii', '', 'virement', NULL, NULL, NULL, 55.00, 0.00, 55.00, 'validee', '2026-03-07 15:38:09', '2026-03-07 15:38:09', '2026-03-07 15:38:09', NULL),
(11, 2, 'particulier', 'Fatihi yasser', '', '', '', 'cash', '', '', '', 2600.00, 0.00, 2600.00, 'validee', '2026-03-23 15:45:53', '2026-03-23 15:45:12', '2026-03-23 15:45:53', NULL),
(12, 2, 'particulier', '', '', '', '', 'cash', '', '', '', 5200.00, 0.00, 5200.00, 'annulee', '2026-03-23 16:21:52', '2026-03-23 16:21:52', '2026-03-23 16:22:01', NULL),
(13, 2, 'particulier', 'Fatihi yasser', '', '', '', 'cash', '', '', '', 200.00, 0.00, 200.00, 'validee', '2026-03-23 16:25:49', '2026-03-23 16:25:44', '2026-03-23 16:25:49', NULL),
(14, 2, 'particulier', 'Yasser Khelfane', '', '', '', 'cash', '', '', '', 0.00, 0.00, 0.00, 'en_cours', '2026-03-23 18:05:57', '2026-03-23 18:05:57', '2026-03-24 06:44:10', NULL),
(15, 2, 'particulier', 'yahia rajawi', '', '', '', 'cash', '', '', '', 65.00, 0.00, 65.00, 'validee', '2026-03-24 03:47:22', '2026-03-24 03:47:15', '2026-03-24 03:47:22', NULL),
(16, 2, 'particulier', 'Yasser Khelfane', '', '', '', 'cash', '', '', '', 200.00, 0.00, 200.00, 'validee', '2026-03-24 06:44:10', '2026-03-24 06:43:57', '2026-03-24 06:44:10', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `sale_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `sous_total` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `quantite`, `prix_unitaire`, `sous_total`, `created_at`) VALUES
(1, 1, 1, 1, 6200.00, 6200.00, '2026-03-05 18:05:42'),
(2, 2, 6, 1, 3800.00, 3800.00, '2026-03-05 18:05:42'),
(3, 2, 9, 1, 80.00, 80.00, '2026-03-05 18:05:42'),
(4, 2, 15, 5, 55.00, 275.00, '2026-03-05 18:05:42'),
(5, 2, 14, 1, 65.00, 65.00, '2026-03-05 18:05:42'),
(6, 3, 5, 1, 1800.00, 1800.00, '2026-03-05 18:05:42'),
(7, 4, 7, 1, 11000.00, 11000.00, '2026-03-05 18:05:42'),
(8, 4, 16, 2, 220.00, 440.00, '2026-03-05 18:05:42'),
(9, 4, 15, 5, 55.00, 275.00, '2026-03-05 18:05:42'),
(10, 4, 9, 2, 80.00, 160.00, '2026-03-05 18:05:42'),
(11, 5, 8, 1, 2100.00, 2100.00, '2026-03-05 18:05:42'),
(12, 6, 17, 1, 950.00, 950.00, '2026-03-05 18:05:42'),
(13, 6, 15, 1, 55.00, 55.00, '2026-03-05 18:05:42'),
(14, 8, 1, 1, 6200.00, 6200.00, '2026-03-07 14:58:51'),
(15, 9, 10, 5, 1200.00, 6000.00, '2026-03-07 15:06:27'),
(16, 10, 15, 1, 55.00, 55.00, '2026-03-07 15:38:09'),
(22, 11, 12, 1, 2600.00, 2600.00, '2026-03-23 15:45:53'),
(23, 12, 11, 1, 5200.00, 5200.00, '2026-03-23 16:21:52'),
(27, 13, 18, 1, 200.00, 200.00, '2026-03-23 16:25:49'),
(32, 15, 14, 1, 65.00, 65.00, '2026-03-24 03:47:22'),
(43, 16, 18, 1, 200.00, 200.00, '2026-03-24 06:44:10');

-- --------------------------------------------------------

--
-- Structure de la table `sale_audit`
--

CREATE TABLE `sale_audit` (
  `id` int(10) UNSIGNED NOT NULL,
  `sale_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` enum('validated','cancelled','refunded') NOT NULL,
  `motif` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `settings`
--

CREATE TABLE `settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'store_name', 'MoulChi', '2026-03-23 17:17:27', '2026-03-24 06:42:23'),
(2, 'store_tagline', 'Workspace &amp;amp; Fournitures', '2026-03-23 17:17:27', '2026-03-24 06:42:23'),
(3, 'company_name', 'Gestion Magasin SARL', '2026-03-23 17:17:27', '2026-03-24 06:42:23'),
(7, 'company_legal_form', 'SARL AU', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(8, 'company_address', '123 Boulevard Zerktouni, 3ème étage, Maarif', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(9, 'company_city', 'Casablanca', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(10, 'company_phone', '05 22 45 67 89', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(11, 'company_email', 'contact@moulchi.ma', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(12, 'company_ice', '001234567000089', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(13, 'company_if', '12345678', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(14, 'company_rc', '456789 Casablanca', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(15, 'company_patente', '12345678', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(16, 'company_cnss', '9876543', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(17, 'company_capital', '100000', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(18, 'company_bank', 'Attijariwafa bank', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(19, 'company_rib', '007 810 000123456789012 12', '2026-03-23 17:21:25', '2026-03-24 06:42:23'),
(20, 'logo_path', 'uploads/settings/logo_20260324_104223_70b41b75.png', '2026-03-23 17:21:25', '2026-03-24 06:42:23');

-- --------------------------------------------------------

--
-- Structure de la table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `suppliers`
--

INSERT INTO `suppliers` (`id`, `nom`, `email`, `telephone`, `adresse`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'TechMaroc SARL', 'contact@techmaroc.ma', '0522-111-222', 'Casablanca, Bd Hassan II', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(2, 'ElectroPlus', 'info@electroplus.ma', '0537-333-444', 'Rabat, Avenue Mohammed V', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(3, 'GlobalSupply Co.', 'supply@globalsupply.com', '0661-555-666', 'Tanger, Zone Industrielle', '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(4, 'BureauPro', 'vente@bureupro.ma', '0528-777-777', 'Marrakech, Quartier Industriel', '2026-03-05 18:05:42', '2026-03-07 14:35:23', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','vendeur','fournisseur') NOT NULL DEFAULT 'vendeur',
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `prenom`, `email`, `password`, `role`, `supplier_id`, `is_active`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'FATIHI', 'Yasser', 'admin@magasin.ma', '$2y$12$gj.5zd.J.LR3hGsNnoto1O8GmdIf4BE2NAq0frtztsP3grFASQ5jW', 'admin', NULL, 1, '2026-03-05 18:05:42', '2026-03-07 15:49:18', NULL),
(2, 'ELKHEDRAJ', 'Yahia', 'yahia@magasin.ma', '$2y$12$Yg9qSNJVKBwIfLXbjHON2urQuAI98UB4pYLLefhvw22grskKP/vF2', 'admin', NULL, 1, '2026-03-05 18:05:42', '2026-03-24 06:13:51', '2026-03-24 06:13:51'),
(3, 'Cherkaoui', 'Youssef', 'youssef.cherkaoui@magasin.ma', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', NULL, 1, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(4, 'Moussaoui', 'Fatima', 'fatima.moussaoui@magasin.ma', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', NULL, 1, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(5, 'Mouhcine', 'Mouhcine', 'mouhcine@magasin.ma', '$2y$12$fNjJpU7HV79DN8gKLIrkoekAtcWXF0VWkmqhcOwiQnG3CA/QVVOy2', 'fournisseur', 1, 1, '2026-03-05 18:05:42', '2026-03-07 15:57:08', NULL),
(6, 'Idrissi', 'Nadia', 'nadia.idrissi@electroplus.ma', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'fournisseur', 2, 1, '2026-03-05 18:05:42', '2026-03-05 18:05:42', NULL),
(7, 'FATIHI', 'Youssef', 'youssef@gmail.com', '$2y$12$RB.8ohm4DMUvLCSlsthvCuzjzLcNfzxVnSgv/.tupNDI0NlfvR23W', 'fournisseur', 2, 1, '2026-03-07 14:53:30', '2026-03-07 14:53:30', NULL);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_chiffre_affaires`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_chiffre_affaires` (
`vendeur_id` int(10) unsigned
,`vendeur` varchar(201)
,`mois` varchar(7)
,`nb_ventes` bigint(21)
,`chiffre_affaires` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_produits_vendus`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_produits_vendus` (
`id` int(10) unsigned
,`produit` varchar(200)
,`total_vendu` decimal(32,0)
,`total_revenu` decimal(32,2)
,`categorie` varchar(100)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_stock_alertes`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_stock_alertes` (
`id` int(10) unsigned
,`nom` varchar(200)
,`quantite_stock` int(11)
,`seuil_alerte` int(11)
,`categorie` varchar(100)
,`fournisseur` varchar(150)
);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categorie_nom` (`nom`);

--
-- Index pour la table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_category` (`category_id`),
  ADD KEY `idx_product_supplier` (`supplier_id`),
  ADD KEY `idx_product_nom` (`nom`);

--
-- Index pour la table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invoice_ref` (`invoice_ref`),
  ADD KEY `idx_sale_user` (`user_id`),
  ADD KEY `idx_sale_date` (`date_vente`),
  ADD KEY `idx_sale_statut` (`statut`);

--
-- Index pour la table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saleitem_sale` (`sale_id`),
  ADD KEY `idx_saleitem_product` (`product_id`);

--
-- Index pour la table `sale_audit`
--
ALTER TABLE `sale_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sale_audit_sale_id` (`sale_id`);

--
-- Index pour la table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_settings_key` (`setting_key`);

--
-- Index pour la table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_email` (`email`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_email` (`email`),
  ADD KEY `fk_user_supplier` (`supplier_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT pour la table `sale_audit`
--
ALTER TABLE `sale_audit`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140;

--
-- AUTO_INCREMENT pour la table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_chiffre_affaires`
--
DROP TABLE IF EXISTS `vue_chiffre_affaires`;

CREATE ALGORITHM=UNDEFINED DEFINER=`fatifqej`@`localhost` SQL SECURITY INVOKER VIEW `vue_chiffre_affaires`  AS SELECT `u`.`id` AS `vendeur_id`, concat(`u`.`prenom`,' ',`u`.`nom`) AS `vendeur`, date_format(`sa`.`date_vente`,'%Y-%m') AS `mois`, count(`sa`.`id`) AS `nb_ventes`, sum(`sa`.`total_ttc`) AS `chiffre_affaires` FROM (`sales` `sa` join `users` `u` on(`sa`.`user_id` = `u`.`id`)) WHERE `sa`.`statut` = 'validee' GROUP BY `u`.`id`, date_format(`sa`.`date_vente`,'%Y-%m') ORDER BY date_format(`sa`.`date_vente`,'%Y-%m') DESC, sum(`sa`.`total_ttc`) DESC ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_produits_vendus`
--
DROP TABLE IF EXISTS `vue_produits_vendus`;

CREATE ALGORITHM=UNDEFINED DEFINER=`fatifqej`@`localhost` SQL SECURITY INVOKER VIEW `vue_produits_vendus`  AS SELECT `p`.`id` AS `id`, `p`.`nom` AS `produit`, sum(`si`.`quantite`) AS `total_vendu`, sum(`si`.`sous_total`) AS `total_revenu`, `c`.`nom` AS `categorie` FROM (((`sale_items` `si` join `products` `p` on(`si`.`product_id` = `p`.`id`)) join `categories` `c` on(`p`.`category_id` = `c`.`id`)) join `sales` `s` on(`si`.`sale_id` = `s`.`id`)) WHERE `s`.`statut` = 'validee' GROUP BY `p`.`id` ORDER BY sum(`si`.`quantite`) DESC ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_stock_alertes`
--
DROP TABLE IF EXISTS `vue_stock_alertes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`fatifqej`@`localhost` SQL SECURITY INVOKER VIEW `vue_stock_alertes`  AS SELECT `p`.`id` AS `id`, `p`.`nom` AS `nom`, `p`.`quantite_stock` AS `quantite_stock`, `p`.`seuil_alerte` AS `seuil_alerte`, `c`.`nom` AS `categorie`, `s`.`nom` AS `fournisseur` FROM ((`products` `p` join `categories` `c` on(`p`.`category_id` = `c`.`id`)) join `suppliers` `s` on(`p`.`supplier_id` = `s`.`id`)) WHERE `p`.`quantite_stock` <= `p`.`seuil_alerte` ORDER BY `p`.`quantite_stock` ASC ;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_product_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `sale_audit`
--
ALTER TABLE `sale_audit`
  ADD CONSTRAINT `fk_audit_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sale_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_saleitem_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_saleitem_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- --------------------------------------------------------

--
-- Structure de la table `password_resets`
--
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `token` varchar(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token`),
  KEY `idx_pr_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Colonne bon_commande_path à ajouter à la table `sales`
-- ALTER TABLE `sales` ADD COLUMN `bon_commande_path` VARCHAR(255) DEFAULT NULL AFTER `invoice_ref`;
--

-- --------------------------------------------------------
--
-- Structure de la table `entreprises`
-- Annuaire des entreprises clientes (renseigné automatiquement lors des ventes)
--

CREATE TABLE IF NOT EXISTS `entreprises` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(200) NOT NULL,
  `ice` varchar(50) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entreprise_ice` (`ice`),
  KEY `idx_entreprise_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
