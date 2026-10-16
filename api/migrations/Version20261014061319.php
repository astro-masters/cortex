<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261014061319 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет причину сторно складского документа.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_document ADD reversal_reason VARCHAR(1000) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_document DROP reversal_reason');
    }
}
