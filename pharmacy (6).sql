-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 23 jan. 2026 à 16:44
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `pharmacy`
--

-- --------------------------------------------------------

--
-- Structure de la table `categorie`
--

CREATE TABLE `categorie` (
  `id_categorie` int(11) NOT NULL,
  `libelle` varchar(250) NOT NULL,
  `description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categorie`
--

INSERT INTO `categorie` (`id_categorie`, `libelle`, `description`) VALUES
(1, 'Antibiotiques', 'Traitement des infections'),
(2, 'Antalgiques', 'Traitement de la douleur'),
(3, 'Antipaludéens', 'Traitement du paludisme'),
(4, 'Vitamines', 'Compléments alimentaires'),
(5, 'Antiseptiques', 'Désinfection'),
(6, 'Cardiologie', 'Traitement cardiaque'),
(7, 'Dermatologie', 'Soins de la peau'),
(8, 'Pédiatrie', 'Médicaments pour enfants'),
(9, 'Ophtalmologie', 'Soins des yeux'),
(10, 'Gastro-entérologie', 'Traitement digestif');

-- --------------------------------------------------------

--
-- Structure de la table `contenir`
--

CREATE TABLE `contenir` (
  `id_medicament` int(11) NOT NULL,
  `numero_vente` int(11) NOT NULL,
  `quantite` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `contenir`
--

INSERT INTO `contenir` (`id_medicament`, `numero_vente`, `quantite`) VALUES
(11, 1, 1),
(11, 4, 1),
(12, 1, 1),
(12, 2, 1),
(13, 3, 1),
(16, 3, 1);

-- --------------------------------------------------------

--
-- Structure de la table `enregistrer`
--

CREATE TABLE `enregistrer` (
  `id_medicament` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `enregistrer`
--

INSERT INTO `enregistrer` (`id_medicament`, `id_utilisateur`) VALUES
(11, 1),
(12, 1),
(13, 2),
(14, 2),
(15, 3),
(16, 1),
(17, 3),
(18, 1),
(19, 2),
(20, 1);

-- --------------------------------------------------------

--
-- Structure de la table `fournisseur`
--

CREATE TABLE `fournisseur` (
  `id_fournisseurs` int(11) NOT NULL,
  `nom` varchar(250) NOT NULL,
  `adresse` varchar(250) NOT NULL,
  `telephone` int(11) NOT NULL,
  `email` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `fournisseur`
--

INSERT INTO `fournisseur` (`id_fournisseurs`, `nom`, `adresse`, `telephone`, `email`) VALUES
(1, 'Laborex Cameroun', 'Douala, Akwa', 698132453, 'laborex@gmail.com'),
(2, 'Copharm', 'Yaoundé, Mvan', 677374651, 'copharm@gmail.com'),
(3, 'Ubipharm', 'Bafoussam, Marché A', 680299084, 'ubipharma@gmail.com'),
(4, 'Galénique Pharma', 'Bafoussam, Maeture', 670273645, 'galenique@gmail.com');

-- --------------------------------------------------------

--
-- Structure de la table `livrer`
--

CREATE TABLE `livrer` (
  `id_medicament` int(11) NOT NULL,
  `id_fournisseurs` int(11) NOT NULL,
  `date_livraison` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `livrer`
--

INSERT INTO `livrer` (`id_medicament`, `id_fournisseurs`, `date_livraison`) VALUES
(11, 1, '2021-12-14 23:00:00'),
(12, 1, '2022-12-14 23:00:00'),
(13, 3, '2023-01-01 23:00:00'),
(14, 2, '2023-01-04 23:00:00'),
(15, 2, '2024-01-04 23:00:00'),
(16, 1, '2024-01-07 23:00:00'),
(17, 3, '2024-01-09 23:00:00'),
(18, 3, '2025-01-09 23:00:00'),
(19, 2, '2026-01-11 23:00:00'),
(20, 1, '2026-01-14 23:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `medicaments`
--

CREATE TABLE `medicaments` (
  `id_medicament` int(11) NOT NULL,
  `nom` varchar(250) NOT NULL,
  `quantite` int(11) NOT NULL,
  `prix_session` decimal(10,2) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `date_expiration` date NOT NULL,
  `date_fabrication` date NOT NULL,
  `id_categorie` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `medicaments`
--

INSERT INTO `medicaments` (`id_medicament`, `nom`, `quantite`, `prix_session`, `prix_unitaire`, `date_expiration`, `date_fabrication`, `id_categorie`) VALUES
(11, 'Amoxicilline 500mg', 6996, 3500.00, 115.00, '2026-01-31', '2025-01-10', 1),
(12, 'Paracétamol 1g', 203, 1200.00, 2500.00, '2028-02-15', '2025-02-15', 2),
(13, 'Coartem (Artéméther)', 50, 4000.00, 8500.00, '2026-12-05', '2025-01-05', 3),
(14, 'Vitamine C UpSa', 119, 2100.00, 4500.00, '2027-03-01', '2025-03-01', 4),
(15, 'Bétadine Jaune', 17, 3800.00, 6200.00, '2026-11-20', '2024-11-20', 5),
(16, 'Aspirine Cardio', 82, 5500.00, 10000.00, '2027-01-20', '2025-01-20', 6),
(17, 'Biafine Émulsion', 15, 4200.00, 7800.00, '2027-02-10', '2025-02-10', 7),
(18, 'Doliprane Sirop Enfant', 71, 2800.00, 5500.00, '2026-07-15', '2025-01-15', 8),
(19, 'Dacudoses (Lavage)', 90, 3100.00, 5900.00, '2026-12-05', '2024-12-05', 9),
(20, 'Maalox Maux d\'estomac', 75, 4500.00, 8200.00, '2027-03-10', '2025-03-10', 10),
(23, 'paracetamol', 7, 0.00, 100.00, '2028-01-21', '0000-00-00', 1),
(24, 'paracetamol', 2, 0.00, 123.00, '2026-01-22', '0000-00-00', 3);

-- --------------------------------------------------------

--
-- Structure de la table `mouvement_stock`
--

CREATE TABLE `mouvement_stock` (
  `id_mouvement` int(11) NOT NULL,
  `date_mouvement` datetime DEFAULT current_timestamp(),
  `type` enum('entrée','sortie') NOT NULL,
  `id_medicament` int(11) NOT NULL,
  `id_fournisseurs` int(11) DEFAULT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `prix_total` decimal(10,2) DEFAULT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `reference` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `mouvement_stock`
--

INSERT INTO `mouvement_stock` (`id_mouvement`, `date_mouvement`, `type`, `id_medicament`, `id_fournisseurs`, `quantite`, `prix_unitaire`, `prix_total`, `id_utilisateur`, `reference`) VALUES
(20, '2026-01-23 09:39:09', 'sortie', 16, NULL, 22, 10000.00, 220000.00, 6, NULL),
(21, '2026-01-23 09:39:52', 'entrée', 15, 2, 12, 1000.00, 12000.00, 6, NULL),
(22, '2026-01-23 09:41:45', 'entrée', 18, 1, 11, 1000.00, 11000.00, 6, NULL),
(23, '2026-01-23 09:42:34', 'entrée', 12, 3, 15, 100.00, 1500.00, 6, NULL),
(24, '2026-01-23 09:43:49', 'sortie', 12, NULL, 12, 2500.00, 30000.00, 6, NULL),
(25, '2026-01-23 14:27:40', 'sortie', 11, NULL, 2, 115.00, 230.00, 1, NULL),
(26, '2026-01-23 16:24:11', 'sortie', 11, NULL, 2, 115.00, 230.00, 1, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(250) NOT NULL,
  `prenom` varchar(250) NOT NULL,
  `role` varchar(250) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `date_creation` date DEFAULT curdate(),
  `statut` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_utilisateur`, `nom`, `prenom`, `role`, `email`, `password`, `date_creation`, `statut`) VALUES
(1, 'Kingue', 'Joyce', 'admin', 'joyce@gmail.com', '1234', '2026-01-21', 'actif'),
(2, 'Tchoffo', 'Oberline', 'pharmacien', 'admin@gmail.com', '1234', '2026-01-21', 'actif'),
(3, 'Steve', 'Daryl', 'pharmacien', 'steve@gmail.com', '123456', '2026-01-21', 'actif'),
(4, 'Talla', 'Jude', 'pharmacien', 'marie@gmail.com', '123456', '2026-01-21', 'actif'),
(5, 'Awards', 'Miguel', 'pharmacien', 'paul@gmail.com', '123456', '2026-01-21', 'actif'),
(6, 'Alice', 'Janei', 'pharmacien', 'alice@gmail.com', '123456', '2026-01-21', 'inactif'),
(7, 'Jeanqw', 'Mbarga', 'pharmacien', 'jean@gmail.com', '123456', '2026-01-21', 'actif'),
(8, 'Esther ', 'Mba', 'pharmacien', 'esther@gmail.com', '123456', '2026-01-21', 'actif'),
(9, 'Samuel ', 'Etoo', 'pharmacien', 'samuel@gmail.com', '123456', '2026-01-21', 'actif'),
(10, 'Linda ', 'Fouda', 'pharmacien', 'linda@gmail.com', '123456', '2026-01-21', 'actif'),
(11, 'Eric', ' Ndzi', 'pharmacien', 'eric@gmail.com', '123456', '2026-01-21', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `vente`
--

CREATE TABLE `vente` (
  `numero_vente` int(11) NOT NULL,
  `id_utilisateur` int(11) DEFAULT NULL,
  `date_vente` date NOT NULL,
  `montant_total` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vente`
--

INSERT INTO `vente` (`numero_vente`, `id_utilisateur`, `date_vente`, `montant_total`) VALUES
(1, 4, '2026-01-18', 9500.00),
(2, 5, '2026-01-18', 2500.00),
(3, 1, '2026-01-17', 15000.00),
(4, 4, '2026-01-17', 7000.00);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`id_categorie`);

--
-- Index pour la table `contenir`
--
ALTER TABLE `contenir`
  ADD PRIMARY KEY (`id_medicament`,`numero_vente`),
  ADD KEY `numero_vente` (`numero_vente`);

--
-- Index pour la table `enregistrer`
--
ALTER TABLE `enregistrer`
  ADD PRIMARY KEY (`id_medicament`,`id_utilisateur`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `fournisseur`
--
ALTER TABLE `fournisseur`
  ADD PRIMARY KEY (`id_fournisseurs`);

--
-- Index pour la table `livrer`
--
ALTER TABLE `livrer`
  ADD PRIMARY KEY (`id_medicament`,`id_fournisseurs`),
  ADD KEY `id_fournisseurs` (`id_fournisseurs`);

--
-- Index pour la table `medicaments`
--
ALTER TABLE `medicaments`
  ADD PRIMARY KEY (`id_medicament`),
  ADD KEY `fk_medicament_categorie` (`id_categorie`);

--
-- Index pour la table `mouvement_stock`
--
ALTER TABLE `mouvement_stock`
  ADD PRIMARY KEY (`id_mouvement`),
  ADD UNIQUE KEY `reference` (`reference`),
  ADD KEY `id_medicament` (`id_medicament`),
  ADD KEY `id_utilisateur` (`id_utilisateur`),
  ADD KEY `id_fournisseur` (`id_fournisseurs`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_utilisateur`);

--
-- Index pour la table `vente`
--
ALTER TABLE `vente`
  ADD PRIMARY KEY (`numero_vente`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categorie`
--
ALTER TABLE `categorie`
  MODIFY `id_categorie` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `fournisseur`
--
ALTER TABLE `fournisseur`
  MODIFY `id_fournisseurs` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `medicaments`
--
ALTER TABLE `medicaments`
  MODIFY `id_medicament` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT pour la table `mouvement_stock`
--
ALTER TABLE `mouvement_stock`
  MODIFY `id_mouvement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `vente`
--
ALTER TABLE `vente`
  MODIFY `numero_vente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `contenir`
--
ALTER TABLE `contenir`
  ADD CONSTRAINT `contenir_ibfk_1` FOREIGN KEY (`id_medicament`) REFERENCES `medicaments` (`id_medicament`),
  ADD CONSTRAINT `contenir_ibfk_2` FOREIGN KEY (`numero_vente`) REFERENCES `vente` (`numero_vente`);

--
-- Contraintes pour la table `enregistrer`
--
ALTER TABLE `enregistrer`
  ADD CONSTRAINT `enregistrer_ibfk_1` FOREIGN KEY (`id_medicament`) REFERENCES `medicaments` (`id_medicament`),
  ADD CONSTRAINT `enregistrer_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Contraintes pour la table `livrer`
--
ALTER TABLE `livrer`
  ADD CONSTRAINT `livrer_ibfk_1` FOREIGN KEY (`id_medicament`) REFERENCES `medicaments` (`id_medicament`),
  ADD CONSTRAINT `livrer_ibfk_2` FOREIGN KEY (`id_fournisseurs`) REFERENCES `fournisseur` (`id_fournisseurs`);

--
-- Contraintes pour la table `medicaments`
--
ALTER TABLE `medicaments`
  ADD CONSTRAINT `fk_medicament_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`);

--
-- Contraintes pour la table `mouvement_stock`
--
ALTER TABLE `mouvement_stock`
  ADD CONSTRAINT `mouvement_stock_ibfk_1` FOREIGN KEY (`id_medicament`) REFERENCES `medicaments` (`id_medicament`),
  ADD CONSTRAINT `mouvement_stock_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`),
  ADD CONSTRAINT `mouvement_stock_ibfk_3` FOREIGN KEY (`id_fournisseurs`) REFERENCES `fournisseur` (`id_fournisseurs`) ON DELETE SET NULL;

--
-- Contraintes pour la table `vente`
--
ALTER TABLE `vente`
  ADD CONSTRAINT `vente_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
