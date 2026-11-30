/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `abonnement` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `utilisateur_id` int NOT NULL,
  `formule_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_351268BBFB88E14F` (`utilisateur_id`),
  KEY `IDX_351268BB2A68F4D1` (`formule_id`),
  CONSTRAINT `FK_351268BB2A68F4D1` FOREIGN KEY (`formule_id`) REFERENCES `formule_abonnement` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_351268BBFB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_abonnement_dates` CHECK ((`date_fin` >= `date_debut`))
) ENGINE=InnoDB AUTO_INCREMENT=201 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contributeur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=151 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contribution` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_contributeur` varchar(20) NOT NULL,
  `portee_id` int GENERATED ALWAYS AS (coalesce(`edition_id`,0)) STORED,
  `oeuvre_id` int NOT NULL,
  `contributeur_id` int NOT NULL,
  `edition_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_contribution_portee` (`oeuvre_id`,`contributeur_id`,`role_contributeur`,`portee_id`),
  KEY `IDX_EA351E1588194DE8` (`oeuvre_id`),
  KEY `IDX_EA351E15B903F8C2` (`contributeur_id`),
  KEY `IDX_EA351E1574281A5E` (`edition_id`),
  CONSTRAINT `FK_EA351E1574281A5E` FOREIGN KEY (`edition_id`) REFERENCES `edition` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_EA351E1588194DE8` FOREIGN KEY (`oeuvre_id`) REFERENCES `oeuvre` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_EA351E15B903F8C2` FOREIGN KEY (`contributeur_id`) REFERENCES `contributeur` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_contribution_role` CHECK ((((`role_contributeur` = _utf8mb4'AUTEUR') and (`edition_id` is null)) or ((`role_contributeur` in (_utf8mb4'TRADUCTEUR',_utf8mb4'ILLUSTRATEUR')) and (`edition_id` is not null))))
) ENGINE=InnoDB AUTO_INCREMENT=301 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `edition` (
  `id` int NOT NULL AUTO_INCREMENT,
  `isbn` varchar(13) DEFAULT NULL,
  `editeur` varchar(255) DEFAULT NULL,
  `annee_publication` int DEFAULT NULL,
  `langue` varchar(30) DEFAULT NULL,
  `url_couverture` varchar(2048) DEFAULT NULL,
  `oeuvre_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_A891181FCC1CF4E6` (`isbn`),
  KEY `IDX_A891181F88194DE8` (`oeuvre_id`),
  CONSTRAINT `FK_A891181F88194DE8` FOREIGN KEY (`oeuvre_id`) REFERENCES `oeuvre` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_edition_annee` CHECK (((`annee_publication` is null) or (`annee_publication` > 0))),
  CONSTRAINT `chk_edition_isbn` CHECK (((`isbn` is null) or (char_length(`isbn`) = 13)))
) ENGINE=InnoDB AUTO_INCREMENT=401 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `emprunt` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date_emprunt` datetime NOT NULL,
  `date_retour_prevue` datetime NOT NULL,
  `date_retour_effective` datetime DEFAULT NULL,
  `statut` varchar(20) NOT NULL,
  `nb_prolongations` int NOT NULL,
  `exemplaire_actif_id` int GENERATED ALWAYS AS ((case when (`statut` = _utf8mb4'EN_COURS') then `exemplaire_id` else NULL end)) STORED,
  `utilisateur_id` int NOT NULL,
  `exemplaire_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_emprunt_actif` (`exemplaire_actif_id`),
  KEY `IDX_364071D7FB88E14F` (`utilisateur_id`),
  KEY `IDX_364071D75843AA21` (`exemplaire_id`),
  CONSTRAINT `FK_364071D75843AA21` FOREIGN KEY (`exemplaire_id`) REFERENCES `exemplaire` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_364071D7FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_emprunt_dates` CHECK (((`date_retour_prevue` >= `date_emprunt`) and ((`date_retour_effective` is null) or (`date_retour_effective` >= `date_emprunt`)))),
  CONSTRAINT `chk_emprunt_prolongations` CHECK ((`nb_prolongations` >= 0)),
  CONSTRAINT `chk_emprunt_retour` CHECK ((((`statut` = _utf8mb4'RETOURNE') and (`date_retour_effective` is not null)) or ((`statut` <> _utf8mb4'RETOURNE') and (`date_retour_effective` is null)))),
  CONSTRAINT `chk_emprunt_statut` CHECK ((`statut` in (_utf8mb4'EN_COURS',_utf8mb4'RETOURNE',_utf8mb4'PERDU')))
) ENGINE=InnoDB AUTO_INCREMENT=501 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `exemplaire` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code_barres` varchar(80) NOT NULL,
  `statut` varchar(20) NOT NULL,
  `etat_physique` varchar(20) NOT NULL,
  `prix_remplacement` decimal(10,2) DEFAULT NULL,
  `edition_id` int NOT NULL,
  `mediatheque_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_5EF83C9268EF62E0` (`code_barres`),
  KEY `IDX_5EF83C9274281A5E` (`edition_id`),
  KEY `IDX_5EF83C92D4D39F21` (`mediatheque_id`),
  CONSTRAINT `FK_5EF83C9274281A5E` FOREIGN KEY (`edition_id`) REFERENCES `edition` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_5EF83C92D4D39F21` FOREIGN KEY (`mediatheque_id`) REFERENCES `mediatheque` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_exemplaire_etat` CHECK ((`etat_physique` in (_utf8mb4'BON',_utf8mb4'ABIME'))),
  CONSTRAINT `chk_exemplaire_prix` CHECK (((`prix_remplacement` is null) or (`prix_remplacement` >= 0))),
  CONSTRAINT `chk_exemplaire_statut` CHECK ((`statut` in (_utf8mb4'DISPONIBLE',_utf8mb4'EMPRUNTE',_utf8mb4'RESERVE',_utf8mb4'EN_TRANSIT',_utf8mb4'PERDU',_utf8mb4'INDISPONIBLE')))
) ENGINE=InnoDB AUTO_INCREMENT=801 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formule_abonnement` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `max_emprunts` int NOT NULL,
  `duree_pret_jours` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_AA97F26C6C6E55B5` (`nom`),
  CONSTRAINT `chk_formule_quota` CHECK (((`max_emprunts` > 0) and (`duree_pret_jours` > 0)))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mediatheque` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) NOT NULL,
  `adresse` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `oeuvre` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) NOT NULL,
  `description` longtext,
  `type_document` varchar(20) NOT NULL,
  `archivee` tinyint NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_oeuvre_archive` CHECK ((`archivee` in (0,1))),
  CONSTRAINT `chk_oeuvre_type` CHECK ((`type_document` in (_utf8mb4'LIVRE',_utf8mb4'BD',_utf8mb4'DVD')))
) ENGINE=InnoDB AUTO_INCREMENT=301 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penalite` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type_penalite` varchar(20) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `date_creation` datetime NOT NULL,
  `date_paiement` datetime DEFAULT NULL,
  `emprunt_id` int NOT NULL,
  `justification` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_penalite_type` (`emprunt_id`,`type_penalite`),
  KEY `IDX_C62D8C5DAE7FEF94` (`emprunt_id`),
  CONSTRAINT `FK_C62D8C5DAE7FEF94` FOREIGN KEY (`emprunt_id`) REFERENCES `emprunt` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_penalite_dates` CHECK (((`date_paiement` is null) or (`date_paiement` >= `date_creation`))),
  CONSTRAINT `chk_penalite_montant` CHECK ((`montant` >= 0)),
  CONSTRAINT `chk_penalite_type` CHECK ((`type_penalite` in (_utf8mb4'RETARD',_utf8mb4'PERTE',_utf8mb4'DEGRADATION')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date_reservation` datetime NOT NULL,
  `date_disponibilite` datetime DEFAULT NULL,
  `date_expiration` datetime DEFAULT NULL,
  `statut` varchar(20) NOT NULL,
  `exemplaire_bloque_id` int GENERATED ALWAYS AS ((case when (`statut` in (_utf8mb4'ATTRIBUEE',_utf8mb4'DISPONIBLE')) then `exemplaire_id` else NULL end)) STORED,
  `oeuvre_active_id` int GENERATED ALWAYS AS ((case when (`statut` in (_utf8mb4'EN_ATTENTE',_utf8mb4'ATTRIBUEE',_utf8mb4'DISPONIBLE')) then `oeuvre_id` else NULL end)) STORED,
  `utilisateur_id` int NOT NULL,
  `oeuvre_id` int NOT NULL,
  `exemplaire_id` int DEFAULT NULL,
  `mediatheque_retrait_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_reservation_active` (`utilisateur_id`,`oeuvre_active_id`),
  UNIQUE KEY `uniq_reservation_exemplaire` (`exemplaire_bloque_id`),
  KEY `IDX_42C84955FB88E14F` (`utilisateur_id`),
  KEY `IDX_42C8495588194DE8` (`oeuvre_id`),
  KEY `IDX_42C849555843AA21` (`exemplaire_id`),
  KEY `IDX_42C8495510AEDE72` (`mediatheque_retrait_id`),
  CONSTRAINT `FK_42C8495510AEDE72` FOREIGN KEY (`mediatheque_retrait_id`) REFERENCES `mediatheque` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_42C849555843AA21` FOREIGN KEY (`exemplaire_id`) REFERENCES `exemplaire` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_42C8495588194DE8` FOREIGN KEY (`oeuvre_id`) REFERENCES `oeuvre` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_42C84955FB88E14F` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_reservation_attribution` CHECK ((((`statut` not in (_utf8mb4'ATTRIBUEE',_utf8mb4'DISPONIBLE')) or (`exemplaire_id` is not null)) and ((`statut` <> _utf8mb4'EN_ATTENTE') or (`exemplaire_id` is null)))),
  CONSTRAINT `chk_reservation_expiration` CHECK (((`statut` <> _utf8mb4'DISPONIBLE') or ((`date_disponibilite` is not null) and (`date_expiration` is not null) and (`date_expiration` > `date_disponibilite`)))),
  CONSTRAINT `chk_reservation_statut` CHECK ((`statut` in (_utf8mb4'EN_ATTENTE',_utf8mb4'ATTRIBUEE',_utf8mb4'DISPONIBLE',_utf8mb4'SATISFAITE',_utf8mb4'ANNULEE',_utf8mb4'EXPIREE')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transfert` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date_demande` datetime NOT NULL,
  `date_envoi` datetime DEFAULT NULL,
  `date_reception` datetime DEFAULT NULL,
  `statut` varchar(20) NOT NULL,
  `exemplaire_actif_id` int GENERATED ALWAYS AS ((case when (`statut` in (_utf8mb4'DEMANDE',_utf8mb4'EN_TRANSIT')) then `exemplaire_id` else NULL end)) STORED,
  `exemplaire_id` int NOT NULL,
  `mediatheque_depart_id` int NOT NULL,
  `mediatheque_arrivee_id` int NOT NULL,
  `reservation_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_transfert_actif` (`exemplaire_actif_id`),
  KEY `IDX_1E4EACBB5843AA21` (`exemplaire_id`),
  KEY `IDX_1E4EACBB939F11DC` (`mediatheque_depart_id`),
  KEY `IDX_1E4EACBB84A6E54A` (`mediatheque_arrivee_id`),
  KEY `IDX_1E4EACBBB83297E7` (`reservation_id`),
  CONSTRAINT `FK_1E4EACBB5843AA21` FOREIGN KEY (`exemplaire_id`) REFERENCES `exemplaire` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_1E4EACBB84A6E54A` FOREIGN KEY (`mediatheque_arrivee_id`) REFERENCES `mediatheque` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_1E4EACBB939F11DC` FOREIGN KEY (`mediatheque_depart_id`) REFERENCES `mediatheque` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `FK_1E4EACBBB83297E7` FOREIGN KEY (`reservation_id`) REFERENCES `reservation` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_transfert_dates` CHECK ((((`date_envoi` is null) or (`date_envoi` >= `date_demande`)) and ((`date_reception` is null) or ((`date_envoi` is not null) and (`date_reception` >= `date_envoi`))))),
  CONSTRAINT `chk_transfert_envoi` CHECK (((`statut` not in (_utf8mb4'EN_TRANSIT',_utf8mb4'RECU')) or (`date_envoi` is not null))),
  CONSTRAINT `chk_transfert_reception` CHECK (((`statut` <> _utf8mb4'RECU') or (`date_reception` is not null))),
  CONSTRAINT `chk_transfert_sites` CHECK ((`mediatheque_depart_id` <> `mediatheque_arrivee_id`)),
  CONSTRAINT `chk_transfert_statut` CHECK ((`statut` in (_utf8mb4'DEMANDE',_utf8mb4'EN_TRANSIT',_utf8mb4'RECU',_utf8mb4'ANNULE')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisateur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(180) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `roles` json NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `actif` tinyint NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_1D1C63B3E7927C74` (`email`),
  CONSTRAINT `chk_utilisateur_actif` CHECK ((`actif` in (0,1))),
  CONSTRAINT `chk_utilisateur_roles` CHECK ((json_type(`roles`) = _utf8mb4'ARRAY'))
) ENGINE=InnoDB AUTO_INCREMENT=206 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
