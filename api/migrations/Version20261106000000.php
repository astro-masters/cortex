<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261106000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет черновики распределения строк УПД по договорам и складам';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE inventory_upd_receipt_draft (id UUID NOT NULL, file_id VARCHAR(36) NOT NULL, file_hash VARCHAR(64) NOT NULL, assignments JSON NOT NULL, document_ids JSON NOT NULL, created_by_id VARCHAR(36) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE inventory_upd_receipt_draft');
    }
}
