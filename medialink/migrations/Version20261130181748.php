<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130181748 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creer les treize tables et leurs contraintes MySQL 8.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE abonnement (id INT AUTO_INCREMENT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, utilisateur_id INT NOT NULL, formule_id INT NOT NULL, INDEX IDX_351268BBFB88E14F (utilisateur_id), INDEX IDX_351268BB2A68F4D1 (formule_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contributeur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contribution (id INT AUTO_INCREMENT NOT NULL, role_contributeur VARCHAR(20) NOT NULL, portee_id INT GENERATED ALWAYS AS (COALESCE(edition_id, 0)) STORED, oeuvre_id INT NOT NULL, contributeur_id INT NOT NULL, edition_id INT DEFAULT NULL, UNIQUE INDEX uniq_contribution_portee (oeuvre_id, contributeur_id, role_contributeur, portee_id), INDEX IDX_EA351E1588194DE8 (oeuvre_id), INDEX IDX_EA351E15B903F8C2 (contributeur_id), INDEX IDX_EA351E1574281A5E (edition_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, isbn VARCHAR(13) DEFAULT NULL, editeur VARCHAR(255) DEFAULT NULL, annee_publication INT DEFAULT NULL, langue VARCHAR(30) DEFAULT NULL, url_couverture VARCHAR(2048) DEFAULT NULL, oeuvre_id INT NOT NULL, UNIQUE INDEX UNIQ_A891181FCC1CF4E6 (isbn), INDEX IDX_A891181F88194DE8 (oeuvre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emprunt (id INT AUTO_INCREMENT NOT NULL, date_emprunt DATETIME NOT NULL, date_retour_prevue DATETIME NOT NULL, date_retour_effective DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, nb_prolongations INT NOT NULL, exemplaire_actif_id INT GENERATED ALWAYS AS (CASE WHEN statut = \'EN_COURS\' THEN exemplaire_id ELSE NULL END) STORED, utilisateur_id INT NOT NULL, exemplaire_id INT NOT NULL, UNIQUE INDEX uniq_emprunt_actif (exemplaire_actif_id), INDEX IDX_364071D7FB88E14F (utilisateur_id), INDEX IDX_364071D75843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE exemplaire (id INT AUTO_INCREMENT NOT NULL, code_barres VARCHAR(80) NOT NULL, statut VARCHAR(20) NOT NULL, etat_physique VARCHAR(20) NOT NULL, prix_remplacement NUMERIC(10, 2) DEFAULT NULL, edition_id INT NOT NULL, mediatheque_id INT NOT NULL, UNIQUE INDEX UNIQ_5EF83C9268EF62E0 (code_barres), INDEX IDX_5EF83C9274281A5E (edition_id), INDEX IDX_5EF83C92D4D39F21 (mediatheque_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE formule_abonnement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, max_emprunts INT NOT NULL, duree_pret_jours INT NOT NULL, UNIQUE INDEX UNIQ_AA97F26C6C6E55B5 (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mediatheque (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, adresse VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, type_document VARCHAR(20) NOT NULL, archivee TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE penalite (id INT AUTO_INCREMENT NOT NULL, type_penalite VARCHAR(20) NOT NULL, montant NUMERIC(10, 2) NOT NULL, date_creation DATETIME NOT NULL, date_paiement DATETIME DEFAULT NULL, emprunt_id INT NOT NULL, UNIQUE INDEX uniq_penalite_type (emprunt_id, type_penalite), INDEX IDX_C62D8C5DAE7FEF94 (emprunt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, date_reservation DATETIME NOT NULL, date_disponibilite DATETIME DEFAULT NULL, date_expiration DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, exemplaire_bloque_id INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'ATTRIBUEE\', \'DISPONIBLE\') THEN exemplaire_id ELSE NULL END) STORED, oeuvre_active_id INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'EN_ATTENTE\', \'ATTRIBUEE\', \'DISPONIBLE\') THEN oeuvre_id ELSE NULL END) STORED, utilisateur_id INT NOT NULL, oeuvre_id INT NOT NULL, exemplaire_id INT DEFAULT NULL, mediatheque_retrait_id INT NOT NULL, UNIQUE INDEX uniq_reservation_active (utilisateur_id, oeuvre_active_id), UNIQUE INDEX uniq_reservation_exemplaire (exemplaire_bloque_id), INDEX IDX_42C84955FB88E14F (utilisateur_id), INDEX IDX_42C8495588194DE8 (oeuvre_id), INDEX IDX_42C849555843AA21 (exemplaire_id), INDEX IDX_42C8495510AEDE72 (mediatheque_retrait_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfert (id INT AUTO_INCREMENT NOT NULL, date_demande DATETIME NOT NULL, date_envoi DATETIME DEFAULT NULL, date_reception DATETIME DEFAULT NULL, statut VARCHAR(20) NOT NULL, exemplaire_actif_id INT GENERATED ALWAYS AS (CASE WHEN statut IN (\'DEMANDE\', \'EN_TRANSIT\') THEN exemplaire_id ELSE NULL END) STORED, exemplaire_id INT NOT NULL, mediatheque_depart_id INT NOT NULL, mediatheque_arrivee_id INT NOT NULL, reservation_id INT DEFAULT NULL, UNIQUE INDEX uniq_transfert_actif (exemplaire_actif_id), INDEX IDX_1E4EACBB5843AA21 (exemplaire_id), INDEX IDX_1E4EACBB939F11DC (mediatheque_depart_id), INDEX IDX_1E4EACBB84A6E54A (mediatheque_arrivee_id), INDEX IDX_1E4EACBBB83297E7 (reservation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, roles JSON NOT NULL, telephone VARCHAR(30) DEFAULT NULL, actif TINYINT NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BBFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BB2A68F4D1 FOREIGN KEY (formule_id) REFERENCES formule_abonnement (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1588194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E15B903F8C2 FOREIGN KEY (contributeur_id) REFERENCES contributeur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D7FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D75843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C9274281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C92D4D39F21 FOREIGN KEY (mediatheque_id) REFERENCES mediatheque (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT FK_C62D8C5DAE7FEF94 FOREIGN KEY (emprunt_id) REFERENCES emprunt (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495588194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495510AEDE72 FOREIGN KEY (mediatheque_retrait_id) REFERENCES mediatheque (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB939F11DC FOREIGN KEY (mediatheque_depart_id) REFERENCES mediatheque (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB84A6E54A FOREIGN KEY (mediatheque_arrivee_id) REFERENCES mediatheque (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBB83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE RESTRICT');

        // Contraintes MySQL supplementaires, examinees a partir du modele de reference.
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT chk_abonnement_dates CHECK (date_fin >= date_debut)');
        $this->addSql('ALTER TABLE formule_abonnement ADD CONSTRAINT chk_formule_quota CHECK (max_emprunts > 0 AND duree_pret_jours > 0)');
        $this->addSql('ALTER TABLE oeuvre ADD CONSTRAINT chk_oeuvre_type CHECK (type_document IN (\'LIVRE\',\'BD\',\'DVD\')), ADD CONSTRAINT chk_oeuvre_archive CHECK (archivee IN (0,1))');
        $this->addSql('ALTER TABLE utilisateur ADD CONSTRAINT chk_utilisateur_roles CHECK (JSON_TYPE(roles) = \'ARRAY\'), ADD CONSTRAINT chk_utilisateur_actif CHECK (actif IN (0,1))');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT chk_edition_isbn CHECK (isbn IS NULL OR CHAR_LENGTH(isbn) = 13), ADD CONSTRAINT chk_edition_annee CHECK (annee_publication IS NULL OR annee_publication > 0)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT chk_contribution_role CHECK ((role_contributeur=\'AUTEUR\' AND edition_id IS NULL) OR (role_contributeur IN (\'TRADUCTEUR\',\'ILLUSTRATEUR\') AND edition_id IS NOT NULL))');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT chk_exemplaire_statut CHECK (statut IN (\'DISPONIBLE\',\'EMPRUNTE\',\'RESERVE\',\'EN_TRANSIT\',\'PERDU\',\'INDISPONIBLE\')), ADD CONSTRAINT chk_exemplaire_etat CHECK (etat_physique IN (\'BON\',\'ABIME\')), ADD CONSTRAINT chk_exemplaire_prix CHECK (prix_remplacement IS NULL OR prix_remplacement >= 0)');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT chk_emprunt_statut CHECK (statut IN (\'EN_COURS\',\'RETOURNE\',\'PERDU\')), ADD CONSTRAINT chk_emprunt_dates CHECK (date_retour_prevue >= date_emprunt AND (date_retour_effective IS NULL OR date_retour_effective >= date_emprunt)), ADD CONSTRAINT chk_emprunt_retour CHECK ((statut=\'RETOURNE\' AND date_retour_effective IS NOT NULL) OR (statut<>\'RETOURNE\' AND date_retour_effective IS NULL)), ADD CONSTRAINT chk_emprunt_prolongations CHECK (nb_prolongations >= 0)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT chk_reservation_statut CHECK (statut IN (\'EN_ATTENTE\',\'ATTRIBUEE\',\'DISPONIBLE\',\'SATISFAITE\',\'ANNULEE\',\'EXPIREE\')), ADD CONSTRAINT chk_reservation_attribution CHECK ((statut NOT IN (\'ATTRIBUEE\',\'DISPONIBLE\') OR exemplaire_id IS NOT NULL) AND (statut<>\'EN_ATTENTE\' OR exemplaire_id IS NULL)), ADD CONSTRAINT chk_reservation_expiration CHECK (statut<>\'DISPONIBLE\' OR (date_disponibilite IS NOT NULL AND date_expiration IS NOT NULL AND date_expiration > date_disponibilite))');
        $this->addSql('ALTER TABLE penalite ADD CONSTRAINT chk_penalite_type CHECK (type_penalite IN (\'RETARD\',\'PERTE\',\'DEGRADATION\')), ADD CONSTRAINT chk_penalite_montant CHECK (montant >= 0), ADD CONSTRAINT chk_penalite_dates CHECK (date_paiement IS NULL OR date_paiement >= date_creation)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT chk_transfert_sites CHECK (mediatheque_depart_id <> mediatheque_arrivee_id), ADD CONSTRAINT chk_transfert_statut CHECK (statut IN (\'DEMANDE\',\'EN_TRANSIT\',\'RECU\',\'ANNULE\')), ADD CONSTRAINT chk_transfert_dates CHECK ((date_envoi IS NULL OR date_envoi >= date_demande) AND (date_reception IS NULL OR (date_envoi IS NOT NULL AND date_reception >= date_envoi))), ADD CONSTRAINT chk_transfert_envoi CHECK (statut NOT IN (\'EN_TRANSIT\',\'RECU\') OR date_envoi IS NOT NULL), ADD CONSTRAINT chk_transfert_reception CHECK (statut<>\'RECU\' OR date_reception IS NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BBFB88E14F');
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BB2A68F4D1');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1588194DE8');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E15B903F8C2');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1574281A5E');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181F88194DE8');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D7FB88E14F');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D75843AA21');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C9274281A5E');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C92D4D39F21');
        $this->addSql('ALTER TABLE penalite DROP FOREIGN KEY FK_C62D8C5DAE7FEF94');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FB88E14F');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495588194DE8');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555843AA21');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495510AEDE72');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB939F11DC');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB84A6E54A');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBB83297E7');
        $this->addSql('DROP TABLE abonnement');
        $this->addSql('DROP TABLE contributeur');
        $this->addSql('DROP TABLE contribution');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE emprunt');
        $this->addSql('DROP TABLE exemplaire');
        $this->addSql('DROP TABLE formule_abonnement');
        $this->addSql('DROP TABLE mediatheque');
        $this->addSql('DROP TABLE oeuvre');
        $this->addSql('DROP TABLE penalite');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE transfert');
        $this->addSql('DROP TABLE utilisateur');
    }
}
