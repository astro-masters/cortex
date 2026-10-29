<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261028212550 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document ADD estimate_version_id UUID DEFAULT NULL');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              inventory_document
            ADD
              CONSTRAINT FK_6C2330E77948CF0D FOREIGN KEY (estimate_version_id) REFERENCES estimate_version (id) ON DELETE RESTRICT NOT DEFERRABLE
        SQL);
        $this->addSql('CREATE INDEX IDX_6C2330E77948CF0D ON inventory_document (estimate_version_id)');
        $this->addSql('ALTER TABLE inventory_document_line ADD estimate_position_id BIGINT DEFAULT NULL');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              inventory_document_line
            ADD
              CONSTRAINT FK_15ADFB91D36D529C FOREIGN KEY (estimate_position_id) REFERENCES estimate_position (id) ON DELETE RESTRICT NOT DEFERRABLE
        SQL);
        $this->addSql('CREATE INDEX IDX_15ADFB91D36D529C ON inventory_document_line (estimate_position_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document DROP CONSTRAINT FK_6C2330E77948CF0D');
        $this->addSql('DROP INDEX IDX_6C2330E77948CF0D');
        $this->addSql('ALTER TABLE inventory_document DROP estimate_version_id');
        $this->addSql('ALTER TABLE inventory_document_line DROP CONSTRAINT FK_15ADFB91D36D529C');
        $this->addSql('DROP INDEX IDX_15ADFB91D36D529C');
        $this->addSql('ALTER TABLE inventory_document_line DROP estimate_position_id');
    }
}
