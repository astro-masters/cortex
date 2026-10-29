<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261028212346 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document_line ADD title VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ADD source_line_number VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ADD source_title VARCHAR(1000) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ADD source_unit VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE inventory_document_line ALTER product_id DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_document_line DROP title');
        $this->addSql('ALTER TABLE inventory_document_line DROP source_line_number');
        $this->addSql('ALTER TABLE inventory_document_line DROP source_title');
        $this->addSql('ALTER TABLE inventory_document_line DROP source_unit');
        $this->addSql('ALTER TABLE inventory_document_line ALTER product_id SET NOT NULL');
    }
}
