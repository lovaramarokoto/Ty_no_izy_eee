-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 03 déc. 2026 à 11:12
-- Version du serveur : 12.3.3-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `mci_mada`
--

-- --------------------------------------------------------

--
-- Structure de la table `chargee_sinistre`
--

CREATE TABLE `chargee_sinistre` (
  `id_chargee_sinistre` int(5) NOT NULL,
  `id_U` int(5) NOT NULL,
  `id_T_G` int(5) NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `chargee_sinistre`
--

INSERT INTO `chargee_sinistre` (`id_chargee_sinistre`, `id_U`, `id_T_G`, `date_debut`, `date_fin`) VALUES
(37, 6, 59, '2026-12-03 12:44:53', NULL),
(38, 8, 59, '2026-12-03 12:44:53', NULL),
(39, 9, 59, '2026-12-03 12:44:53', NULL),
(40, 6, 58, '2026-12-03 12:44:53', NULL),
(41, 8, 58, '2026-12-03 12:44:53', NULL),
(42, 9, 58, '2026-12-03 12:44:53', NULL),
(43, 6, 57, '2026-12-03 12:44:53', NULL),
(44, 8, 57, '2026-12-03 12:44:53', NULL),
(45, 9, 57, '2026-12-03 12:44:53', NULL),
(46, 6, 56, '2026-12-03 12:44:53', NULL),
(47, 8, 56, '2026-12-03 12:44:53', NULL),
(48, 9, 56, '2026-12-03 12:44:53', NULL),
(49, 6, 55, '2026-12-03 12:44:53', NULL),
(50, 8, 55, '2026-12-03 12:44:53', NULL),
(51, 9, 55, '2026-12-03 12:44:53', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `medecin_conseil`
--

CREATE TABLE `medecin_conseil` (
  `id_medecin_conseil` int(5) NOT NULL,
  `id_U` int(5) NOT NULL,
  `id_T_G` int(5) NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `observation_medecin` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `medecin_conseil`
--

INSERT INTO `medecin_conseil` (`id_medecin_conseil`, `id_U`, `id_T_G`, `date_debut`, `date_fin`, `observation_medecin`) VALUES
(48, 5, 59, '2026-12-03 12:43:19', '2026-12-03 12:44:53', NULL),
(49, 5, 58, '2026-12-03 12:43:19', '2026-12-03 12:44:53', NULL),
(50, 5, 57, '2026-12-03 12:43:19', '2026-12-03 12:44:53', NULL),
(51, 5, 56, '2026-12-03 12:43:19', '2026-12-03 12:44:53', NULL),
(52, 5, 55, '2026-12-03 12:43:19', '2026-12-03 12:44:53', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `reception`
--

CREATE TABLE `reception` (
  `id_reception` int(5) NOT NULL,
  `id_U` int(5) NOT NULL,
  `id_T_G` int(5) NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `observation_reception` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `reception`
--

INSERT INTO `reception` (`id_reception`, `id_U`, `id_T_G`, `date_debut`, `date_fin`, `observation_reception`) VALUES
(55, 4, 55, '2026-12-03 12:43:03', '2026-12-03 12:43:19', NULL),
(56, 4, 56, '2026-12-03 12:43:05', '2026-12-03 12:43:19', NULL),
(57, 4, 57, '2026-12-03 12:43:07', '2026-12-03 12:43:19', NULL),
(58, 4, 58, '2026-12-03 12:43:09', '2026-12-03 12:43:19', NULL),
(59, 4, 59, '2026-12-03 12:43:11', '2026-12-03 12:43:19', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `sinistre_rd`
--

CREATE TABLE `sinistre_rd` (
  `ID_TP` int(5) NOT NULL,
  `ID_U` int(5) NOT NULL,
  `ID_T_G` int(5) NOT NULL,
  `Date_debut` date DEFAULT NULL,
  `Date_fin` date DEFAULT NULL,
  `Observation_RD` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sinistre_tp`
--

CREATE TABLE `sinistre_tp` (
  `ID_TP` int(5) NOT NULL,
  `ID_U` int(5) NOT NULL,
  `ID_T_G` int(5) NOT NULL,
  `Date_debut` date DEFAULT NULL,
  `Date_fin` date DEFAULT NULL,
  `Observation_TP` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Déchargement des données de la table `sinistre_tp`
--

INSERT INTO `sinistre_tp` (`ID_TP`, `ID_U`, `ID_T_G`, `Date_debut`, `Date_fin`, `Observation_TP`) VALUES
(5, 8, 58, '2026-12-03', NULL, NULL),
(6, 8, 59, '2026-12-03', NULL, NULL),
(8, 11, 57, '2026-12-03', NULL, NULL),
(9, 10, 55, '2026-12-03', NULL, NULL),
(10, 10, 56, '2026-12-03', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `tache_global`
--

CREATE TABLE `tache_global` (
  `id_T_G` int(5) NOT NULL,
  `id_U` int(5) DEFAULT NULL,
  `id_destinataire` int(11) DEFAULT NULL,
  `Num_TP` varchar(55) DEFAULT NULL,
  `Nom_prest` varchar(255) DEFAULT NULL,
  `Societe` varchar(255) DEFAULT NULL,
  `Num_Fac` varchar(255) DEFAULT NULL,
  `Montant` varchar(50) DEFAULT NULL,
  `Nbr_fact` int(5) DEFAULT NULL,
  `Qualification` enum('TP','RD','URGENT') DEFAULT NULL,
  `Designation` enum('Centre','Pharmacie','Dentaire','Optique') DEFAULT NULL,
  `Statut` enum('Disponible','Envoyee') DEFAULT NULL,
  `Condition` enum('DIC','Exclusion','Valider') DEFAULT NULL,
  `Attribution` enum('A probleme','Sans probleme') DEFAULT 'Sans probleme',
  `Situation` enum('Saisie','Valide','Paye') DEFAULT NULL,
  `Date_demande` date DEFAULT NULL,
  `Matricule_patient` varchar(100) DEFAULT NULL,
  `Nbr_piece` int(11) DEFAULT NULL,
  `Piece` varchar(255) DEFAULT NULL,
  `Observation` text DEFAULT NULL,
  `Date_transmission` datetime DEFAULT NULL,
  `Statut_medical` enum('A_TRAITER','TRAITEMENT','DIC','EXCLUE','VALIDEE','TRANSMISE') NOT NULL DEFAULT 'A_TRAITER',
  `Observation_medicale` text DEFAULT NULL,
  `Motif_exclusion` text DEFAULT NULL,
  `Dic_destinataire` varchar(100) DEFAULT NULL,
  `Dic_explication` text DEFAULT NULL,
  `Date_dic` datetime DEFAULT NULL,
  `Date_validation` datetime DEFAULT NULL,
  `Date_transmission_medicale` datetime DEFAULT NULL,
  `Evenement` enum('Disponible','Pris') DEFAULT 'Disponible',
  `Date_reception` date DEFAULT NULL,
  `traiter_par` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `tache_global`
--

INSERT INTO `tache_global` (`id_T_G`, `id_U`, `id_destinataire`, `Num_TP`, `Nom_prest`, `Societe`, `Num_Fac`, `Montant`, `Nbr_fact`, `Qualification`, `Designation`, `Statut`, `Condition`, `Attribution`, `Situation`, `Date_demande`, `Matricule_patient`, `Nbr_piece`, `Piece`, `Observation`, `Date_transmission`, `Statut_medical`, `Observation_medicale`, `Motif_exclusion`, `Dic_destinataire`, `Dic_explication`, `Date_dic`, `Date_validation`, `Date_transmission_medicale`, `Evenement`, `Date_reception`, `traiter_par`) VALUES
(55, 4, 5, 'TP12345', 'PHARMACIE JANGA', 'SANLAMALLIANZ', 'FAC/78941', '80000', 1, 'TP', 'Pharmacie', 'Envoyee', 'Valider', 'Sans probleme', 'Saisie', NULL, NULL, 0, NULL, NULL, '2026-12-03 12:43:19', 'TRANSMISE', '', NULL, NULL, NULL, NULL, '2026-12-03 09:44:47', '2026-12-03 12:44:53', 'Pris', '2026-12-03', 'Safidy'),
(56, 4, 5, 'TP12345', 'PHARMACIE JANGA', 'SANLAMALLIANZ', 'FAC/202678454', '66600', 1, 'TP', 'Pharmacie', 'Envoyee', 'Valider', 'Sans probleme', 'Saisie', NULL, NULL, 0, NULL, NULL, '2026-12-03 12:43:19', 'TRANSMISE', '', NULL, NULL, NULL, NULL, '2026-12-03 09:44:43', '2026-12-03 12:44:53', 'Pris', '2026-12-03', 'Safidy'),
(57, 4, 5, 'TP12345', 'PHARMACIE JANGA', 'TALOUMIS', 'FAC/202647564', '1500000', 1, 'TP', 'Pharmacie', 'Envoyee', 'Valider', 'Sans probleme', 'Saisie', NULL, NULL, 0, NULL, NULL, '2026-12-03 12:43:19', 'TRANSMISE', '', NULL, NULL, NULL, NULL, '2026-12-03 09:44:37', '2026-12-03 12:44:53', 'Pris', '2026-12-03', 'Fenitra'),
(58, 4, 5, 'TP12345', 'PHARMACIE JANGA', 'ALPHA CIMENT', 'FAC/202644231', '500000', 1, 'TP', 'Pharmacie', 'Envoyee', 'Exclusion', 'Sans probleme', 'Saisie', NULL, NULL, 0, NULL, NULL, '2026-12-03 12:43:19', 'TRANSMISE', 'un peu de retard', '5000ar exclus produit', NULL, NULL, NULL, NULL, '2026-12-03 12:44:53', 'Pris', '2026-12-03', 'Tefy'),
(59, 4, 5, 'TP12345', 'PHARMACIE JANGA', 'ALPHA CIMENT', 'FAC/2026475222', '55000', 1, 'TP', 'Pharmacie', 'Envoyee', 'Exclusion', 'Sans probleme', 'Saisie', NULL, NULL, 0, NULL, NULL, '2026-12-03 12:43:19', 'TRANSMISE', '', '1200ar fortifiant', NULL, NULL, NULL, NULL, '2026-12-03 12:44:53', 'Pris', '2026-12-03', 'Tefy');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_U` int(5) NOT NULL,
  `Username` varchar(255) DEFAULT NULL,
  `Mot_de_passe` varchar(255) DEFAULT NULL,
  `Confirm` varchar(255) DEFAULT NULL,
  `Fonction` enum('Reception','Medecin conseil','Chargee sinistre','SinistreTP','SinistreRD','Admin','Medical','Prod','GP','Compta','PEC') DEFAULT NULL,
  `Photos` varchar(255) DEFAULT 'avatar.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_U`, `Username`, `Mot_de_passe`, `Confirm`, `Fonction`, `Photos`) VALUES
(4, 'Edith', '$2y$10$rvqi3mNQMlDBAa.pFQhvDukRsH0HIdZOf10hW2CthLKQPkh4irIn2', '0000', 'Reception', 'avatar.jpg'),
(5, 'Ando', '$2y$10$Ns3AFy9Mx0aYa8a47/ZwZeT9DJViso/0/MCjRiDclCYiJCItxPfd6', '0000', 'Medecin conseil', 'avatar.jpg'),
(6, 'Chef Marius', '$2y$10$a.ptB/F8HqzkWfmP6aMTpe5L3G61vNT4hDJtjYonYItGcUWJNbeCW', '0000', 'Chargee sinistre', 'avatar.jpg'),
(7, 'Annie', '$2y$10$E8vmqnZd3o5AAyCf.7CZ3.CzqsQuvfYNneuutVJyLuEBm67ekUQre', '0000', 'Medecin conseil', 'avatar.jpg'),
(8, 'Tefy', '$2y$10$gGGDmn7CFCVMl6RR8g1HIejZZhT5YouNVlN1STGxbWR2vPrO/BepS', '0000', 'SinistreTP', 'avatar.jpg'),
(9, 'Manda', '0000', '0000', 'SinistreRD', 'avatar.jpg'),
(10, 'Safidy', '$2y$10$Qxogo07evVOXp7Rb4t4Ep.TIaiwMYhEsNq3Rt7YNVEQE4WOJMWmE2', '0000', 'SinistreTP', 'avatar.jpg'),
(11, 'Fenitra', '$2y$10$0pysh1RFUDd//G9WwPoLoev5g4CYBpSB4QH7fHNO7bCYHvRe6YUo.', '0000', 'SinistreTP', 'avatar.jpg');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `chargee_sinistre`
--
ALTER TABLE `chargee_sinistre`
  ADD PRIMARY KEY (`id_chargee_sinistre`),
  ADD KEY `fk_chargee_utilisateur` (`id_U`),
  ADD KEY `fk_chargee_tache` (`id_T_G`);

--
-- Index pour la table `medecin_conseil`
--
ALTER TABLE `medecin_conseil`
  ADD PRIMARY KEY (`id_medecin_conseil`),
  ADD KEY `fk_medecin_utilisateur` (`id_U`),
  ADD KEY `fk_medecin_tache` (`id_T_G`);

--
-- Index pour la table `reception`
--
ALTER TABLE `reception`
  ADD PRIMARY KEY (`id_reception`),
  ADD KEY `fk_reception_utilisateur` (`id_U`),
  ADD KEY `fk_reception_tache` (`id_T_G`);

--
-- Index pour la table `sinistre_rd`
--
ALTER TABLE `sinistre_rd`
  ADD PRIMARY KEY (`ID_TP`),
  ADD KEY `fk_sinistre_tp_utilisateur` (`ID_U`),
  ADD KEY `fk_sinistre_tp_tache_global` (`ID_T_G`);

--
-- Index pour la table `sinistre_tp`
--
ALTER TABLE `sinistre_tp`
  ADD PRIMARY KEY (`ID_TP`),
  ADD KEY `fk_sinistre_tp_utilisateur` (`ID_U`),
  ADD KEY `fk_sinistre_tp_tache_global` (`ID_T_G`);

--
-- Index pour la table `tache_global`
--
ALTER TABLE `tache_global`
  ADD PRIMARY KEY (`id_T_G`),
  ADD KEY `fk_tache_utilisateur` (`id_U`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_U`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `chargee_sinistre`
--
ALTER TABLE `chargee_sinistre`
  MODIFY `id_chargee_sinistre` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT pour la table `medecin_conseil`
--
ALTER TABLE `medecin_conseil`
  MODIFY `id_medecin_conseil` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT pour la table `reception`
--
ALTER TABLE `reception`
  MODIFY `id_reception` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT pour la table `sinistre_rd`
--
ALTER TABLE `sinistre_rd`
  MODIFY `ID_TP` int(5) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `sinistre_tp`
--
ALTER TABLE `sinistre_tp`
  MODIFY `ID_TP` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `tache_global`
--
ALTER TABLE `tache_global`
  MODIFY `id_T_G` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_U` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `chargee_sinistre`
--
ALTER TABLE `chargee_sinistre`
  ADD CONSTRAINT `fk_chargee_tache` FOREIGN KEY (`id_T_G`) REFERENCES `tache_global` (`id_T_G`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chargee_utilisateur` FOREIGN KEY (`id_U`) REFERENCES `utilisateur` (`id_U`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `medecin_conseil`
--
ALTER TABLE `medecin_conseil`
  ADD CONSTRAINT `fk_medecin_tache` FOREIGN KEY (`id_T_G`) REFERENCES `tache_global` (`id_T_G`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_medecin_utilisateur` FOREIGN KEY (`id_U`) REFERENCES `utilisateur` (`id_U`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `reception`
--
ALTER TABLE `reception`
  ADD CONSTRAINT `fk_reception_tache` FOREIGN KEY (`id_T_G`) REFERENCES `tache_global` (`id_T_G`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reception_utilisateur` FOREIGN KEY (`id_U`) REFERENCES `utilisateur` (`id_U`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `sinistre_rd`
--
ALTER TABLE `sinistre_rd`
  ADD CONSTRAINT `fk_sinistre_tp_tache_global` FOREIGN KEY (`ID_T_G`) REFERENCES `tache_global` (`id_T_G`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sinistre_tp_utilisateur` FOREIGN KEY (`ID_U`) REFERENCES `utilisateur` (`id_U`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `sinistre_tp`
--
ALTER TABLE `sinistre_tp`
  ADD CONSTRAINT `fk_sinistre_tp_tache_global` FOREIGN KEY (`ID_T_G`) REFERENCES `tache_global` (`id_T_G`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sinistre_tp_utilisateur` FOREIGN KEY (`ID_U`) REFERENCES `utilisateur` (`id_U`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `tache_global`
--
ALTER TABLE `tache_global`
  ADD CONSTRAINT `fk_tache_utilisateur` FOREIGN KEY (`id_U`) REFERENCES `utilisateur` (`id_U`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
