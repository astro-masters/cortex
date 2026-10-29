<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261029130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Сохраняет исходный номер импортированного УПД';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_document ADD source_upd_number VARCHAR(100) DEFAULT NULL');
        $this->addSql('UPDATE inventory_document SET source_upd_number = number WHERE source_external_id IS NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_document DROP source_upd_number');
    }
}
