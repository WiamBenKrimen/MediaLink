<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202100000 extends AbstractMigration
{
    public function getDescription(): string { return 'Distinguer réalisateurs, scénaristes et dessinateurs au niveau de l’œuvre.'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contribution DROP CHECK chk_contribution_role');
        $this->addSql("ALTER TABLE contribution ADD CONSTRAINT chk_contribution_role CHECK ((role_contributeur IN ('AUTEUR','REALISATEUR','SCENARISTE','DESSINATEUR') AND edition_id IS NULL) OR (role_contributeur IN ('TRADUCTEUR','ILLUSTRATEUR') AND edition_id IS NOT NULL))");
    }
    public function down(Schema $schema): void
    {
        $this->abortIf((int)$this->connection->fetchOne("SELECT COUNT(*) FROM contribution WHERE role_contributeur IN ('REALISATEUR','SCENARISTE','DESSINATEUR')")>0,'Des contributions cinéma/BD existent : ne pas les supprimer pour revenir en arrière.');
        $this->addSql('ALTER TABLE contribution DROP CHECK chk_contribution_role');
        $this->addSql("ALTER TABLE contribution ADD CONSTRAINT chk_contribution_role CHECK ((role_contributeur='AUTEUR' AND edition_id IS NULL) OR (role_contributeur IN ('TRADUCTEUR','ILLUSTRATEUR') AND edition_id IS NOT NULL))");
    }
}
