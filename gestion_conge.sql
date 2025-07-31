-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 25 mai 2025 à 21:50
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
-- Base de données : `gestion_conges`
--

-- --------------------------------------------------------

--
-- Structure de la table `conge`
--

CREATE TABLE `conge` (
  `idconge` int(11) NOT NULL,
  `matricule` varchar(50) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `solde_avant` float DEFAULT NULL,
  `solde_apres` float DEFAULT NULL,
  `datedemande` date DEFAULT current_timestamp(),
  `date_validation` date DEFAULT NULL,
  `nom_user` varchar(100) DEFAULT NULL,
  `nom_responsable` varchar(100) DEFAULT NULL,
  `justification` text DEFAULT NULL,
  `type_congé` varchar(50) DEFAULT NULL,
  `date_debut_validee` date DEFAULT NULL,
  `date_fin_validee` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `conge`
--

INSERT INTO `conge` (`idconge`, `matricule`, `date_debut`, `date_fin`, `status`, `solde_avant`, `solde_apres`, `datedemande`, `date_validation`, `nom_user`, `nom_responsable`, `justification`, `type_congé`, `date_debut_validee`, `date_fin_validee`) VALUES
(2, '1', '2025-05-13', '2025-05-17', 'annule', 12, 12, '2025-05-13', NULL, 'hay', NULL, NULL, 'Congé maladie', NULL, NULL),
(3, '1', '2025-05-13', '2025-05-15', 'annule', 12, 9, '2025-05-13', NULL, 'hay', NULL, NULL, 'Congé maladie', NULL, NULL),
(4, '1', '2025-05-16', '2025-05-19', 'annule', 12, 10, '2025-05-13', NULL, 'hay', NULL, NULL, 'Congé maternité', NULL, NULL),
(5, '1', '2025-05-13', '2025-05-17', 'approuve', 12, 8, '2025-05-13', '2025-05-13', 'hay', 'hayy', NULL, 'Congé annuel', NULL, NULL),
(6, '3', '2025-11-06', '2025-11-09', 'refuse', 20, 18, '2025-05-13', '2025-05-13', 'h', 'hayy', NULL, 'Congé sans solde', NULL, NULL),
(7, '1', '2025-05-14', '2025-05-18', 'annule', 8, 5, '2025-05-14', NULL, 'hay', NULL, NULL, 'Congé maladie', NULL, NULL),
(8, '1', '2025-05-14', '2025-05-20', 'approuve', 8, 4, '2025-05-14', '2025-06-07', 'hay', 'hayy', NULL, 'Congé maladie', NULL, NULL),
(9, '1', '2025-05-14', '2025-05-14', 'approuve', 8, 7, '2025-05-14', '2025-05-18', 'hay', 'hayy', NULL, 'Congé maladie', NULL, NULL),
(10, '1', '2025-05-14', '2025-05-18', 'approuve', 8, 6, '2025-05-14', '2025-05-18', 'hay', 'hayy', NULL, 'Congé maternité', NULL, NULL),
(11, '', '2025-05-19', '2025-05-19', 'approuve', 19, 18, '2025-05-19', '2025-05-19', 'hiba', 'hayy', NULL, 'Congé annuel', NULL, NULL),
(12, '', '2025-05-23', '2025-05-24', 'refuse', 18, 8, '2025-05-19', '2025-05-20', 'hiba', 'hayy', 'rgeg', 'Congé maladie', NULL, NULL),
(13, 'wwee', '2025-05-23', '2025-06-07', 'refuse', 19, 10, '2025-05-19', '2025-05-19', 'hayy', 'hayy', 'dvd', '', '2025-05-23', '2025-06-07'),
(14, '1', NULL, NULL, 'refuse', 9.5, 6.5, '2025-05-20', '2025-05-20', 'hay', 'hayy', 'dhet', 'Congé maladie', NULL, NULL),
(15, '1', '2025-05-20', '2025-05-25', 'annule', 9.5, 6.5, '2025-05-20', NULL, 'hay', NULL, '', 'Congé maladie', NULL, NULL),
(16, '', '2025-05-20', '2025-06-06', 'approuve', 18, 5, '2025-05-20', '2025-05-20', 'hiba', 'hayy', 'hbjioj', 'Congé maladie', '2025-05-20', '2025-06-06'),
(18, '1', '2025-05-22', '2025-05-22', 'approuve', 9.5, 8.5, '2025-05-22', '2025-05-22', 'hay', 'hayy', '', 'Congé maternité', '2025-05-22', '2025-05-22'),
(19, '1', '2025-05-22', '2025-05-22', 'approuve', 9.5, 8.5, '2025-05-22', '2025-05-22', 'hay', 'hayy', '', 'Congé maladie', '2025-05-22', '2025-05-22'),
(20, '1', '2025-05-22', '2025-05-25', 'approuve', 9.5, 5.5, '2025-05-22', '2025-05-24', 'hay', 'hayy', '', 'Congé maladie', NULL, NULL),
(21, '1', '2025-05-23', '2025-05-29', 'refuse', 9.5, 4.5, '2025-05-22', '2025-05-24', 'hay', 'hayy', 'nta kdab', 'Congé annuel', NULL, NULL),
(22, '1', '2025-05-24', '2025-05-29', 'approuve', 5.5, 1.5, '2025-05-24', '2025-05-24', 'hay', 'hayy', '', '', '2025-05-24', '2025-05-29'),
(23, 'E0001', '2025-05-25', '2025-05-26', 'en_attente', 5, 4, '2025-05-25', NULL, 'moh', NULL, '', 'Congé maladie', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `historique_solde`
--

CREATE TABLE `historique_solde` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `date_update` date NOT NULL,
  `solde_avant` float NOT NULL,
  `solde_apres` float NOT NULL,
  `type_update` varchar(50) NOT NULL,
  `commentaire` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `historique_solde`
--

INSERT INTO `historique_solde` (`id`, `id_user`, `date_update`, `solde_avant`, `solde_apres`, `type_update`, `commentaire`) VALUES
(1, 14, '2025-05-14', 20, 20, 'manuel', 'dag'),
(2, 1, '2025-05-14', 8, 9.5, 'mensuel', 'Ajout mensuel de 1.5 jours'),
(3, 14, '2025-05-14', 20, 21.5, 'mensuel', 'Ajout mensuel de 1.5 jours'),
(4, 4, '2025-05-22', 0, 10, 'initial', 'Solde initial'),
(5, 1, '2025-05-22', 7.5, 9.5, 'suppression', 'Suppression du congé #17'),
(6, 1, '2025-05-24', 9.5, 5.5, 'conges', NULL),
(7, 1, '2025-05-24', 5.5, 1.5, 'conge', 'Validation du congé #22');

-- --------------------------------------------------------

--
-- Structure de la table `system_jour_ferie`
--

CREATE TABLE `system_jour_ferie` (
  `id` int(11) NOT NULL,
  `nom_jour_ferie` varchar(100) DEFAULT NULL,
  `jour` int(11) DEFAULT NULL,
  `mois` int(11) DEFAULT NULL,
  `annee` int(11) DEFAULT NULL,
  `type_jour_ferie` varchar(50) DEFAULT NULL,
  `est_recurrent` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `system_jour_ferie`
--

INSERT INTO `system_jour_ferie` (`id`, `nom_jour_ferie`, `jour`, `mois`, `annee`, `type_jour_ferie`, `est_recurrent`) VALUES
(7, 'New Year\'s Day', 1, 1, NULL, 'Férié national', 1),
(8, 'Proclamation of Independence', 11, 1, NULL, 'Férié national', 1),
(9, ' Labor Day', 1, 5, NULL, 'Férié religieux', 1),
(10, ' Throne Day', 30, 7, NULL, 'Férié national', 1),
(11, ' Independence Day', 18, 11, NULL, 'Férié national', 1);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `type_user` varchar(50) DEFAULT NULL,
  `matricule` varchar(50) DEFAULT NULL,
  `solde` float DEFAULT 0,
  `date_embauche` date DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `poste` varchar(100) DEFAULT NULL,
  `datedenaissance` date DEFAULT NULL,
  `photo` longtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `prenom`, `type_user`, `matricule`, `solde`, `date_embauche`, `email`, `password`, `poste`, `datedenaissance`, `photo`) VALUES
(1, 'hay', 'hh', 'employée', '1', 1.5, '2024-05-14', 'haytam@gmail.com', '$2y$10$IMmx4CFsFixRtlToM1Ci2uNYGD8uPhKu.SHbkXruwtrEH4Jpi3xTO', 'dev', '2015-05-07', ''),
(2, 'hayy', 'uytr', 'RH', 'wwee', 10, '2024-05-14', 'admin@gmail.com', '$2y$10$IazYYpV6hlo8G.7DJhMq/OJUZP2bdMsw1X4f6O2LGyO7ybrP9q2OO', 'chef de pole', '2015-05-07', ''),
(5, 'hiba', 'iqli', 'employée', '', 18, '2015-04-21', 'haytam124800@gmail.com', '1234567', 'dev', '1998-12-13', ''),
(14, 'h', 're', 'employée', '3', 21.5, '2024-05-14', 'ha@gmail.com', '$2y$10$uWajYSIxIzYs4msN9xXHt.xPdsc/Huv9el620EyPcWPH1Zvn4vcS2', 'dev', '0000-00-00', ''),
(15, 'HHH', 'DSVKH', 'employée', '4', 10, '2014-01-22', 'scrabbody@gmail.com', '$2y$10$ifX/uvCdy3ew592v2xw8qeE5dtVUSJ0gnY1xKmaoPCCbeFjiH4qLu', 'DEV', NULL, ''),
(26, 'houda', 'iqli', 'employe', NULL, 12, '2021-01-25', 'houda@gmail.com', '$2y$12$E7ft8344QxBXtBKILSL0FO06.3mKQHQmK.6BR2a/hmiBu9/LPYEiO', 'prof', NULL, ''),
(27, 'moh', 'iq', 'employée', 'E0001', 5, '2025-05-01', 'mohiq@gmail.com', '$2y$12$q.YffXWFKHLL5JMe0rj9XOWCdKfQzf9fR8eRi1GS8HuLZKGhhUWGW', 'prof', NULL, '');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `conge`
--
ALTER TABLE `conge`
  ADD PRIMARY KEY (`idconge`),
  ADD KEY `matricule` (`matricule`);

--
-- Index pour la table `historique_solde`
--
ALTER TABLE `historique_solde`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `system_jour_ferie`
--
ALTER TABLE `system_jour_ferie`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `matricule` (`matricule`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `conge`
--
ALTER TABLE `conge`
  MODIFY `idconge` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `historique_solde`
--
ALTER TABLE `historique_solde`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `system_jour_ferie`
--
ALTER TABLE `system_jour_ferie`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `conge`
--
ALTER TABLE `conge`
  ADD CONSTRAINT `conge_ibfk_1` FOREIGN KEY (`matricule`) REFERENCES `users` (`matricule`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
