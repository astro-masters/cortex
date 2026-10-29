<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261028212810 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document ADD source_external_id VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document ADD source_hash VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document ADD import_request_hash VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ADD source_price NUMERIC(22, 6) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ADD source_vat VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document DROP source_external_id');
        $this->addSql('ALTER TABLE inventory_document DROP source_hash');
        $this->addSql('ALTER TABLE inventory_document DROP import_request_hash');
        $this->addSql('ALTER TABLE inventory_document_line DROP source_price');
        $this->addSql('ALTER TABLE inventory_document_line DROP source_vat');
    }
}
