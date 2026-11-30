<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130210000 extends AbstractMigration
{
    public function getDescription(): string { return 'Conserver la justification des pénalités de dégradation.'; }
    public function up(Schema $schema): void { $this->addSql('ALTER TABLE penalite ADD justification VARCHAR(1000) DEFAULT NULL'); }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE penalite DROP justification'); }
}
