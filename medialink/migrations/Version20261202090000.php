<?php

declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202090000 extends AbstractMigration
{
    public function getDescription(): string { return 'Tracer les sources des éditions et les dates réelles d’acquisition, sans dater artificiellement les anciens exemplaires.'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition ADD source_url VARCHAR(2048) DEFAULT NULL, ADD source_identifiant VARCHAR(255) DEFAULT NULL, ADD metadonnees_source JSON DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_edition_source ON edition (source_identifiant)');
        $this->addSql('ALTER TABLE exemplaire ADD date_acquisition DATETIME DEFAULT NULL');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_edition_source ON edition');
        $this->addSql('ALTER TABLE edition DROP source_url, DROP source_identifiant, DROP metadonnees_source');
        $this->addSql('ALTER TABLE exemplaire DROP date_acquisition');
    }
}
