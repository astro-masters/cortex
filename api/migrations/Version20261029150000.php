<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261029150000 extends AbstractMigration
{
    public function getDescription(): string { return 'Добавляет soft delete пользователей'; }
    public function up(Schema $schema): void { $this->addSql('ALTER TABLE identity_user ADD deleted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL'); }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE identity_user DROP deleted_at'); }
}
