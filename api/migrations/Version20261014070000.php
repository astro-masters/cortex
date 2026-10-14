<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261014070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет описание договора.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project_contract ADD description TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project_contract DROP description');
    }
}
